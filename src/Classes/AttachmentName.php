<?php

namespace AviSaaS\Connector\Classes;

use Igniter\Admin\Helpers\AdminHelper;
use Igniter\Flame\Exception\FlashException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

 
final class AttachmentName
{
    public static function register(): void
    {
        Event::listen('admin.controller.beforeRemap', self::check(...));
    }

    public static function isRefused(string $handler, mixed $items): bool
    {
        if (!str_ends_with(strtolower($handler), 'onaddattachment')) {
            return false;
        }

        foreach ((array)$items as $item) {
            $name = data_get($item, 'name');
            $path = data_get($item, 'path');

            if (is_string($name) && is_string($path) && $name !== Str::trim(basename(strip_tags($path)))) {
                return true;
            }
        }

        return false;
    }

    private static function check(): void
    {
        if (self::isRefused((string)AdminHelper::getAjaxHandler(), request()->input('items'))) {
            throw new FlashException(lang('igniter::main.media_manager.alert_invalid_file_name'));
        }
    }
}
