{{--
    Top-right pop-up notifications for flash messages (success / warning / danger / info).
    Each one closes by itself after 30 seconds (paused while hovered), or with ×.
    Without JavaScript they simply stay visible.
--}}
@php
    $kinds = [
        'success' => ['icon' => 'ri-checkbox-circle-fill', 'title' => 'Done', 'role' => 'status'],
        'info' => ['icon' => 'ri-information-fill', 'title' => 'For your information', 'role' => 'status'],
        'warning' => ['icon' => 'ri-error-warning-fill', 'title' => 'Please note', 'role' => 'alert'],
        'danger' => ['icon' => 'ri-close-circle-fill', 'title' => 'Something went wrong', 'role' => 'alert'],
    ];
@endphp

<div class="zn-stack" data-notify-stack aria-live="polite">
    @foreach ($kinds as $kind => $meta)
        @if (is_string(session($kind)) && session($kind) !== '')
            <div class="zn zn--{{ $kind }}" role="{{ $meta['role'] }}" data-notify data-notify-timeout="30">
                <span class="zn__icon" aria-hidden="true"><i class="{{ $meta['icon'] }}"></i></span>
                <div class="zn__body">
                    <strong class="zn__title">{{ $meta['title'] }}</strong>
                    <p class="zn__text">{{ session($kind) }}</p>
                </div>
                <button type="button" class="zn__close" data-notify-close aria-label="Dismiss notification"><i class="ri-close-line"></i></button>
                <span class="zn__bar" aria-hidden="true"></span>
            </div>
        @endif
    @endforeach
</div>
