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
