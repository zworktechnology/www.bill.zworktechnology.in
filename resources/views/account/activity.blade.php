@extends('layouts.app')

@section('title', 'Activity log')
@section('subtitle', 'Every sign-in, failed attempt and security change on your account.')

@section('content')
    <section class="panel" aria-labelledby="activity-heading">
        <div class="panel__head">
            <div>
                <h2 class="panel__title" id="activity-heading">Security events</h2>
                <p class="panel__desc">Don't recognise something? <a href="{{ route('account.security') }}">Change your password</a> and <a href="{{ route('account.sessions') }}">sign out other devices</a>.</p>
            </div>
        </div>
        <div class="panel__body">
            @if ($activity->isEmpty())
                <div class="empty"><i class="ri-history-line"></i>No activity recorded yet.</div>
            @else
                <ul class="rows">
                    @each('account.partials.activity-row', $activity, 'entry')
                </ul>
            @endif
        </div>
        @if ($activity->hasPages())
            <div class="panel__foot">
                <span>Showing {{ $activity->firstItem() }}–{{ $activity->lastItem() }} of {{ $activity->total() }}</span>
                {{ $activity->onEachSide(1)->links('pagination::simple-bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
