<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Existing rows can be referenced by submitted applications. Never null their
        // scope during deployment; publish a new scoped version instead.
    }

    public function down(): void
    {
        // Do not recreate the previous unsafe term assignment on rollback.
    }
};
