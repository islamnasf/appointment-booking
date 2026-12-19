<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Service;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Bookings dashboard')]
class BookingBoard extends Component
{
    use WithPagination;

    public string $weekStart = '';

    public string $status = 'all';

    public string $serviceFilter = 'all';

    public string $search = '';

    public string $view = 'calendar';

    public ?int $selectedAppointment = null;

    public function mount(): void
    {
        $next = Appointment::query()->blocking()->upcoming()->orderBy('starts_at')->first();

        $this->weekStart = ($next?->starts_at ?? CarbonImmutable::now())
            ->toImmutable()
            ->startOfWeek(CarbonImmutable::MONDAY)
            ->toDateString();
    }

    public function previousWeek(): void
    {
        $this->weekStart = CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->subWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        $this->weekStart = CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->addWeek()->toDateString();
    }

    public function thisWeek(): void
    {
        $this->weekStart = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
    }

    public function show(string $view): void
    {
        $this->view = $view;
        $this->resetPage();
    }

    public function confirm(int $id, BookingService $booking): void
    {
        $appointment = Appointment::findOrFail($id);
        $this->ensureCan('confirm', $appointment);

        $booking->confirm($appointment);
        session()->flash('status', "Booking {$appointment->reference} confirmed.");
    }

    public function cancel(int $id, BookingService $booking): void
    {
        $appointment = Appointment::findOrFail($id);
        $this->ensureCan('cancel', $appointment);

        $booking->cancel($appointment);
        session()->flash('status', "Booking {$appointment->reference} cancelled.");
    }

    public function complete(int $id): void
    {
        $appointment = Appointment::findOrFail($id);
        $this->ensureCan('update', $appointment);

        $appointment->update(['status' => Appointment::STATUS_COMPLETED]);
        session()->flash('status', "Booking {$appointment->reference} marked as completed.");
    }

    public function openAppointment(int $id): void
    {
        $this->selectedAppointment = $id;
    }

    public function closeAppointment(): void
    {
        $this->selectedAppointment = null;
    }

    protected function ensureCan(string $ability, Appointment $appointment): void
    {
        if (! Auth::user()->can($ability, $appointment)) {
            abort(403);
        }
    }

    protected function weekAppointments()
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->startOfDay();
        $end = $start->addDays(7);

        return Appointment::with('service')
            ->where('starts_at', '>=', $start)
            ->where('starts_at', '<', $end)
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED])
            ->orderBy('starts_at')
            ->get();
    }

    protected function filteredAppointments()
    {
        return Appointment::with('service')
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->serviceFilter !== 'all', fn ($q) => $q->where('service_id', $this->serviceFilter))
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('customer_name', 'like', $term)
                        ->orWhere('customer_email', 'like', $term)
                        ->orWhere('reference', 'like', $term);
                });
            })
            ->orderByDesc('starts_at')
            ->paginate(10);
    }

    public function render()
    {
        $weekAppointments = $this->weekAppointments();

        $days = collect(range(0, 6))->map(function ($offset) use ($weekAppointments) {
            $day = CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->addDays($offset);

            return [
                'date' => $day,
                'isToday' => $day->isToday(),
                'appointments' => $weekAppointments->filter(
                    fn (Appointment $appointment) => $appointment->starts_at->isSameDay($day)
                )->values(),
            ];
        });

        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();

        return view('livewire.admin.booking-board', [
            'days' => $days,
            'appointments' => $this->filteredAppointments(),
            'services' => Service::orderBy('name')->get(),
            'stats' => [
                'today' => Appointment::whereDate('starts_at', $today)->blocking()->count(),
                'upcoming' => Appointment::upcoming()->blocking()->count(),
                'pending' => Appointment::where('status', Appointment::STATUS_PENDING)->upcoming()->count(),
                'month' => Appointment::where('starts_at', '>=', $monthStart)->blocking()->count(),
            ],
            'weekLabel' => CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->format('M j')
                .' – '.CarbonImmutable::createFromFormat('Y-m-d', $this->weekStart)->addDays(6)->format('M j, Y'),
            'detail' => $this->selectedAppointment
                ? Appointment::with('service')->find($this->selectedAppointment)
                : null,
        ]);
    }
}
