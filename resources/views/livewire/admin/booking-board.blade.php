<div class="admin-shell">
    <div class="wrap">
        <div class="page-head">
            <div>
                <h1>Bookings</h1>
                <p class="sub">Everything that is booked, confirmed or waiting on you.</p>
            </div>
            <div class="tabs">
                <button type="button" wire:click="show('calendar')" class="tab {{ $view === 'calendar' ? 'is-active' : '' }}">Calendar</button>
                <button type="button" wire:click="show('list')" class="tab {{ $view === 'list' ? 'is-active' : '' }}">All bookings</button>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="stats">
            <div class="card stat">
                <div class="label">Today</div>
                <div class="value brand">{{ $stats['today'] }}</div>
            </div>
            <div class="card stat">
                <div class="label">Upcoming</div>
                <div class="value">{{ $stats['upcoming'] }}</div>
            </div>
            <div class="card stat">
                <div class="label">Awaiting confirmation</div>
                <div class="value">{{ $stats['pending'] }}</div>
            </div>
            <div class="card stat">
                <div class="label">This month</div>
                <div class="value">{{ $stats['month'] }}</div>
            </div>
        </div>

        @if ($view === 'calendar')
            <div class="card panel">
                <div class="panel-title">
                    <h3>{{ $weekLabel }}</h3>
                    <div class="week-nav">
                        <button type="button" wire:click="previousWeek" class="btn btn-ghost btn-sm">←</button>
                        <button type="button" wire:click="thisWeek" class="btn btn-ghost btn-sm">This week</button>
                        <button type="button" wire:click="nextWeek" class="btn btn-ghost btn-sm">→</button>
                    </div>
                </div>

                <div class="week-grid">
                    @foreach ($days as $day)
                        <div class="week-col {{ $day['isToday'] ? 'is-today' : '' }}">
                            <div class="week-col-head">
                                <div class="dow">{{ $day['date']->format('D') }}</div>
                                <div class="day">{{ $day['date']->day }}</div>
                            </div>

                            @forelse ($day['appointments'] as $appointment)
                                <button type="button" class="appt-chip" wire:click="openAppointment({{ $appointment->id }})"
                                        style="border-left-color: {{ $appointment->service->color }};">
                                    <span class="t">{{ $appointment->starts_at->format('H:i') }}</span>
                                    <span class="n">{{ $appointment->customer_name }}</span>
                                    <span class="n">{{ $appointment->service->name }}</span>
                                </button>
                            @empty
                                <p class="small muted center" style="padding: 10px 0;">—</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="card panel">
                <div class="filters">
                    <input type="search" wire:model.live.debounce.300ms="search" class="input" placeholder="Search name, email or reference">
                    <select wire:model.live="status" class="input">
                        <option value="all">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <select wire:model.live="serviceFilter" class="input">
                        <option value="all">All services</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Reference</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($appointments as $appointment)
                                <tr>
                                    <td>
                                        <strong>{{ $appointment->starts_at->format('D, M j') }}</strong>
                                        <div class="small muted">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}</div>
                                    </td>
                                    <td>
                                        <span class="who">{{ $appointment->customer_name }}
                                            <small>{{ $appointment->customer_email }}</small>
                                        </span>
                                    </td>
                                    <td>{{ $appointment->service->name }}</td>
                                    <td><span class="badge badge-{{ $appointment->status }}">{{ $appointment->status_label }}</span></td>
                                    <td class="ref">{{ $appointment->reference }}</td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        @if ($appointment->status === 'pending')
                                            <button type="button" wire:click="confirm({{ $appointment->id }})" class="btn btn-ghost btn-sm">Confirm</button>
                                        @endif
                                        @if ($appointment->isActive() && $appointment->isUpcoming())
                                            <button type="button" wire:click="cancel({{ $appointment->id }})" class="btn btn-danger btn-sm">Cancel</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="empty-row">No bookings match these filters yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $appointments->links('partials.pagination') }}
            </div>
        @endif
    </div>

    @if ($detail)
        <div class="drawer-backdrop" wire:click="closeAppointment"></div>
        <aside class="drawer">
            <button type="button" class="btn btn-quiet btn-sm drawer-close" wire:click="closeAppointment">✕</button>

            <span class="badge badge-{{ $detail->status }}">{{ $detail->status_label }}</span>
            <h3 style="margin-top: 12px;">{{ $detail->customer_name }}</h3>
            <p class="muted small">{{ $detail->customer_email }}@if ($detail->customer_phone) · {{ $detail->customer_phone }}@endif</p>

            <div class="summary-row" style="margin-top: 20px;">
                <span>Service</span><strong>{{ $detail->service->name }}</strong>
            </div>
            <div class="summary-row">
                <span>Date</span><strong>{{ $detail->starts_at->format('D, M j, Y') }}</strong>
            </div>
            <div class="summary-row">
                <span>Time</span><strong>{{ $detail->starts_at->format('H:i') }} – {{ $detail->ends_at->format('H:i') }}</strong>
            </div>
            <div class="summary-row">
                <span>Reference</span><strong class="ref">{{ $detail->reference }}</strong>
            </div>
            <div class="summary-row">
                <span>Booked</span><strong>{{ $detail->created_at->format('M j, Y H:i') }}</strong>
            </div>

            @if ($detail->notes)
                <p class="small" style="margin-top: 16px;"><strong>Notes:</strong> {{ $detail->notes }}</p>
            @endif

            <div style="display:flex; gap: 8px; margin-top: 24px;">
                @if ($detail->status === 'pending')
                    <button type="button" wire:click="confirm({{ $detail->id }})" class="btn btn-primary btn-sm">Confirm</button>
                @endif
                @if ($detail->isActive())
                    <button type="button" wire:click="cancel({{ $detail->id }})" class="btn btn-danger btn-sm">Cancel booking</button>
                @endif
                @if ($detail->status === 'confirmed' && ! $detail->isUpcoming())
                    <button type="button" wire:click="complete({{ $detail->id }})" class="btn btn-ghost btn-sm">Mark completed</button>
                @endif
            </div>
        </aside>
    @endif
</div>
