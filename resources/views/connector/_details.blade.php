<dialog class="dlg" id="connector-details-{{ $row['key'] }}" aria-labelledby="connector-details-{{ $row['key'] }}-title">
    <div class="info">
        @include('avisaas.connector::connector._summary', ['titleId' => 'connector-details-'.$row['key'].'-title'])

        @if ($status['screenshots'] !== [])
            <div class="shots">
                @foreach ($status['screenshots'] as $screenshot)
                    <img src="{{ $screenshot }}" alt="{{ $row['label'] }} screenshot {{ $loop->iteration }}" loading="lazy">
                @endforeach
            </div>
        @endif

        @include('avisaas.connector::connector._know', ['facts' => $goodToKnow->facts($row)])

        @if ($row['composer_package'] !== null)
            <details class="dev">
                <summary>For your developer</summary>
                <span class="mono">{{ $row['composer_package'] }}</span>
                <div class="cmd"><code>{{ $installInstructions->requireCommand($row['composer_package']) }}</code></div>
            </details>
        @endif

        <div class="acts">
            <button type="button" class="btn" data-connector-close>Close</button>
        </div>
    </div>
</dialog>
