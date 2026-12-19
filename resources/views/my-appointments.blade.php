@extends('layouts.app')

@section('content')
<div class="admin-shell">
    <div class="wrap">
        <div class="page-head">
            <div>
                <h1>My appointments</h1>
                <p class="sub">Everything you have booked with us.</p>
            </div>
            <a href="{{ route('book') }}" class="btn btn-primary">Book a new appointment</a>
        </div>

        @include('partials.flash')

        <div class="card panel">
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>When</th>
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
                                    <strong>{{ $appointment->starts_at->format('D, M j, Y') }}</strong>
                                    <div class="small muted">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}</div>
                                </td>
                                <td>{{ $appointment->service->name }}</td>
                                <td><span class="badge badge-{{ $appointment->status }}">{{ $appointment->status_label }}</span></td>
                                <td class="ref">{{ $appointment->reference }}</td>
                                <td style="text-align:right;">
                                    @if ($appointment->isActive() && $appointment->isUpcoming())
                                        <form method="POST" action="{{ route('my-appointments.cancel', $appointment) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                        </form>
                                    @else
                                        <span class="small muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">You have not booked anything yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
