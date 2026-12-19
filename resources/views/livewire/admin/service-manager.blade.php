<div class="admin-shell">
    <div class="wrap">
        <div class="page-head">
            <div>
                <h1>Services &amp; availability</h1>
                <p class="sub">Each service carries its own duration and weekly opening hours.</p>
            </div>
            @if (! $showForm)
                <button type="button" wire:click="create" class="btn btn-primary">Add service</button>
            @endif
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if ($showForm)
            <div class="card panel" style="margin-bottom: 22px;">
                <div class="panel-title">
                    <h3>{{ $editingId ? 'Edit service' : 'New service' }}</h3>
                    <button type="button" wire:click="cancel" class="btn btn-quiet btn-sm">Cancel</button>
                </div>

                <form wire:submit="save">
                    <div class="field-row">
                        <div class="field">
                            <label for="name">Service name</label>
                            <input id="name" type="text" wire:model="name" class="input @error('name') has-error @enderror" placeholder="e.g. Strategy consultation">
                            @error('name') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="duration">Duration (minutes)</label>
                            <input id="duration" type="number" wire:model="duration_minutes" min="5" step="5" class="input @error('duration_minutes') has-error @enderror">
                            @error('duration_minutes') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label for="description">Description</label>
                        <textarea id="description" wire:model="description" class="input" rows="2" placeholder="What the customer gets"></textarea>
                        @error('description') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="price">Price ($)</label>
                            <input id="price" type="text" wire:model="price" class="input @error('price') has-error @enderror">
                            @error('price') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="color">Colour</label>
                            <input id="color" type="color" wire:model="color" class="input" style="height: 44px; padding: 4px;">
                            @error('color') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label style="display:flex; gap:8px; align-items:center;">
                            <input type="checkbox" wire:model="is_active"> Accepting bookings
                        </label>
                    </div>

                    <hr style="border:0; border-top:1px solid var(--line); margin: 20px 0;">

                    <div class="panel-title">
                        <h3 style="font-size:.95rem;">Weekly availability</h3>
                        <button type="button" wire:click="addWindow" class="btn btn-ghost btn-sm">Add window</button>
                    </div>

                    @error('windows') <div class="error" style="margin-bottom:10px;">{{ $message }}</div> @enderror

                    @foreach ($windows as $index => $window)
                        <div class="field-row" style="grid-template-columns: 1.4fr 1fr 1fr auto; align-items: end; margin-bottom: 10px;">
                            <div class="field" style="margin:0;">
                                <label>Day</label>
                                <select wire:model="windows.{{ $index }}.weekday" class="input">
                                    @foreach ($weekdays as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field" style="margin:0;">
                                <label>From</label>
                                <input type="time" wire:model="windows.{{ $index }}.start_time" class="input">
                            </div>
                            <div class="field" style="margin:0;">
                                <label>To</label>
                                <input type="time" wire:model="windows.{{ $index }}.end_time" class="input">
                            </div>
                            <button type="button" wire:click="removeWindow({{ $index }})" class="btn btn-danger btn-sm" style="margin-bottom: 2px;">✕</button>
                        </div>
                    @endforeach

                    <div style="margin-top: 20px;">
                        <button type="submit" class="btn btn-primary">
                            {{ $editingId ? 'Save changes' : 'Create service' }}
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <div class="card panel">
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Duration</th>
                            <th>Price</th>
                            <th>Availability</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                            <tr>
                                <td>
                                    <span style="display:inline-flex; align-items:center; gap:10px;">
                                        <span class="service-swatch" style="width:14px;height:14px;border-radius:4px;background:{{ $service->color }};"></span>
                                        <span class="who">{{ $service->name }}
                                            <small>{{ \Illuminate\Support\Str::limit($service->description, 60) }}</small>
                                        </span>
                                    </span>
                                </td>
                                <td>{{ $service->duration_minutes }} min</td>
                                <td>${{ $service->price_label }}</td>
                                <td class="small muted">{{ $service->availabilities_count }} window(s)</td>
                                <td>
                                    <span class="badge {{ $service->is_active ? 'badge-confirmed' : 'badge-cancelled' }}">
                                        {{ $service->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                </td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button" wire:click="edit({{ $service->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                    <button type="button" wire:click="toggleActive({{ $service->id }})" class="btn btn-quiet btn-sm">
                                        {{ $service->is_active ? 'Pause' : 'Activate' }}
                                    </button>
                                    <button type="button" wire:click="delete({{ $service->id }})" class="btn btn-danger btn-sm">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-row">No services yet. Add the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
