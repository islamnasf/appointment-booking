<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent: safe to run on every deploy of the demo.
        User::updateOrCreate(['email' => 'admin@cadence.test'], [
            'name' => 'Islam Nasef',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'phone' => '+201225933893',
        ]);

        User::updateOrCreate(['email' => 'staff@cadence.test'], [
            'name' => 'Mariam Adel',
            'password' => 'password',
            'role' => User::ROLE_STAFF,
        ]);

        $customer = User::updateOrCreate(['email' => 'customer@cadence.test'], [
            'name' => 'Omar Khaled',
            'password' => 'password',
            'role' => User::ROLE_CUSTOMER,
            'phone' => '+201000000001',
        ]);

        $consultation = Service::updateOrCreate(['slug' => 'discovery-call'], [
            'name' => 'Discovery Call',
            'slug' => 'discovery-call',
            'description' => 'A 30-minute call to understand your goals and recommend the right next step.',
            'duration_minutes' => 30,
            'price' => 45,
            'color' => '#0f766e',
            'is_active' => true,
        ]);

        $strategy = Service::updateOrCreate(['slug' => 'strategy-session'], [
            'name' => 'Strategy Session',
            'description' => 'A focused one-hour working session with a written action plan afterwards.',
            'duration_minutes' => 60,
            'price' => 120,
            'color' => '#0ea5e9',
            'is_active' => true,
        ]);

        $review = Service::updateOrCreate(['slug' => 'technical-review'], [
            'name' => 'Technical Review',
            'description' => 'We review your Laravel codebase and leave a prioritised list of fixes.',
            'duration_minutes' => 45,
            'price' => 90,
            'color' => '#7c3aed',
            'is_active' => true,
        ]);

        // Weekdays 09:00–12:00 for the short call.
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            $consultation->availabilities()->firstOrCreate(['weekday' => $weekday, 'start_time' => '09:00', 'end_time' => '12:00']);
        }

        // Weekdays 13:00–17:00 for the strategy session.
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            $strategy->availabilities()->firstOrCreate(['weekday' => $weekday, 'start_time' => '13:00', 'end_time' => '17:00']);
        }

        // Saturday mornings for the technical review.
        $review->availabilities()->firstOrCreate(['weekday' => 6, 'start_time' => '10:00', 'end_time' => '14:00']);

        if (Appointment::query()->exists()) {
            return;
        }

        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->setTime(9, 0);

        $demo = [
            ['service' => $consultation, 'offset' => 0, 'hour' => 9, 'name' => 'Yasmin Farid', 'email' => 'yasmin@example.com', 'status' => Appointment::STATUS_CONFIRMED],
            ['service' => $consultation, 'offset' => 0, 'hour' => 10, 'name' => 'Hassan Ali', 'email' => 'hassan@example.com', 'status' => Appointment::STATUS_PENDING],
            ['service' => $strategy, 'offset' => 1, 'hour' => 14, 'name' => 'Nour El Din', 'email' => 'nour@example.com', 'status' => Appointment::STATUS_CONFIRMED],
            ['service' => $strategy, 'offset' => 2, 'hour' => 15, 'name' => 'Salma Youssef', 'email' => 'salma@example.com', 'status' => Appointment::STATUS_PENDING],
            ['service' => $consultation, 'offset' => 3, 'hour' => 11, 'name' => 'Karim Adel', 'email' => 'karim@example.com', 'status' => Appointment::STATUS_CONFIRMED],
        ];

        foreach ($demo as $row) {
            $startsAt = $nextMonday->copy()->addDays($row['offset'])->setTime($row['hour'], 0);

            Appointment::create([
                'service_id' => $row['service']->id,
                'customer_name' => $row['name'],
                'customer_email' => $row['email'],
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes($row['service']->duration_minutes),
                'status' => $row['status'],
                'confirmed_at' => $row['status'] === Appointment::STATUS_CONFIRMED ? now() : null,
            ]);
        }

        Appointment::create([
            'service_id' => $consultation->id,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'starts_at' => $nextMonday->copy()->addDay()->setTime(9, 0),
            'ends_at' => $nextMonday->copy()->addDay()->setTime(9, 30),
            'status' => Appointment::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
    }
}
