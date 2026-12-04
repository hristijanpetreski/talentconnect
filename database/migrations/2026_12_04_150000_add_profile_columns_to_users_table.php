<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Plain strings, not a native database enum, so SQLite tests stay compatible.
            // Default keeps registration working until the role is chosen on the form.
            $table->string('role')->default('candidate');
            $table->string('phone')->nullable();
            $table->string('company_name')->nullable();
            $table->string('preferred_category')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'phone',
                'company_name',
                'preferred_category',
            ]);
        });
    }
};
