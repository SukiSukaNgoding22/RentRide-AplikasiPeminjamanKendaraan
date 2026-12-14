<?php

use App\Enums\VehicleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('vehicle_categories')
                ->restrictOnDelete();
            $table->string('name');
            $table->string('brand');
            $table->string('type');
            $table->unsignedSmallInteger('production_year');
            $table->string('plate_number', 30)->unique();
            $table->unsignedTinyInteger('passenger_capacity');
            $table->string('transmission', 30);
            $table->string('fuel_type', 30);
            $table->decimal('price_per_day', 12, 2);
            $table->text('description')->nullable();
            $table->enum('status', VehicleStatus::values())
                ->default(VehicleStatus::Available->value);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index('price_per_day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
