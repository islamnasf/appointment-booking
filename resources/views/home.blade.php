@extends('layouts.app')

@section('content')
@php
    $featured = $services->first();
    $featuredNext = $featured ? ($nextAvailable[$featured->id] ?? null) : null;
@endphp

<section class="hero">
    <div class="wrap">
        <div>
            <span class="hero-badge"><span class="dot"></span> Live availability · no double bookings</span>
            <h1>Booking that feels effortless.</h1>
            <p class="lede">
                Cadence gives service businesses a real booking page: customers pick a service and a
                free slot, the system blocks the time the moment they confirm, and the team sees
                everything on one calendar.
            </p>
            <div class="hero-actions">
                <a href="{{ route('book') }}" class="btn btn-primary btn-lg">Book an appointment</a>
                <a href="#services" class="btn btn-ghost btn-lg">Browse services</a>
            </div>
        </div>

        <div class="hero-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
                <div>
                    <h4>{{ $featured?->name ?? 'Consultation' }}</h4>
                    <span class="small muted">
                        {{ $featured?->duration_minutes ?? 30 }} min ·
                        {{ $featuredNext ? $featuredNext['date']->format('D, M j') : 'next week' }}
                    </span>
                </div>
                <span class="hero-slot is-picked" style="padding:6px 10px;">Next open</span>
            </div>

            <div class="hero-slot-grid">
                @forelse ($featuredSlots as $index => $slot)
                    <div class="hero-slot {{ $index === 0 ? 'is-picked' : '' }}">{{ $slot['label'] }}</div>
                @empty
                    <div class="hero-slot" style="grid-column: span 4;">Fully booked this fortnight</div>
                @endforelse
            </div>

            <div class="hero-row">
                <span class="small muted">Slot locked at confirm</span>
                <strong class="small">
                    {{ $featuredNext ? $featuredNext['date']->format('D, M j').' · '.$featuredNext['time'] : 'Fully booked' }}
                </strong>
            </div>
        </div>
    </div>
</section>

<section class="section" id="services">
    <div class="wrap">
        <span class="eyebrow">Services</span>
        <h2 style="margin-top: 10px;">Pick what you need</h2>
        <p class="muted" style="margin-top: 10px; max-width: 42em;">
            Every service has its own duration and weekly availability, so the calendar only offers
            slots that actually fit.
        </p>

        <div class="services-grid">
            @foreach ($services as $service)
                @php $next = $nextAvailable[$service->id] ?? null; @endphp
                <article class="card service-card">
                    <div class="service-top">
                        <div>
                            <h3>{{ $service->name }}</h3>
                            <div class="service-meta" style="margin-top: 6px;">
                                <span>{{ $service->duration_minutes }} min</span>
                                <span>${{ $service->price_label }}</span>
                            </div>
                        </div>
                        <span class="service-swatch" style="background: {{ $service->color }};"></span>
                    </div>

                    <p class="muted small">{{ \Illuminate\Support\Str::limit($service->description, 120) }}</p>

                    <p class="small" style="color: var(--brand); font-weight: 600;">
                        @if ($next)
                            Next: {{ $next['date']->format('D, M j') }} at {{ $next['time'] }}
                        @else
                            No openings in the next two weeks
                        @endif
                    </p>

                    <a href="{{ route('book', ['service' => $service->slug]) }}" class="btn btn-ghost btn-block">Book this</a>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section-tight" style="background: #fff; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line);">
    <div class="wrap">
        <span class="eyebrow">How it works</span>
        <div class="steps">
            <div class="card step">
                <div class="step-num">1</div>
                <h3>Choose a service</h3>
                <p class="muted small" style="margin-top: 8px;">Each service carries its own duration and availability windows.</p>
            </div>
            <div class="card step">
                <div class="step-num">2</div>
                <h3>Pick a free slot</h3>
                <p class="muted small" style="margin-top: 8px;">The calendar only shows times that are still open, with a minimum lead time.</p>
            </div>
            <div class="card step">
                <div class="step-num">3</div>
                <h3>Confirm and relax</h3>
                <p class="muted small" style="margin-top: 8px;">The slot is held the moment you confirm, and a confirmation email goes out instantly.</p>
            </div>
        </div>
    </div>
</section>
@endsection
