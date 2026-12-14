@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Welcome back, ' . \Illuminate\Support\Str::before(trim($user->name) . ' ', ' ') . '.')

@section('content')
    <section class="panel">
        <div class="panel__body">
            <div class="empty empty--lg">
                <i class="ri-dashboard-3-line"></i>
                <strong>Nothing here yet</strong>
                <span>Your dashboard widgets will appear here.</span>
            </div>
        </div>
    </section>
@endsection
