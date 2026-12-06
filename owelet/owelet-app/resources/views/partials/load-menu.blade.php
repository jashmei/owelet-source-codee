{{-- Top-bar "Load" button: top up through GCash, or dial your network's balance code. --}}
<details class="load-menu" id="loadMenu">
    <summary class="load-menu-btn" aria-label="Load: top up or check balance">
        {!! \App\Support\Icons::svg('sms-load') !!}
        <span>Load</span>
    </summary>
    <div class="load-menu-panel">
        @php
            $gcashWeb = config('sms.gcash_load_url', 'https://www.gcash.com/');
            $gcashUa  = request()->userAgent() ?? '';
            $gcashAndroid = stripos($gcashUa, 'Android') !== false;
            $gcashIos = (bool) preg_match('/iPhone|iPad|iPod/i', $gcashUa);
            // Open the GCash app itself; the website is used only when the app is not installed.
            $gcashHref = $gcashAndroid
                ? 'intent://com.mynt.gcash#Intent;scheme=gcash;package=com.globe.gcash.android;S.browser_fallback_url=' . rawurlencode($gcashWeb) . ';end'
                : ($gcashIos ? 'gcash://com.mynt.gcash' : $gcashWeb);
        @endphp
        <a class="load-menu-item" id="loadGcash" href="{{ $gcashHref }}" data-web="{{ $gcashWeb }}" @unless ($gcashAndroid || $gcashIos) target="_blank" rel="noopener" @endunless>
            <strong>Top up with GCash</strong>
            <small>Opens the GCash app if it is installed, otherwise the GCash website.</small>
        </a>

        <div class="load-menu-check">
            <strong>Check my balance</strong>
            <label for="loadNetwork" class="sr-only">Network</label>
            <select id="loadNetwork">
                <option value="*143#">Globe / TM (*143#)</option>
                <option value="*123#">Smart / TNT (*123#)</option>
                <option value="custom">Other (type my own code)</option>
            </select>
            <input type="text" id="loadCode" inputmode="tel" placeholder="e.g. *123#" hidden aria-label="Balance code">
            <p class="load-code">Code: <strong id="loadShow">*143#</strong></p>
            <a class="btn btn-primary" id="loadDial" href="tel:*143%23">Dial balance code</a>
            <button type="button" class="btn" id="loadCopy">Copy code</button>
            <small id="loadMsg" role="status"></small>
            <small id="loadHelp">Dial works on phones only. If nothing opens, tap Copy code and paste it in your dialer. DITO and GOMO: use their app, or choose Other and type your code.</small>
        </div>
    </div>
</details>

@push('scripts')
<script src="{{ asset_v('js/load-menu.js') }}"></script>
@endpush
