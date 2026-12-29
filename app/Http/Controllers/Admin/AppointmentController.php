<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DateFilters;
use App\Models\Appointment;
use App\Services\AppointmentScheduler;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $paymentMethods = Appointment::METHODS + ['bank_transfer' => Appointment::paymentMethodLabel('bank_transfer')];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Appointment::STATUSES)],
            'payment_status' => ['nullable', Rule::in(Appointment::PAYMENTS)],
            'payment_method' => ['nullable', Rule::in(array_keys($paymentMethods))],
        ] + DateFilters::RULES, DateFilters::MESSAGES);

        $matching = Appointment::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn ($query, $method) => $query->where('payment_method', $method))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->where('appointment_date', $date))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereBetween('appointment_date', [$from, $filters['to']]))
            ->when(filled($filters['q'] ?? null), fn ($query) => $query->where(function ($query) use ($filters) {
                $search = $filters['q'];
                $query->whereLike('reference', "%{$search}%")
                    ->orWhereHas('user', fn ($query) => $query->whereLike('name', "%{$search}%"))
                    ->orWhereHas('pet', fn ($query) => $query->whereLike('name', "%{$search}%"));
            }));
        $amount = (int) (clone $matching)->where('status', 'completed')->where('payment_status', 'paid')
            ->sum(DB::raw('ROUND(total_price * 100)'));
        $received = Money::mmk(Money::decimal($amount));
        $appointments = $matching->withDetails()->with('user')
            ->latest('appointment_date')->latest('start_time')->latest('id')->paginate(15)->withQueryString();

        return view('admin.appointments.index', compact('appointments', 'filters', 'paymentMethods', 'received'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function show(Appointment $appointment)
    {
        return view('appointments.show', ['appointment' => $appointment->load(['pet', 'services', 'service', 'user']), 'admin' => true]);
    }

    public function update(Request $request, Appointment $appointment, AppointmentScheduler $scheduler)
    {
        $data = $request->validate($this->stateRules($appointment) + [
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'payment_received_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        return $this->updated($request, $scheduler->update($appointment, $data));
    }

    public function updateState(Request $request, Appointment $appointment, AppointmentScheduler $scheduler)
    {
        $data = $request->validate($this->stateRules($appointment, ['sometimes']));
        if ($data === []) {
            throw ValidationException::withMessages(['status' => 'Choose an appointment or payment change.']);
        }

        return $this->updated($request, $scheduler->update($appointment, $data));
    }

    private function updated(Request $request, Appointment $appointment)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'The appointment was updated.',
                'status' => $appointment->status,
                'payment_status' => $appointment->payment_status,
                'payment_method' => $appointment->payment_method,
                'payment_method_label' => Appointment::paymentMethodLabel($appointment->payment_method),
                'payment_received_on' => $appointment->payment_received_on?->toDateString(),
                'payment_received_on_label' => $appointment->payment_received_on?->format('j M Y'),
            ]);
        }

        return back()->with('success', 'The appointment was updated.');
    }

    private function stateRules(Appointment $appointment, array $presence = []): array
    {
        return [
            'status' => [...$presence, 'required', Rule::in(Appointment::STATUSES)],
            'payment_status' => [...$presence, 'required', Rule::in(Appointment::PAYMENTS)],
            'payment_method' => [...$presence, 'required', Rule::in(array_keys($appointment->paymentMethodChoices()))],
        ];
    }
}
