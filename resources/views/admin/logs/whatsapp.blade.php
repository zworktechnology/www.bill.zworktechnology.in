@extends('layouts.app')

@section('title', 'WhatsApp log')
@section('subtitle', 'Every WhatsApp code we tried to send, and what Meta answered. The codes themselves are never stored.')

@section('content')
    <div class="stat-grid">
        <div class="stat">
            <span class="tone tone--primary" aria-hidden="true"><i class="ri-send-plane-line"></i></span>
            <div><div class="stat__label">Sent today</div><div class="stat__value">{{ $stats['today'] }}</div><div class="stat__hint">{{ $stats['total'] }} in total</div></div>
        </div>
        <div class="stat">
            <span class="tone tone--ok" aria-hidden="true"><i class="ri-checkbox-circle-line"></i></span>
            <div><div class="stat__label">Delivered to Meta today</div><div class="stat__value">{{ $stats['sent'] }}</div><div class="stat__hint">Accepted for delivery</div></div>
        </div>
        <div class="stat">
            <span class="tone {{ $stats['failed'] ? 'tone--danger' : 'tone--muted' }}" aria-hidden="true"><i class="ri-error-warning-line"></i></span>
            <div><div class="stat__label">Failed today</div><div class="stat__value">{{ $stats['failed'] }}</div><div class="stat__hint">Rejected or unreachable</div></div>
        </div>
        <div class="stat">
            <span class="tone {{ $driver === 'meta' ? 'tone--ok' : 'tone--warn' }}" aria-hidden="true"><i class="ri-whatsapp-line"></i></span>
            <div><div class="stat__label">Sending mode</div><div class="stat__value" style="font-size:18px">{{ $driver === 'meta' ? 'Meta Cloud API' : 'Log only' }}</div>
                <div class="stat__hint">{{ $driver === 'meta' ? 'Real WhatsApp messages' : 'Nothing is really sent' }}</div></div>
        </div>
    </div>

    <section class="panel">
        <form method="GET" action="{{ route('admin.logs.whatsapp') }}" class="toolbar toolbar--wrap" role="search">
            <div class="toolbar__search">
                <i class="ri-search-line" aria-hidden="true"></i>
                <label for="q" class="visually-hidden">Search</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Number, user or message ID">
            </div>
            <div class="toolbar__filters">
                <label class="visually-hidden" for="status">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <option value="sent" @selected(($filters['status'] ?? '') === 'sent')>Sent</option>
                    <option value="failed" @selected(($filters['status'] ?? '') === 'failed')>Failed</option>
                </select>
                <label class="visually-hidden" for="purpose">Purpose</label>
                <select id="purpose" name="purpose" class="form-select form-select-sm">
                    <option value="">All purposes</option>
                    @foreach ($purposes as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['purpose'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="visually-hidden" for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm" title="From">
                <label class="visually-hidden" for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm" title="To">
                <button type="submit" class="btn btn-primary btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.logs.whatsapp') }}" class="btn btn-outline btn-sm">Clear</a>
                @endif
            </div>
        </form>

        @if ($messages->isEmpty())
            <div class="empty empty--lg">
                <i class="ri-whatsapp-line"></i>
                <strong>{{ array_filter($filters) ? 'No messages match' : 'No WhatsApp messages yet' }}</strong>
                <span>{{ array_filter($filters) ? 'Try different filters.' : 'Codes sent from now on will appear here.' }}</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Recipient</th>
                            <th scope="col">User</th>
                            <th scope="col">Purpose</th>
                            <th scope="col">Status</th>
                            <th scope="col">Meta response</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages as $m)
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $m->created_at->format('d M Y') }}</span>
                                    <span class="cell-sub">{{ $m->created_at->format('h:i:s A') }}</span>
                                </td>
                                <td><span class="cell-title text-nowrap">{{ $m->recipientDisplay() }}</span></td>
                                <td>
                                    @if ($m->user)
                                        <span class="cell-title">{{ $m->user->name }}</span>
                                        <span class="cell-sub">{{ '@' . $m->user->username }}</span>
                                    @else
                                        <span class="cell-sub">Deleted user</span>
                                    @endif
                                </td>
                                <td>{{ $m->purposeLabel() }}</td>
                                <td>
                                    @if ($m->status === 'sent')
                                        <span class="chip chip--ok"><i class="ri-check-line"></i> Sent</span>
                                    @else
                                        <span class="chip chip--danger"><i class="ri-close-line"></i> Failed</span>
                                    @endif
                                    @if ($m->driver !== 'meta')
                                        <span class="chip chip--muted ms-1" title="Written to the log, not sent">{{ $m->driver }}</span>
                                    @endif
                                </td>
                                <td class="log-cell">
                                    @if ($m->status === 'sent')
                                        <span class="cell-sub text-break">{{ $m->provider_message_id ?: '—' }}</span>
                                    @else
                                        <span class="cell-sub text-danger text-break">
                                            @if ($m->http_status) HTTP {{ $m->http_status }} · @endif{{ $m->error }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="table-foot">
                <span>Showing {{ $messages->firstItem() }}–{{ $messages->lastItem() }} of {{ $messages->total() }}</span>
                {{ $messages->links('pagination::simple-bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
