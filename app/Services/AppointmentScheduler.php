<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentScheduler
{
    public const OPENS = '09:00';

    public const CLOSES = '18:00';

    public const BUFFER = 15;

    public const STEP = 15;

    public function bookedIntervals(string $date): array
    {
        return Appointment::blocking()->where('appointment_date', $date)
            ->orderBy('start_time')->get(['start_time', 'end_time'])
            ->map(fn (Appointment $appointment) => [
                'start_time' => substr($appointment->start_time, 0, 5),
                'end_time' => substr($appointment->end_time, 0, 5),
                'status' => 'Booked',
            ])->all();
    }

    public function availability(array $data): array
    {
        return $this->quote($data, $this->selectedServices($data['service_ids']));
    }

    public function book(User $customer, array $data): Appointment
    {
        return DB::transaction(function () use ($customer, $data) {
            $this->lockDate($data['appointment_date']);

            $pet = $customer->pets()->lockForUpdate()->find($data['pet_id']);
            if (! $pet) {
                throw ValidationException::withMessages(['pet_id' => 'Please select one of your registered pets.']);
            }

            $services = $this->selectedServices($data['service_ids'], lock: true);
            $quote = $this->quote($data, $services, lock: true);
            unset($quote['available'], $quote['message']);

            $appointment = $customer->appointments()->create($quote + [
                'reference' => 'PS-'.Str::upper((string) Str::ulid()),
                'pet_id' => $pet->id,
                'appointment_date' => $data['appointment_date'],
                'payment_method' => $data['payment_method'],
                'instructions' => $data['instructions'] ?? null,
            ]);

            $appointment->services()->attach($services->mapWithKeys(fn (Service $service) => [
                $service->id => [
                    'service_name' => $service->name,
                    'price' => $service->price,
                    'duration_minutes' => $service->duration_minutes,
                ],
            ])->all());

            return $appointment;
        }, 5);
    }

    public function update(Appointment $appointment, array $data): Appointment
    {
        $date = $appointment->appointment_date->toDateString();

        return DB::transaction(function () use ($appointment, $date, $data) {
            $this->lockDate($date);
            $current = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if (in_array($data['status'] ?? $current->status, Appointment::BLOCKING, true)
                && ! in_array($current->status, Appointment::BLOCKING, true)) {
                if (CarbonImmutable::parse($date.' '.$current->start_time)->isPast()) {
                    throw ValidationException::withMessages(['status' => 'Only future appointments can be reopened.']);
                }

                $this->ensureFree($date, $current->start_time, $current->end_time, lock: true, except: $current->id, field: 'status');
            }

            $paymentStatus = $data['payment_status'] ?? $current->payment_status;
            if ($paymentStatus === 'paid') {
                $data['payment_received_on'] = $data['payment_received_on']
                    ?? $current->payment_received_on?->toDateString()
                    ?? ($current->payment_status === 'paid' ? null : now()->toDateString());
            } else {
                $data['payment_received_on'] = null;
            }

            $current->update($data);

            return $current;
        }, 5);
    }

    private function selectedServices(array $ids, bool $lock = false): Collection
    {
        $query = Service::active()->whereKey(array_map('intval', $ids))->orderBy('id');
        $services = $lock ? $query->lockForUpdate()->get() : $query->get();

        if ($services->count() !== count($ids)) {
            throw ValidationException::withMessages(['service_ids' => 'One or more selected services are no longer available.']);
        }

        return $services;
    }

    private function quote(array $data, Collection $services, bool $lock = false): array
    {
        $date = $data['appointment_date'];
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$data['start_time']);

        if ($start->minute % self::STEP !== 0) {
            throw ValidationException::withMessages(['start_time' => 'Please select a start time in 15-minute increments.']);
        }
        if ($start->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['start_time' => 'Please select a future appointment time.']);
        }
        if ($start->format('H:i') < self::OPENS) {
            throw ValidationException::withMessages(['start_time' => 'The shop opens at 09:00. Please select a later time.']);
        }

        $serviceMinutes = $services->sum('duration_minutes');
        $reserved = $serviceMinutes + self::BUFFER;
        $end = $start->addMinutes($reserved);

        if ($end->greaterThan($start->setTimeFromTimeString(self::CLOSES))) {
            throw ValidationException::withMessages(['start_time' => 'This appointment would finish after shop closing time (18:00).']);
        }

        $total = $services->sum(fn (Service $service) => Money::minorUnits($service->price));
        if ($total > 9_999_999_999) {
            throw ValidationException::withMessages(['service_ids' => 'The combined price exceeds the booking limit. Please select fewer services.']);
        }

        $this->ensureFree($date, $start->format('H:i:s'), $end->format('H:i:s'), $lock);

        return [
            'available' => true,
            'message' => 'Available! Your appointment can start at '.$start->format('H:i').' and finish at '.$end->format('H:i').'.',
            'start_time' => $start->format('H:i:s'),
            'end_time' => $end->format('H:i:s'),
            'service_minutes' => $serviceMinutes,
            'buffer_minutes' => self::BUFFER,
            'reserved_minutes' => $reserved,
            'total_price' => Money::decimal($total),
        ];
    }

    private function lockDate(string $date): void
    {
        // An upsert takes an exclusive write lock even when the date already exists.
        DB::table('appointment_days')->upsert(
            [['appointment_date' => $date]],
            ['appointment_date'],
            ['appointment_date'],
        );
    }

    private function ensureFree(string $date, string $start, string $end, bool $lock, ?int $except = null, string $field = 'start_time'): void
    {
        $query = Appointment::blocking()->where('appointment_date', $date)
            ->where('start_time', '<', $end)->where('end_time', '>', $start)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except));

        if ($lock) {
            // Use a current read after acquiring the per-day write lock.
            $query->lockForUpdate();
        }

        if ($query->first(['id'])) {
            throw ValidationException::withMessages([$field => 'This time is unavailable because it overlaps with an existing appointment.']);
        }
    }
}
