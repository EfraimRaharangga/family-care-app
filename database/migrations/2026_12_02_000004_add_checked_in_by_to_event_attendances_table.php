<?php

declare(strict_types=1);

/**
 * Purpose: Adds `checked_in_by` foreign key column to `event_attendances`.
 * Domain Context: Tracks which `Brain` or `Hands & Feet` servant checked in each member.
 * Key Dependencies: `event_attendances` table, `users` table.
 */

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
        Schema::table('event_attendances', function (Blueprint $table): void {
            $table->foreignId('checked_in_by')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_attendances', function (Blueprint $table): void {
            $table->dropForeign(['checked_in_by']);
            $table->dropColumn('checked_in_by');
        });
    }
};
