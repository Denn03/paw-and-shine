<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Services\AppointmentScheduler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $scheduled = $request->string('sort')->toString() === 'scheduled';
        $appointments = $request->user()->appointments()->withDetails()
            ->when(in_array($status, Appointment::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($scheduled, fn ($query) => $query->latest('appointment_date')->latest('start_time'))
            ->latest('created_at')->latest('id')->paginate(12)->withQueryString();

        return view('appointments.index', compact('appointments', 'status', 'scheduled'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function create(Request $request)
    {
        return view('appointments.create', [
            'pets' => $request->user()->pets()->orderBy('name')->get(),
            'services' => Service::active()->orderBy('name')->get(),
            'selected' => $request->integer('service'),
        ]);
    }

    public function show(Appointment $appointment)
    {
        Gate::authorize('view', $appointment);

        return view('appointments.show', ['appointment' => $appointment->load(['pet', 'services', 'service'])]);
    }

    public function intervals(Request $request, AppointmentScheduler $scheduler)
    {
        $data = $request->validate(['appointment_date' => ['required', 'date_format:Y-m-d']], $this->messages());

        return response()->json(['intervals' => $scheduler->bookedIntervals($data['appointment_date'])])
            ->header('Cache-Control', 'private, no-store');
    }

    public function availability(Request $request, AppointmentScheduler $scheduler)
    {
        try {
            $data = $request->validate($this->timeRules(), $this->messages());

            return response()->json($scheduler->availability($data));
        } catch (ValidationException $error) {
            return response()->json([
                'available' => false,
                'message' => collect($error->errors())->flatten()->first(),
                'errors' => $error->errors(),
            ], 422);
        }
    }

    public function store(Request $request, AppointmentScheduler $scheduler)
    {
        $data = $request->validate($this->timeRules() + [
            'pet_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(array_keys(Appointment::METHODS))],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ], $this->messages());

        $appointment = $scheduler->book($request->user(), $data);

        return redirect()->route('appointments.show', $appointment)->with('success', 'Your appointment was booked and is awaiting confirmation.');
    }

    private function timeRules(): array
    {
        return [
            'service_ids' => ['required', 'array', 'list', 'min:1', 'max:25'],
            'service_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
        ];
    }

    private function messages(): array
    {
        return [
            'service_ids.required' => 'Please select at least one service.',
            'appointment_date.required' => 'Please select a valid date.',
            'appointment_date.date_format' => 'Please select a valid date.',
            'start_time.required' => 'Please select a valid time.',
            'start_time.date_format' => 'Please select a valid time.',
        ];
    }
}
