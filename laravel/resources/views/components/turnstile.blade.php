@props(['action'])
@if(config('turnstile.enabled'))
    @if(app(\App\Services\TurnstileVerification::class)->configured())
        @once
            <script src="{{ asset('js/academics-turnstile.js') }}" defer></script>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=academicsTurnstileReady" data-turnstile-provider defer></script>
        @endonce
        <div data-academics-turnstile>
            <div data-verification-mount data-sitekey="{{ config('turnstile.site_key') }}" data-action="{{ $action }}"></div>
            <p data-verification-status role="status" aria-live="polite" aria-atomic="true" tabindex="-1" class="small mb-2">Loading human verification…</p>
            <button type="button" data-verification-retry class="btn btn-sm btn-outline-secondary" hidden>Retry verification</button>
        </div>
        <noscript><p role="alert">JavaScript is required for human verification.</p></noscript>
    @else
        <p role="alert">Human verification is temporarily unavailable. Please try again later.</p>
    @endif
@endif
