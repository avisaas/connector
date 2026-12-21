<div class="tabs" role="tablist">
    @foreach ($list['tabs'] as $tab)
        <button type="button" role="tab" data-connector-tab="{{ $tab['id'] }}" data-empty="{{ $tab['empty'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
            {{ $tab['label'] }} <span @class(['n', 'hot' => $tab['hot']])>{{ $tab['count'] }}</span>
        </button>
    @endforeach
</div>

@if ($self !== null)
    <div class="ext-row" id="connector-row-self">
        @include('avisaas.connector::connector._tile', ['icon' => $selfIcon])

        <div class="nm">{{ $self->title() }}</div>

        <div class="st">
            <span class="pill {{ $self->tone() }}">{{ $self->statusLabel() }}</span>
        </div>

        @if ($self->canUpdate)
            <div class="ac">
                <button type="button" class="btn primary" data-connector-action="self-update" data-product="self" data-name="{{ $self::LABEL }}"><i class="fa fa-arrow-up"></i> Update</button>
            </div>
        @endif

        @if ($self->note !== null)
            <p class="note" role="status">{{ $self->note }}</p>
        @endif
    </div>
@endif

<div data-connector-entries>
    @foreach ($list['entries'] as $entry)
        @if ($entry['kind'] === 'group')
            <div class="group">{{ $entry['label'] }}</div>
        @else
            @include('avisaas.connector::connector._row', ['row' => $entry['row'], 'status' => $entry['status'], 'sub' => $entry['sub'], 'grouped' => $entry['grouped'], 'payment' => $entry['payment'], 'notice' => null, 'fail' => null])
        @endif
    @endforeach
</div>

@php($noEntries = $list['entries'] === [])
<div class="empty" data-connector-empty @if (!$noEntries) hidden @endif>{{ $noEntries ? $list['tabs'][0]['empty'] : '' }}</div>

@foreach ($list['entries'] as $entry)
    @if ($entry['kind'] === 'row')
        @include('avisaas.connector::connector._details', ['row' => $entry['row'], 'status' => $entry['status']])

        @if ($canInstall && $entry['payment'] !== null)
            @include('avisaas.connector::connector._payment', ['row' => $entry['row'], 'status' => $entry['status'], 'payment' => $entry['payment']])
        @endif
    @endif
@endforeach
