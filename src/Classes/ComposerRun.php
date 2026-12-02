<?php

namespace AviSaaS\Connector\Classes;

use Closure;
use Igniter\Flame\Composer\Manager;
use Igniter\Flame\Database\Model;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\Main\Classes\ThemeManager;
use Igniter\System\Actions\SettingsModel;
use Igniter\System\Classes\ExtensionManager;
use Igniter\System\Classes\PackageManifest;
use Igniter\System\Helpers\CacheHelper;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

final class ComposerRun
{
    public const LOCK = 'avisaas-connector-composer';

    private const LOCK_SECONDS = 900;

    private const BOOT_CHECK_SECONDS = 120;

    private const INSTALLED_JSON = 'installed.json';

    private const INSTALLED_PHP = 'installed.php';

    private const SETUP_FAILED = 'It was downloaded, but setting it up failed.';

    private const NOT_MOVED = 'The old copy could not be moved out of the way.';

    public function __construct(
        private readonly Manager $composer,
        private readonly ExtensionManager $extensions,
        private readonly ThemeManager $themes,
        private readonly PackageManifest $manifest,
        private readonly CacheHelper $cache,
    ) {}

    public function requirePackage(string $package, ?string $credential, ?string $handCopyRoot = null): ComposerRunResult
    {
        return $this->locked(fn (): ComposerRunResult => $this->execute($package, $credential, $handCopyRoot));
    }

    public function requireSelf(string $package, string $offered, ?string $handCopyRoot, ?string $credential = null): ComposerRunResult
    {
        return $this->locked(fn (): ComposerRunResult => $this->executeSelf($package, $offered, $handCopyRoot, $credential));
    }

    public function removePackage(string $package, string $code, bool $theme, bool $purge, ?string $credential): ComposerRunResult
    {
        return $this->locked(fn (): ComposerRunResult => $this->remove($package, $code, $theme, $purge, $credential));
    }

