<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', UserRole::values())
                ->default(UserRole::Customer->value)
                ->after('password');
            $table->string('phone', 30)->nullable()->after('role');
            $table->text('address')->nullable()->after('phone');
            $table->string('id_card_number', 50)->nullable()->after('address');
            $table->string('profile_photo')->nullable()->after('id_card_number');
            $table->boolean('is_active')->default(true)->after('profile_photo');
            $table->softDeletes();

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'role',
                'phone',
                'address',
                'id_card_number',
                'profile_photo',
                'is_active',
            ]);
        });
    }
};
