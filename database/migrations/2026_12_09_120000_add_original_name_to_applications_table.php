<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The download name is the filename from apply time. Replacing the
     * candidate's current CV must not change it.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('original_name')->after('cv_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('original_name');
        });
    }
};
