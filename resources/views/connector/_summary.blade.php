<div class="hd">
    @include('avisaas.connector::connector._tile', ['icon' => $row['icon']])

    <div>
        <h3 id="{{ $titleId }}">{{ $row['label'] }}@if ($row['is_theme'])<span class="tag">Theme</span>@endif</h3>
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
