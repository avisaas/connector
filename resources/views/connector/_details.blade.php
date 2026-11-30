<dialog class="dlg" id="connector-details-{{ $row['key'] }}" aria-labelledby="connector-details-{{ $row['key'] }}-title">
    <div class="info">
        <div class="hd">
            @include('avisaas.connector::connector._tile', ['icon' => $row['icon']])

            <div>
                <h3 id="connector-details-{{ $row['key'] }}-title">{{ $row['label'] }}@if ($row['is_theme'])<span class="tag">Theme</span>@endif</h3>
                @isset($row['author'])
                    <p class="by">by {{ $row['author'] }}</p>
                @endisset
                @include('avisaas.connector::connector._status')
                @if ($status['price'] !== null)
                    <span class="price">{{ $status['price'] }}</span>
                @endif
            </div>
        </div>

        @isset($row['description'])
            <p class="desc">{{ $row['description'] }}</p>
        @endisset

        @if ($status['screenshots'] !== [])
            <div class="shots">
                @foreach ($status['screenshots'] as $screenshot)
                    <img src="{{ $screenshot }}" alt="{{ $row['label'] }} screenshot {{ $loop->iteration }}" loading="lazy">
                @endforeach
            </div>
        @endif

        @php($facts = $goodToKnow->facts($row))
        @if ($facts['lines'] !== [])
            <div class="know">
                <h4>Good to know</h4>
                <ul>
                    @foreach ($facts['lines'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                    @if ($facts['termsUrl'] !== null)
                        <li><a href="{{ $facts['termsUrl'] }}" target="_blank" rel="noopener noreferrer">Licence Terms</a></li>
                    @endif
                </ul>
            </div>
        @endif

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
