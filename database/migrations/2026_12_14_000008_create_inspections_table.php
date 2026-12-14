<?php

use App\Enums\InspectionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')
                ->constrained('rentals')
                ->cascadeOnDelete();
            $table->foreignId('staff_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->enum('inspection_type', InspectionType::values());
            $table->text('physical_condition');
            $table->string('fuel_level', 50);
            $table->text('accessories')->nullable();
            $table->text('damage_notes')->nullable();
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->unique(['rental_id', 'inspection_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
