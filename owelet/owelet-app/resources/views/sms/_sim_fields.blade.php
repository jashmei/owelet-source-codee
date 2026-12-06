{{-- Fields for saving the one SIM. $p is the saved SmsProfile, or null the first time. --}}
@php
    $carrierNow = old('carrier', $p->carrier ?? '');
    $planNow    = old('plan_type', $p->plan_type ?? 'prepaid');
    $deviceNow  = old('device_type', $p->device_type ?? 'android');
@endphp
<div class="form-grid">
    <div class="form-group">
        <label for="phone_number">Mobile number</label>
        <input type="tel" id="phone_number" name="phone_number" inputmode="tel" required placeholder="0917 123 4567"
               value="{{ old('phone_number', $p ? $p->phone_display : '') }}">
    </div>
    <div class="form-group">
        <label for="carrier">Network</label>
        <select id="carrier" name="carrier">
            <option value="">Choose...</option>
            @foreach (\App\Models\SmsProfile::CARRIERS as $c)
                <option value="{{ $c }}" @selected($carrierNow === $c)>{{ $c }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="plan_type">Plan</label>
        <select id="plan_type" name="plan_type" required>
            @foreach (\App\Models\SmsProfile::PLANS as $code => $name)
                <option value="{{ $code }}" @selected($planNow === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="sms_rate">Cost per text (&#8369;)</label>
        <input type="text" id="sms_rate" name="sms_rate" inputmode="decimal" placeholder="e.g. 1" value="{{ old('sms_rate', $p->sms_rate ?? '') }}">
    </div>
    <div class="form-group">
        <label for="device_type">Your phone</label>
        <select id="device_type" name="device_type" required>
            @foreach (\App\Models\SmsProfile::DEVICES as $code => $name)
                <option value="{{ $code }}" @selected($deviceNow === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
</div>
<input type="hidden" name="label" value="{{ old('label', $p->label ?? 'My SIM') }}">
