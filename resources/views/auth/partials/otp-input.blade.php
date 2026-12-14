{{--
    One real input (works without JS, supports paste and iOS/Android one-time-code autofill),
    drawn as 4 boxes once JS is on.
--}}
@php $length = config('otp.length'); @endphp

<div class="secure-otp" data-otp data-length="{{ $length }}">
    <label class="visually-hidden" for="{{ $id ?? 'code' }}">{{ $length }}-character verification code</label>
    <input type="text" id="{{ $id ?? 'code' }}" name="{{ $name ?? 'code' }}"
        class="secure-otp__input @if ($error) is-invalid @endif"
        inputmode="text" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"
        maxlength="{{ $length }}" pattern="[A-Za-z0-9]{{ '{' . $length . '}' }}" required
        @if (!empty($autofocus)) autofocus @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id ?? 'code' }}-error" @endif>
    <div class="secure-otp__cells" aria-hidden="true">
        @for ($i = 0; $i < $length; $i++)
            <span class="secure-otp__cell"></span>
        @endfor
    </div>
</div>

@if ($error)
    <p class="secure-error text-center" id="{{ $id ?? 'code' }}-error" role="alert">{{ $error }}</p>
@endif
