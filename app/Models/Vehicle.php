<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'brand',
        'type',
        'production_year',
        'plate_number',
        'passenger_capacity',
        'transmission',
        'fuel_type',
        'price_per_day',
        'description',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_year' => 'integer',
            'passenger_capacity' => 'integer',
            'price_per_day' => 'decimal:2',
            'status' => VehicleStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(VehicleImage::class);
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(VehicleImage::class)->where('is_primary', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $image = $this->relationLoaded('primaryImage') ? $this->primaryImage : null;

        if (! $image && $this->relationLoaded('images')) {
            $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        }

        if (! $image) {
            $image = $this->primaryImage()->first() ?? $this->images()->first();
        }

        return $image?->url;
    }
}
