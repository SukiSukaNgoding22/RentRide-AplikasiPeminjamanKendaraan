<?php

namespace App\Models;

use App\Enums\InspectionType;
use App\Enums\RentalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'pickup_staff_id',
        'return_staff_id',
        'identity_verified',
        'pickup_at',
        'expected_return_at',
        'actual_return_at',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'identity_verified' => 'boolean',
            'pickup_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'actual_return_at' => 'datetime',
            'status' => RentalStatus::class,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function pickupStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pickup_staff_id');
    }

    public function returnStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'return_staff_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function preRentalInspection(): HasOne
    {
        return $this->hasOne(Inspection::class)
            ->where('inspection_type', InspectionType::PreRental->value);
    }

    public function postRentalInspection(): HasOne
    {
        return $this->hasOne(Inspection::class)
            ->where('inspection_type', InspectionType::PostRental->value);
    }

    public function additionalCharges(): HasMany
    {
        return $this->hasMany(AdditionalCharge::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
