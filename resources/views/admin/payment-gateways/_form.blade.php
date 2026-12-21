
@php
    $supportedGateways = \App\Models\PaymentGateway::supportedGateways();

    $isEdit = !empty($gateway);

    $selectedCode = old('code', $gateway->code ?? '');

    $gatewayInfo = $supportedGateways[$selectedCode] ?? null;

    $existingCredentials = $gateway
        ? ($gateway->credentials ?? [])
        : [];
@endphp

<div class="row mb-3">

    <div class="col-md-6">
        <label class="form-label">
            Payment Gateway <span class="text-danger">*</span>
        </label>

        <select name="code"
                id="gateway_code"
                class="form-select"
                required
                {{ $isEdit ? 'disabled' : '' }}>

            <option value="">Select Payment Gateway</option>

            @foreach($supportedGateways as $code => $info)
                <option value="{{ $code }}"
                    {{ $selectedCode == $code ? 'selected' : '' }}>
                    {{ $info['name'] }}
                </option>
            @endforeach

        </select>

        @if($isEdit)
            <input type="hidden" name="code" value="{{ $gateway->code }}">
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label">Environment</label>

        <select name="environment" class="form-select" required>
            <option value="sandbox"
                {{ old('environment', $gateway->environment ?? 'sandbox') == 'sandbox' ? 'selected' : '' }}>
                Sandbox / Test
            </option>

            <option value="production"
                {{ old('environment', $gateway->environment ?? '') == 'production' ? 'selected' : '' }}>
                Production / Live
            </option>
        </select>
    </div>

</div>

<hr>

<h5 class="mb-3">API Credentials</h5>

<div class="row" id="credential_fields">

    @if($gatewayInfo)

        @foreach($gatewayInfo['fields'] as $key => $label)

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    {{ $label }}
                    @if(!str_contains($key, 'webhook'))
                        <span class="text-danger">*</span>
                    @endif
                </label>

                <input type="password"
                       name="credentials[{{ $key }}]"
                       class="form-control"
                       autocomplete="new-password"
                       placeholder="{{ isset($existingCredentials[$key]) ? 'Configured - leave blank to retain' : 'Enter '.$label }}">

                @if(isset($existingCredentials[$key]))
                    <small class="text-success">
                        <i class="bi bi-check-circle"></i>
                        Already configured
                    </small>
                @endif

            </div>

        @endforeach

    @endif

</div>

<hr>

<h5 class="mb-3">Gateway Settings</h5>

<div class="row mb-3">

    <div class="col-md-6">

        <label class="form-label d-block">Gateway Status</label>

        <div class="form-check form-switch">

            <input type="checkbox"
                   name="is_active"
                   id="is_active"
                   value="1"
                   class="form-check-input"
                   {{ old('is_active', $gateway->is_active ?? false) ? 'checked' : '' }}>

            <label class="form-check-label" for="is_active">
                Enable Payment Gateway
            </label>

        </div>

    </div>

    <div class="col-md-6">

        <label class="form-label d-block">Default Gateway</label>

        <div class="form-check form-switch">

            <input type="checkbox"
                   name="is_default"
                   id="is_default"
                   value="1"
                   class="form-check-input"
                   {{ old('is_default', $gateway->is_default ?? false) ? 'checked' : '' }}>

            <label class="form-check-label" for="is_default">
                Set as Default Gateway
            </label>

        </div>

    </div>

</div>

@if(!$isEdit)

<script>
document.addEventListener('DOMContentLoaded', function () {

    const gatewaySelect = document.getElementById('gateway_code');
    const credentialFields = document.getElementById('credential_fields');

    const gateways = @json($supportedGateways);

    function renderGatewayFields() {

        const code = gatewaySelect.value;

        credentialFields.innerHTML = '';

        if (!code || !gateways[code]) {
            return;
        }

        Object.entries(gateways[code].fields).forEach(([key, label]) => {

            const column = document.createElement('div');
            column.className = 'col-md-6 mb-3';

            const fieldLabel = document.createElement('label');
            fieldLabel.className = 'form-label';
            fieldLabel.textContent = label;

            if (!key.includes('webhook')) {
                const required = document.createElement('span');
                required.className = 'text-danger';
                required.textContent = ' *';
                fieldLabel.appendChild(required);
            }

            const input = document.createElement('input');
            input.type = 'password';
            input.name = 'credentials[' + key + ']';
            input.className = 'form-control';
            input.placeholder = 'Enter ' + label;
            input.autocomplete = 'new-password';

            column.appendChild(fieldLabel);
            column.appendChild(input);

            credentialFields.appendChild(column);
        });
    }

    gatewaySelect.addEventListener('change', renderGatewayFields);

    renderGatewayFields();

});
</script>

@endif
