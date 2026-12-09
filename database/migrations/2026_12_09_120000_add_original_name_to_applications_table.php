<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The download name is the filename from apply time. Replacing the
     * candidate's current CV must not change it. Existing rows are filled
     * from that candidate's CV, or `cv.pdf` when they have none, before the
     * column is required.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('cv_path');
        });

        DB::table('applications')->whereNull('original_name')->update([
            'original_name' => DB::raw("COALESCE(NULLIF((SELECT cvs.original_name FROM cvs WHERE cvs.user_id = applications.user_id), ''), 'cv.pdf')"),
        ]);

        Schema::table('applications', function (Blueprint $table) {
            $table->string('original_name')->nullable(false)->change();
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
