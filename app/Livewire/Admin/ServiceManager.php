<?php

namespace App\Livewire\Admin;

use App\Models\Availability;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Services & availability')]
class ServiceManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public int $duration_minutes = 30;

    public string $price = '0';

    public string $color = '#0f766e';

    public bool $is_active = true;

    /**
     * @var array<int, array{weekday: int, start_time: string, end_time: string}>
     */
    public array $windows = [];

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    protected function authorizeAdmin(): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403, 'Only an administrator can change services.');
        }
    }

    public function create(): void
    {
        $this->authorizeAdmin();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeAdmin();

        $service = Service::with('availabilities')->findOrFail($id);

        $this->editingId = $service->id;
        $this->name = $service->name;
        $this->description = (string) $service->description;
        $this->duration_minutes = $service->duration_minutes;
        $this->price = (string) $service->price;
        $this->color = $service->color;
        $this->is_active = $service->is_active;
        $this->windows = $service->availabilities
            ->sortBy('weekday')
            ->map(fn (Availability $window) => [
                'weekday' => $window->weekday,
                'start_time' => $window->start_time,
                'end_time' => $window->end_time,
            ])
            ->values()
            ->all();

        if ($this->windows === []) {
            $this->addWindow();
        }

        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function addWindow(): void
    {
        $this->windows[] = ['weekday' => 1, 'start_time' => '09:00', 'end_time' => '17:00'];
    }

    public function removeWindow(int $index): void
    {
        unset($this->windows[$index]);
        $this->windows = array_values($this->windows);
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['boolean'],
            'windows' => ['required', 'array', 'min:1'],
            'windows.*.weekday' => ['required', 'integer', 'min:0', 'max:6'],
            'windows.*.start_time' => ['required', 'date_format:H:i'],
            'windows.*.end_time' => ['required', 'date_format:H:i', 'after:windows.*.start_time'],
        ], [
            'windows.required' => 'Add at least one weekly availability window.',
            'windows.*.end_time.after' => 'Each window must end after it starts.',
        ]);

        $attributes = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'duration_minutes' => $validated['duration_minutes'],
            'price' => $validated['price'],
            'color' => $validated['color'],
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId) {
            $service = Service::findOrFail($this->editingId);
            $service->update($attributes);
        } else {
            $service = Service::create($attributes);
        }

        $service->availabilities()->delete();
        foreach ($validated['windows'] as $window) {
            $service->availabilities()->create($window);
        }

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', "Service \"{$service->name}\" saved.");
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeAdmin();

        $service = Service::findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorizeAdmin();

        $service = Service::withCount('appointments')->findOrFail($id);

        if ($service->appointments_count > 0) {
            session()->flash('error', 'This service has bookings, so it can be deactivated but not deleted.');

            return;
        }

        $service->delete();
        session()->flash('status', 'Service deleted.');
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'description', 'duration_minutes', 'price', 'color', 'is_active', 'windows']);
        $this->duration_minutes = 30;
        $this->price = '0';
        $this->color = '#0f766e';
        $this->is_active = true;
        $this->windows = [];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.service-manager', [
            'services' => Service::withCount('availabilities')->orderBy('name')->get(),
            'weekdays' => Availability::weekdayNames(),
        ]);
    }
}
