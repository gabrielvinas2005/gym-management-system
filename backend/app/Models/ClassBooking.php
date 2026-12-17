<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['gym_class_id', 'member_id', 'status', 'booked_at'])]
class ClassBooking extends Model
{
    /**
     * @return BelongsTo<GymClass, $this>
     */
    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'booked_at' => 'datetime',
        ];
    }
}
