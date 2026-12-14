<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('additional_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')
                ->constrained('rentals')
                ->cascadeOnDelete();
            $table->foreignId('staff_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('charge_type', 50);
            $table->text('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_paid')->default(false);
            $table->string('payment_method', 50)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['rental_id', 'is_paid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('additional_charges');
    }
};
