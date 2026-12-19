<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MyAppointmentsController extends Controller
{
    public function index(Request $request): View
    {
        $appointments = Appointment::with('service')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('starts_at')
            ->get();

        return view('my-appointments', [
            'appointments' => $appointments,
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        if (! $request->user()->can('cancel', $appointment)) {
            abort(403);
        }

        $booking->cancel($appointment);

        return back()->with('status', "Appointment {$appointment->reference} cancelled.");
    }
}
