@extends('layouts.secure')

@section('title', $title)

@section('content')
    <div class="secure-badge" aria-hidden="true"><i class="ri-whatsapp-line"></i></div>

    <h1 class="secure-title text-center">{{ $title }}</h1>
    <p class="secure-subtitle text-center">
        {{ $subtitle }}
        @if ($destination)
            <strong class="secure-dest">{{ $destination }}</strong>
        @endif
    </p>

    <form method="POST" action="{{ $action }}" class="secure-form" data-submit-once data-otp-form novalidate>
        @csrf
        @include('auth.partials.otp-input', ['error' => $errors->first('code'), 'autofocus' => true])

        @isset($rememberDays)
            <label class="secure-check">
                <input type="checkbox" name="remember_device" value="1" @checked(old('remember_device'))>
                <span>
                    <strong>Remember this device for {{ $rememberDays }} days</strong>
                    <small>Skip the WhatsApp code on this browser. Your password is still required. Don't tick this on a shared computer.</small>
                </span>
            </label>
        @endisset

        <button type="submit" class="secure-btn">
            <span>Verify and continue</span><i class="ri-shield-check-line" aria-hidden="true"></i>
        </button>
    </form>

    <div class="secure-otp-actions">
        <form method="POST" action="{{ $resendAction }}" data-submit-once>
            @csrf
            <button type="submit" class="secure-link-btn" data-countdown="{{ (int) $resendIn }}"
                @if ($resendIn > 0) disabled @endif>
                <i class="ri-refresh-line" aria-hidden="true"></i>
                <span data-countdown-label>{{ $resendIn > 0 ? "Resend code in {$resendIn}s" : 'Resend code' }}</span>
            </button>
        </form>

        <form method="POST" action="{{ $cancelAction }}">
            @csrf
            <button type="submit" class="secure-link-btn secure-link-btn--muted">
                <i class="ri-arrow-left-line" aria-hidden="true"></i> Start over
            </button>
        </form>
    </div>

    <p class="secure-note"><i class="ri-lock-line"></i> We will never ask for this code by phone, email or chat.</p>
@endsection
