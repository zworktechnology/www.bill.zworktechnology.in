@php [$icon, $tone] = $entry->style(); @endphp
<li>
    <span class="tone tone--{{ $tone }}" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    <div class="rows__main">
        <div class="rows__title">{{ $entry->label() }}</div>
        <div class="rows__meta">
            {{ $entry->ip_address ?? 'Unknown IP' }}
            @if ($entry->user_agent)
                · {{ \App\Support\UserAgent::parse($entry->user_agent)->label() }}
            @endif
        </div>
    </div>
    <time class="rows__side" datetime="{{ $entry->created_at->toIso8601String() }}"
        title="{{ $entry->created_at->format('d M Y, h:i A') }}">{{ $entry->created_at->diffForHumans(short: true) }}</time>
</li>
