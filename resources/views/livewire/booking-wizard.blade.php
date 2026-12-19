<div class="booking-shell">
    <div class="wrap">

        @if ($appointment)
            <div class="card success-card" style="max-width: 720px; margin: 0 auto;">
                <div class="success-ring">✓</div>
                <h1 style="font-size: 1.9rem;">You're booked.</h1>
                <p class="muted" style="margin-top: 10px;">
                    A confirmation email is on its way to
                    <strong style="color: var(--ink);">{{ $appointment->customer_email }}</strong>.
                </p>

                <div class="ticket">
                    <div class="ticket-cell">
                        <div class="k">Reference</div>
                        <div class="v ref">{{ $appointment->reference }}</div>
                    </div>
                    <div class="ticket-cell">
                        <div class="k">Service</div>
                        <div class="v">{{ $appointment->service->name }}</div>
                    </div>
                    <div class="ticket-cell">
                        <div class="k">Date</div>
                        <div class="v">{{ $appointment->starts_at->format('l, F j, Y') }}</div>
                    </div>
                    <div class="ticket-cell">
                        <div class="k">Time</div>
                        <div class="v">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}</div>
                    </div>
                </div>

                <div style="display:flex; gap:10px; justify-content:center; flex-wrap: wrap;">
                    <button type="button" wire:click="bookAnother" class="btn btn-primary">Book another appointment</button>
                    @auth
                        <a href="{{ route('my-appointments') }}" class="btn btn-ghost">View my appointments</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-ghost">Create an account to track it</a>
                    @endauth
                </div>
            </div>
        @else
            <div class="stepper">
                <div class="stepper-item {{ $serviceId ? 'is-done' : 'is-active' }}">
                    <span class="num">1</span> Service
                </div>
                <span class="stepper-sep"></span>
                <div class="stepper-item {{ $selectedTime ? 'is-done' : ($serviceId ? 'is-active' : '') }}">
                    <span class="num">2</span> Date &amp; time
                </div>
                <span class="stepper-sep"></span>
                <div class="stepper-item {{ $selectedTime ? 'is-active' : '' }}">
                    <span class="num">3</span> Your details
                </div>
            </div>

            <div class="booking-grid">
                <div>
                    {{-- Step 1: service --}}
                    <div class="card panel">
                        <div class="panel-title">
                            <h3>1. Choose a service</h3>
                            @if ($service)
                                <button type="button" wire:click="$set('serviceId', null)" class="btn btn-quiet btn-sm">Change</button>
                            @endif
                        </div>

                        @if (! $service)
                            <div class="services-grid" style="margin-top: 0; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
                                @foreach ($services as $option)
                                    <button type="button"
                                            wire:click="selectService({{ $option->id }})"
                                            class="card service-card"
                                            style="text-align: left; cursor: pointer; border-color: var(--line);">
                                        <div class="service-top">
                                            <div>
                                                <h3 style="font-size: 1rem;">{{ $option->name }}</h3>
                                                <div class="service-meta" style="margin-top: 6px;">
                                                    <span>{{ $option->duration_minutes }} min</span>
                                                    <span>${{ $option->price_label }}</span>
                                                </div>
                                            </div>
                                            <span class="service-swatch" style="width: 30px; height: 30px; background: {{ $option->color }};"></span>
                                        </div>
                                        <p class="muted small">{{ \Illuminate\Support\Str::limit($option->description, 90) }}</p>
                                        <span class="small" style="color: var(--brand); font-weight: 600;">Select →</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <span class="service-swatch" style="background: {{ $service->color }};"></span>
                                <div>
                                    <strong>{{ $service->name }}</strong>
                                    <div class="small muted">{{ $service->duration_minutes }} minutes · ${{ $service->price_label }}</div>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($service)
                        {{-- Step 2: date --}}
                        <div class="card panel">
                            <div class="panel-title">
                                <h3>2. Pick a date</h3>
                                <div class="week-nav">
                                    <button type="button" wire:click="previousMonth" class="btn btn-ghost btn-sm">←</button>
                                    <button type="button" wire:click="nextMonth" class="btn btn-ghost btn-sm">→</button>
                                </div>
                            </div>

                            <div class="cal-head">
                                <strong>{{ $monthLabel }}</strong>
                                <span class="small muted">Days with open slots are highlighted</span>
                            </div>

                            <div class="cal-grid">
                                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)
                                    <div class="cal-dow">{{ $dow }}</div>
                                @endforeach

                                @foreach ($weeks as $week)
                                    @foreach ($week as $day)
                                        @php
                                            $isOpen = $day['inMonth'] && $day['available'] > 0 && ! $day['isPast'];
                                            $isSelected = $selectedDate === $day['date']->toDateString();
                                        @endphp
                                        <div class="cal-day {{ $isOpen ? 'is-open' : '' }} {{ $isSelected ? 'is-selected' : '' }} {{ ! $day['inMonth'] ? 'is-out' : '' }}"
                                             @if ($isOpen) wire:click="selectDate('{{ $day['date']->toDateString() }}')" @endif>
                                            <span>{{ $day['date']->day }}</span>
                                            @if ($isOpen)
                                                <span class="count">{{ $day['available'] }} left</span>
                                            @endif
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>

                        {{-- Step 2b: time --}}
                        @if ($selectedDate)
                            <div class="card panel">
                                <div class="panel-title">
                                    <h3>Available times on {{ \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $selectedDate)->format('D, M j') }}</h3>
                                    <span class="small muted">{{ $service->duration_minutes }} min each</span>
                                </div>

                                @error('slot')
                                    <div class="alert alert-error">{{ $message }}</div>
                                @enderror

                                @if ($daySlots->isEmpty())
                                    <div class="empty-state">
                                        Every slot on this day is taken. Try another date.
                                    </div>
                                @else
                                    <div class="slot-grid">
                                        @foreach ($daySlots as $slot)
                                            <button type="button"
                                                    wire:click="selectTime('{{ $slot['label'] }}')"
                                                    class="slot {{ $selectedTime === $slot['label'] ? 'is-selected' : '' }}">
                                                {{ $slot['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Summary rail --}}
                <aside class="card panel summary">
                    <h3>Your booking</h3>

                    <div class="summary-row">
                        <span>Service</span>
                        <strong>{{ $service?->name ?? '—' }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Date</span>
                        <strong>{{ $selectedDate ? \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $selectedDate)->format('D, M j, Y') : '—' }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Time</span>
                        <strong>{{ $selectedTime ?? '—' }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Duration</span>
                        <strong>{{ $service ? $service->duration_minutes.' min' : '—' }}</strong>
                    </div>
                    <div class="summary-total">
                        <span>Total</span>
                        <span>{{ $service ? '$'.$service->price_label : '$0.00' }}</span>
                    </div>

                    <form wire:submit="book" style="margin-top: 20px;">
                        <div class="field">
                            <label for="customerName">Full name</label>
                            <input id="customerName" type="text" wire:model="customerName"
                                   class="input @error('customerName') has-error @enderror" placeholder="Your name">
                            @error('customerName') <div class="error">{{ $message }}</div> @enderror
                        </div>

                        <div class="field">
                            <label for="customerEmail">Email</label>
                            <input id="customerEmail" type="email" wire:model="customerEmail"
                                   class="input @error('customerEmail') has-error @enderror" placeholder="you@example.com">
                            @error('customerEmail') <div class="error">{{ $message }}</div> @enderror
                        </div>

                        <div class="field">
                            <label for="customerPhone">Phone <span class="muted">(optional)</span></label>
                            <input id="customerPhone" type="text" wire:model="customerPhone" class="input" placeholder="+20 100 000 0000">
                            @error('customerPhone') <div class="error">{{ $message }}</div> @enderror
                        </div>

                        <div class="field">
                            <label for="notes">Notes <span class="muted">(optional)</span></label>
                            <textarea id="notes" wire:model="notes" class="input" rows="2" placeholder="Anything we should know?"></textarea>
                        </div>

                        @error('selectedDate') <div class="error" style="margin-bottom: 10px;">{{ $message }}</div> @enderror
                        @error('selectedTime') <div class="error" style="margin-bottom: 10px;">{{ $message }}</div> @enderror

                        <button type="submit" class="btn btn-primary btn-block btn-lg"
                                @if (! $selectedTime) disabled @endif
                                wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="book">Confirm booking</span>
                            <span wire:loading wire:target="book">Booking…</span>
                        </button>

                        <p class="hint center" style="margin-top: 10px;">
                            @if ($selectedTime)
                                You'll get a confirmation email right away.
                            @else
                                Pick a date and a time to continue.
                            @endif
                        </p>
                    </form>
                </aside>
            </div>
        @endif
    </div>
</div>
