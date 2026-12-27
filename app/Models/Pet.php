<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'species', 'breed', 'gender', 'date_of_birth',
        'estimated_age_months', 'weight', 'notes', 'image_path',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'estimated_age_months' => 'integer', 'weight' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function ageLabel(): string
    {
        $months = $this->date_of_birth ? (int) $this->date_of_birth->diffInMonths(today()) : $this->estimated_age_months;

        if ($months === null) {
            return 'Unknown';
        }

        $label = $months >= 12
            ? intdiv($months, 12).' yr'.($months % 12 ? ' '.($months % 12).' mo' : '')
            : $months.' mo';

        return $this->date_of_birth ? $label : 'About '.$label;
    }
}
