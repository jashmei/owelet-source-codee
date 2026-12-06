@if (!empty($links))
    <a href="{{ $links['sms'] }}" class="btn btn-secondary btn-sm" title="Text a reminder (opens your Messages app)">SMS</a>
    <a href="{{ $links['whatsapp'] }}" data-wa-app="{{ str_replace('https://wa.me/', 'whatsapp://send?phone=', str_replace('?text=', '&text=', $links['whatsapp'])) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" title="Send a reminder on WhatsApp">WhatsApp</a>
@else
    <span class="row-sub is-wide" title="Add a valid mobile number (e.g. 0917 123 4567) on the customer page">No number</span>
@endif