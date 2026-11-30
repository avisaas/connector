<dialog class="dlg pay" id="connector-pay-{{ $row['key'] }}" aria-labelledby="connector-pay-{{ $row['key'] }}-title" data-pay-window="{{ $row['key'] }}">
    <div class="pay-grid">
        <div class="info">
            @include('avisaas.connector::connector._summary', ['titleId' => 'connector-pay-'.$row['key'].'-title'])

            @include('avisaas.connector::connector._know', ['facts' => array_merge($goodToKnow->facts($row), ['termsUrl' => null])])
        </div>

        <div class="pay-side">
            <div class="pay-form" data-pay-form>
                @if ($payment['picker'] !== null)
                    <fieldset class="pay-pick">
                        <legend>Choose what to buy</legend>
                        @foreach ($payment['picker']['choices'] as $choice)
                            <label>
                                <input type="radio" name="choice-{{ $row['key'] }}" value="{{ $choice['key'] }}" data-pay-choice @checked($choice['selected']) @disabled(!$choice['selectable'])>
                                <span>{{ $choice['label'] }}</span>
                                <span class="pp">{{ $choice['price'] }}</span>
                                @if ($choice['note'] !== null)
                                    <small>{{ $choice['note'] }}</small>
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                    <button type="button" class="btn primary" data-connector-pay-continue @disabled(!$payment['picker']['payEnabled'])>Continue to payment</button>
                @endif

                <ul class="pay-lines" data-pay-lines hidden></ul>
                <div data-pay-mount></div>
            </div>

            <div class="pay-done" role="status" data-pay-done></div>
            <p class="pay-msg" role="status" data-pay-status></p>
            <p class="pay-msg err" role="alert" data-pay-error></p>

            <div class="acts">
                <button type="button" class="btn" data-connector-close data-pay-later hidden>Later</button>
                <button type="button" class="btn primary" data-pay-install hidden>Install now</button>
                <button type="button" class="btn" data-connector-close data-pay-close>Close</button>
            </div>
        </div>
    </div>
</dialog>
