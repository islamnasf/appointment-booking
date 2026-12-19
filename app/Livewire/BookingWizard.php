<?php

namespace App\Livewire;

use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\BookingService;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Book an appointment')]
class BookingWizard extends Component
{
    public ?int $serviceId = null;

    public string $month = '';

    public ?string $selectedDate = null;

    public ?string $selectedTime = null;

    public string $customerName = '';

    public string $customerEmail = '';

    public string $customerPhone = '';

    public string $notes = '';

    public ?string $bookedReference = null;

    public function mount(): void
    {
        $this->month = now()->format('Y-m');

        if (auth()->check()) {
            $this->customerName = auth()->user()->name;
            $this->customerEmail = auth()->user()->email;
            $this->customerPhone = (string) auth()->user()->phone;
        }

        if (request()->filled('service')) {
            $service = Service::active()->where('slug', request('service'))->first();
            if ($service) {
                $this->serviceId = $service->id;
            }
        }
    }

    public function selectService(int $serviceId): void
    {
        $this->serviceId = $serviceId;
        $this->selectedDate = null;
        $this->selectedTime = null;
        $this->month = now()->format('Y-m');
        $this->resetErrorBag();
    }

    public function previousMonth(): void
    {
        $this->month = CarbonImmutable::createFromFormat('Y-m', $this->month)->subMonth()->format('Y-m');
        $this->selectedDate = null;
        $this->selectedTime = null;
    }

    public function nextMonth(): void
    {
        $this->month = CarbonImmutable::createFromFormat('Y-m', $this->month)->addMonth()->format('Y-m');
        $this->selectedDate = null;
        $this->selectedTime = null;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedTime = null;
        $this->resetErrorBag('slot');
    }

    public function selectTime(string $time): void
    {
        $this->selectedTime = $time;
        $this->resetErrorBag('slot');
    }

    public function book(BookingService $booking): void
    {
        $service = $this->service();
        abort_if(! $service, 404);

        $validated = $this->validate([
            'selectedDate' => ['required', 'date_format:Y-m-d'],
            'selectedTime' => ['required', 'date_format:H:i'],
            'customerName' => ['required', 'string', 'min:2', 'max:120'],
            'customerEmail' => ['required', 'email', 'max:190'],
            'customerPhone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $startsAt = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $validated['selectedDate'].' '.$validated['selectedTime'],
        );

        try {
            $appointment = $booking->book($service, $startsAt, [
                'customer_name' => $validated['customerName'],
                'customer_email' => $validated['customerEmail'],
                'customer_phone' => $validated['customerPhone'] ?: null,
                'notes' => $validated['notes'] ?: null,
            ], auth()->user());
        } catch (SlotUnavailableException $e) {
            $this->selectedTime = null;
            $this->addError('slot', $e->getMessage());

            return;
        }

        $this->bookedReference = $appointment->reference;
        $this->dispatch('booking-created', reference: $appointment->reference);
    }

    public function bookAnother(): void
    {
        $this->reset(['selectedDate', 'selectedTime', 'notes', 'bookedReference', 'customerPhone']);
        $this->selectedTime = null;
        $this->resetErrorBag();
    }

    protected function service(): ?Service
    {
        return $this->serviceId ? Service::active()->find($this->serviceId) : null;
    }

    /**
     * Month grid, six rows of seven days.
     *
     * @return array<int, array<int, array{date: CarbonImmutable, inMonth: bool, available: int, isPast: bool}>>
     */
    protected function calendar(): array
    {
        $month = CarbonImmutable::createFromFormat('Y-m', $this->month)->startOfMonth();
        $service = $this->service();
        $availability = $service ? app(SlotGenerator::class)->availabilityForMonth($service, $month) : [];

        $start = $month->startOfWeek(CarbonImmutable::MONDAY);
        $weeks = [];

        for ($week = 0; $week < 6; $week++) {
            $row = [];
            for ($day = 0; $day < 7; $day++) {
                $date = $start->addDays($week * 7 + $day);
                $row[] = [
                    'date' => $date,
                    'inMonth' => $date->month === $month->month,
                    'available' => $availability[$date->toDateString()] ?? 0,
                    'isPast' => $date->lt(CarbonImmutable::today()),
                ];
            }
            $weeks[] = $row;
        }

        return $weeks;
    }

    /**
     * @return Collection<int, array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, label: string}>
     */
    protected function slots(): Collection
    {
        $service = $this->service();

        if (! $service || ! $this->selectedDate) {
            return collect();
        }

        return collect(app(SlotGenerator::class)->slotsFor(
            $service,
            CarbonImmutable::createFromFormat('Y-m-d', $this->selectedDate)->startOfDay(),
        ));
    }

    public function render()
    {
        return view('livewire.booking-wizard', [
            'services' => Service::active()->orderBy('name')->get(),
            'service' => $this->service(),
            'weeks' => $this->calendar(),
            'daySlots' => $this->slots(),
            'monthLabel' => CarbonImmutable::createFromFormat('Y-m', $this->month)->format('F Y'),
            'appointment' => $this->bookedReference
                ? Appointment::with('service')->where('reference', $this->bookedReference)->first()
                : null,
        ]);
    }
}
