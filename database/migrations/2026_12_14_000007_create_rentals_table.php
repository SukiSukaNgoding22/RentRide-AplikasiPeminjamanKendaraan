<?php

use App\Enums\RentalStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')
                ->unique()
                ->constrained('bookings')
                ->cascadeOnDelete();
            $table->foreignId('pickup_staff_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('return_staff_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('identity_verified')->default(false);
            $table->timestamp('pickup_at')->nullable();
            $table->timestamp('expected_return_at')->nullable();
            $table->timestamp('actual_return_at')->nullable();
            $table->enum('status', RentalStatus::values())
                ->default(RentalStatus::Scheduled->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
