<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $statusCounts = Appointment::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'metrics' => [
                ['Customers', User::where('role', 'customer')->count(), 'people'],
                ['Pets', Pet::count(), 'paw'],
                ['Services', Service::count(), 'scissors'],
                ['Appointments', $statusCounts->sum(), 'calendar3'],
                ['Pending', $statusCounts['pending'] ?? 0, 'hourglass-split'],
                ['Confirmed', $statusCounts['confirmed'] ?? 0, 'calendar-check'],
                ['Completed', $statusCounts['completed'] ?? 0, 'check2-circle'],
                ['Cancelled', $statusCounts['cancelled'] ?? 0, 'x-circle'],
            ],
            'appointments' => Appointment::withDetails()->with('user')->latest()->take(5)->get(),
            'upcoming' => Appointment::upcoming()->withDetails()->with('user')->orderBy('appointment_date')->orderBy('start_time')->take(5)->get(),
        ]);
    }
}
