@extends('layouts.secure')

@section('title', 'Link not valid')

@section('content')
    <div class="secure-badge secure-badge--warn" aria-hidden="true"><i class="ri-link-unlink"></i></div>

    <h1 class="secure-title text-center">This link can't be used</h1>
    <p class="secure-subtitle text-center">
        It has expired, was already used, or a newer link was sent. Ask your administrator to send you a new activation link.
    </p>

    <a href="{{ route('login') }}" class="secure-btn">
        <span>Go to sign in</span><i class="ri-arrow-right-line" aria-hidden="true"></i>
    </a>
@endsection
