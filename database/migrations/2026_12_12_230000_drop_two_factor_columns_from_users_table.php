<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop two-factor columns. Sign-in is email and password only.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_secret')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });
    }

    /**
     * Two-factor columns are not restored.
     */
    public function down(): void
    {
        //
    }
};
