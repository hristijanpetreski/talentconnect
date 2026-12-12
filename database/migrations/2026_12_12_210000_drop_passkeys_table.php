<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the passkeys table. Sign-in is email and password only.
     */
    public function up(): void
    {
        Schema::dropIfExists('passkeys');
    }

    /**
     * Passkeys are not restored.
     */
    public function down(): void
    {
        //
    }
};