    private function locked(Closure $run): ComposerRunResult
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        if (function_exists('ignore_user_abort')) {
            ignore_user_abort(true);
        }

        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);

        if (!$lock->get()) {
            return ComposerRunResult::busy();
        }

        try {
            return $run();
        } finally {
            $lock->release();
        }
    }

    
    
    
    private function clearingCompiledLists(Closure $step): void
    {
        $this->clearLists();

        try {
            $step();
        } finally {
            $this->clearLists();
        }
    }

    private function clearLists(): void
    {
        $this->cache->clearCompiled();

        foreach (glob(base_path('bootstrap/cache/routes-v*.php')) ?: [] as $routes) {
            @unlink($routes);
        }
    }

    private function execute(string $package, ?string $credential, ?string $handCopyRoot): ComposerRunResult
    {
        
        class_exists(ComposerRunResult::class);
        class_exists(ComposerFailureReason::class);

        $before = $this->snapshot();
        $manifests = $this->manifests();
        $handCopy = $handCopyRoot === null ? null : new HandCopyMove($handCopyRoot, storage_path('app/avi-backups'));

        try {
            $handCopy?->away();
        } catch (\Throwable $throwable) {
            logger()->error('avisaas connector: moving the old copy of '.$package.' out of the way failed: '.$throwable::class.': '.$throwable->getMessage());

            return ComposerRunResult::notStarted(self::NOT_MOVED);
        }

        try {
            $this->clearingCompiledLists(fn () => $this->composer->install([$package]));
        } catch (\Throwable $throwable) {
            return $this->restoreAfterFailure($package, $this->failureReason($throwable, 'require', $package, $credential), $before, $credential, $handCopy);
        }

        if ($handCopy !== null && !$this->boots()) {
            logger()->error('avisaas connector: '.$package.' was installed, but the shop does not boot with it');
            $this->writeManifests($manifests);

            return $this->restoreAfterFailure($package, self::SETUP_FAILED, $before, $credential, $handCopy);
        }

        try {
            $this->setUp($package, $handCopy !== null);
        } catch (\Throwable $throwable) {
            logger()->error('avisaas connector: '.$package.' was downloaded but setting it up failed: '.$throwable::class.': '.ComposerFailureReason::redact($throwable->getMessage(), $credential));

            return ComposerRunResult::failed(self::SETUP_FAILED, restored: false);
        }

        return ComposerRunResult::done();
    }

    private function executeSelf(string $package, string $offered, ?string $handCopyRoot, ?string $credential): ComposerRunResult
    {
        
        class_exists(ComposerRunResult::class);
        class_exists(ComposerFailureReason::class);
        class_exists(FlashText::class);

        $before = $this->snapshot();
        $manifests = $this->manifests();
        $handCopy = $handCopyRoot === null ? null : new HandCopyMove($handCopyRoot, storage_path('app/avi-backups'));

        try {
            $handCopy?->away();
        } catch (\Throwable $throwable) {
            logger()->error('avisaas connector: moving the old copy of '.$package.' out of the way failed: '.$throwable::class.': '.$throwable->getMessage());

            return ComposerRunResult::notStarted(self::NOT_MOVED);
        }

        try {
            $this->clearingCompiledLists(fn () => $this->composer->install([$package.':^'.$offered]));
        } catch (\Throwable $throwable) {
            return $this->restoreAfterFailure($package, $this->failureReason($throwable, 'require', $package, $credential), $before, $credential, $handCopy);
        }

        if (!$this->boots()) {
            logger()->error('avisaas connector: '.$package.' was updated, but the shop does not boot with it');
            $this->writeManifests($manifests);

            return $this->restoreAfterFailure($package, self::SETUP_FAILED, $before, $credential, $handCopy);
        }

        return ComposerRunResult::done();
    }

    private function restoreAfterFailure(string $package, string $reason, array $before, ?string $credential, ?HandCopyMove $handCopy = null): ComposerRunResult
    {
        $changed = $this->changedSince($before);

        if (!$changed && $handCopy === null) {
            return ComposerRunResult::failed($reason, restored: true);
        }

        
        if ($changed && !$this->undoFinished($package, $credential)) {
            $this->writeBack($before);

            return ComposerRunResult::needsRepair($reason);
        }

        if (!$this->putBackFinished($package, $handCopy)) {
            return ComposerRunResult::needsRepair($reason);
        }

        return $this->restoreProven($package, $before)
            ? ComposerRunResult::failed($reason, restored: true)
            : ComposerRunResult::needsRepair($reason);
    }

    private function putBackFinished(string $package, ?HandCopyMove $handCopy): bool
    {
        try {
            $handCopy?->back();
        } catch (\Throwable $throwable) {
            logger()->error('avisaas connector: putting the old copy of '.$package.' back failed: '.$throwable::class.': '.$throwable->getMessage());

            return false;
        }

        return true;
    }

    private function undoFinished(string $package, ?string $credential): bool
    {
        try {
            $this->undo();
        } catch (\Throwable $throwable) {
            logger()->error('avisaas connector: undoing '.$package.' failed: '.$throwable::class.': '.ComposerFailureReason::redact($throwable->getMessage(), $credential));

            return false;
        }

        return true;
    }

    private function restoreProven(string $package, array $before): bool
    {
        if ($this->matches($before) && $this->boots()) {
            return true;
        }

        logger()->error('avisaas connector: '.$package.' was undone, but the installed packages differ from before or the shop does not boot');

        return false;
    }

    private function snapshot(): array
    {
        return [
            self::INSTALLED_JSON => $this->read(self::INSTALLED_JSON),
            self::INSTALLED_PHP => $this->read(self::INSTALLED_PHP),
        ];
    }

    private function changedSince(array $before): bool
    {
        return $this->read(self::INSTALLED_JSON) !== $before[self::INSTALLED_JSON];
    }

    private function undo(): void
    {
        $this->clearingCompiledLists(fn () => (new Process(
            [...$this->composerBinary(), 'install', '--no-dev', '--no-interaction'],
            base_path(),
            $this->composerEnvironment(),
        ))->setTimeout(null)->mustRun());
    }

    private function writeBack(array $before): void
    {
        foreach (array_filter($before, is_string(...)) as $list => $content) {
            @file_put_contents($this->listPath($list), $content);
        }
    }

    
    private function manifests(): array
    {
        $manifests = [];

        foreach (['composer.json', 'composer.lock'] as $file) {
            $manifests[$file] = @file_get_contents(base_path($file)) ?: null;
        }

        return $manifests;
    }

    private function writeManifests(array $manifests): void
    {
        foreach (array_filter($manifests, is_string(...)) as $file => $content) {
            @file_put_contents(base_path($file), $content);
        }
    }

    private function matches(array $before): bool
    {
        return $this->versions($this->read(self::INSTALLED_JSON)) === $this->versions($before[self::INSTALLED_JSON]);
    }

    private function boots(): bool
    {
        try {
            return (new Process([$this->php(), 'artisan', '--version'], base_path()))->setTimeout(self::BOOT_CHECK_SECONDS)->run() === 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function versions(?string $installedJson): array
    {
        $installed = json_decode((string) $installedJson, true);
        $versions = [];

        foreach ((array) ($installed['packages'] ?? $installed) as $package) {
            if (is_array($package) && is_string($package['name'] ?? null)) {
                $versions[strtolower($package['name'])] = $package['version'] ?? null;
            }
        }

        ksort($versions);

        return $versions;
    }

    private function read(string $list): ?string
    {
        return @file_get_contents($this->listPath($list)) ?: null;
    }

    private function listPath(string $list): string
    {
        return base_path('vendor/composer/'.$list);
    }

    private function composerBinary(): array
    {
        return is_file(base_path('composer.phar')) ? [$this->php(), 'composer.phar'] : ['composer'];
    }

    private function composerEnvironment(): array
    {
        $environment = ['COMPOSER_MEMORY_LIMIT' => '-1'];

        if (!getenv('COMPOSER_HOME')) {
            $environment['COMPOSER_HOME'] = storage_path('igniter/composer');
        }

        return $environment;
    }

    private function php(): string
    {
        return (new PhpExecutableFinder())->find(false) ?: 'php';
    }

    private function remove(string $package, string $code, bool $theme, bool $purge, ?string $credential): ComposerRunResult
    {
        if (!function_exists('proc_open')) {
            return ComposerRunResult::notStarted(ComposerFailureReason::COULD_NOT_RUN);
        }

        if (!$this->composerIsAvailable()) {
            return ComposerRunResult::notStarted(ComposerFailureReason::NOT_FOUND);
        }

        $before = $this->snapshot();
        $turnedOff = false;
        $dataTouched = false;

        try {
            if (!$theme && !$this->extensions->isDisabled($code)) {
                $this->extensions->uninstallExtension($code, false);
                $turnedOff = true;
            }

            $dataTouched = $purge;

            $this->clearingCompiledLists(fn () => $this->delete($code, $theme, $purge));
        } catch (\Throwable $throwable) {
            $reason = $this->failureReason($throwable, 'remove', $package, $credential);
            $changed = $this->changedSince($before);
            
            $undone = $changed && $this->undoFinished($package, $credential);

            if ($turnedOff && !$dataTouched) {
                $this->extensions->updateInstalledExtensions($code, true);
            }

            if ($changed && !($undone && $this->restoreProven($package, $before))) {
                return ComposerRunResult::needsRepair($reason);
            }

            return ComposerRunResult::failed($reason, restored: !$dataTouched);
        }

        return ComposerRunResult::done();
    }

    private function delete(string $code, bool $theme, bool $purge): void
    {
        if ($theme) {
            $this->themes->deleteTheme($code, $purge);

            return;
        }

        if ($purge) {
            $this->resetSettings($code);
        }

        $this->extensions->deleteExtension($code, $purge);
    }

    private function resetSettings(string $code): void
    {
        foreach ($this->extensions->findExtension($code)?->registerSettings() ?? [] as $item) {
            $model = $item['model'] ?? null;

            if (!is_string($model) || !is_a($model, Model::class, true)) {
                continue;
            }

            $settings = new $model;

            if ($settings->isClassExtendedWith(SettingsModel::class)) {
                $settings->resetDefault();
            }
        }
    }

    private function composerIsAvailable(): bool
    {
        return is_file(base_path('composer.phar')) || (new ExecutableFinder())->find('composer') !== null;
    }

    private function failureReason(\Throwable $throwable, string $command, string $package, ?string $credential): string
    {
        $process = $throwable instanceof ProcessFailedException ? $throwable->getProcess() : null;

        if ($process?->isStarted()) {
            $reason = ComposerFailureReason::from($process->getExitCode() ?? 1, $process->getErrorOutput(), $process->getOutput(), $credential);

            logger()->error('avisaas connector: composer '.$command.' '.$package.' failed: '.$reason);

            return $reason;
        }

        logger()->error('avisaas connector: composer '.$command.' '.$package.' could not run: '.$throwable::class.': '.ComposerFailureReason::redact($throwable->getMessage(), $credential));

        return ComposerFailureReason::COULD_NOT_RUN;
    }

    
    private function setUp(string $package, bool $migrationsMoved): void
    {
        $wanted = strtolower($package);

        foreach ($this->composer->listInstalledPackages(fresh: true) as $code => $installed) {
            if (strtolower((string) ($installed['name'] ?? '')) !== $wanted || !is_string($code) || $code === '') {
                continue;
            }

            $path = $this->manifest->getPackagePath((string) ($installed['install-path'] ?? ''));
            $version = $installed['version'] ?? null;

            if ($installed['type'] === 'theme') {
                $this->themes->loadTheme($path);

                
                
                \Igniter\Main\Models\Theme::syncAll();

                if (!$this->themes->installTheme($code, $version)) {
                    throw new \RuntimeException('The theme was not registered.');
                }

                return;
            }

            $this->extensions->loadExtension($path);

            if ($migrationsMoved && is_dir($path.'/database/migrations')) {
                Igniter::loadMigrationsFrom($path.'/database/migrations', $code);
            }

            $this->extensions->installExtension($code, $version);

            return;
        }

        throw new \RuntimeException('The package is not in the installed packages list.');
    }
}
