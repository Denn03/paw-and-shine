<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'cancelled', 'completed'];

    public const BLOCKING = ['pending', 'confirmed'];

    public const PAYMENTS = ['unpaid', 'paid', 'refunded'];

    public const METHODS = ['cash' => 'Cash', 'kpay' => 'KPay', 'wave_pay' => 'Wave Pay', 'aya_pay' => 'AYA Pay'];

    protected $fillable = [
        'reference', 'pet_id', 'service_id', 'appointment_date', 'start_time', 'end_time',
        'service_minutes', 'buffer_minutes', 'reserved_minutes', 'total_price', 'status',
        'payment_status', 'payment_method', 'payment_received_on', 'instructions', 'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date', 'payment_received_on' => 'date', 'total_price' => 'decimal:2',
            'service_minutes' => 'integer', 'buffer_minutes' => 'integer', 'reserved_minutes' => 'integer',
        ];
    }

    protected function appointmentDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => CarbonImmutable::parse($value)->toDateString());
    }

    protected function paymentReceivedOn(): Attribute
    {
        return Attribute::make(set: fn ($value) => $value === null ? null : CarbonImmutable::parse($value)->toDateString());
    }

    public static function paymentMethodLabel(string $method): string
    {
        return self::METHODS[$method] ?? ($method === 'bank_transfer' ? 'Bank transfer (legacy)' : Str::headline($method));
    }

    public function paymentMethodChoices(): array
    {
        return self::METHODS + [$this->payment_method => self::paymentMethodLabel($this->payment_method)];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot('service_name', 'price', 'duration_minutes');
    }

    #[Scope]
    protected function withDetails(Builder $query): void
    {
        $query->with(['pet', 'services', 'service']);
    }

    #[Scope]
    protected function blocking(Builder $query): void
    {
        $query->whereIn('status', self::BLOCKING);
    }

    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $now = now();
        $query->blocking()->where(function (Builder $query) use ($now) {
            $query->where('appointment_date', '>', $now->toDateString())
                ->orWhere(fn (Builder $query) => $query->where('appointment_date', $now->toDateString())
                    ->where('end_time', '>', $now->format('H:i:s')));
        });
    }

    public function serviceLines(): Collection
    {
        if ($this->services->isEmpty()) {
            return collect([[
                'name' => $this->service?->name ?? 'Grooming service',
                'minutes' => $this->service_minutes,
                'price' => $this->total_price,
            ]]);
        }

        return $this->services->map(fn (Service $service) => [
            'name' => $service->pivot->service_name,
            'minutes' => $service->pivot->duration_minutes,
            'price' => $service->pivot->price,
        ]);
    }
}
