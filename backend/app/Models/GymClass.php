<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\GymClassStatus;
use Database\Factories\GymClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'description',
    'trainer_id',
    'starts_at',
    'duration_minutes',
    'capacity',
    'location',
    'status',
])]
class GymClass extends Model
{
    /** @use HasFactory<GymClassFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    /**
     * @return HasMany<ClassBooking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function confirmedBookingsCount(): int
    {
        return $this->bookings()
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Attended->value])
            ->count();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'duration_minutes' => 'integer',
            'capacity' => 'integer',
            'status' => GymClassStatus::class,
        ];
    }
}
