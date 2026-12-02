<?php

declare(strict_types=1);

/**
 * Purpose: Creates the `event_types` table for dynamic, cell-scoped event categories.
 * Domain Context: Replaces the static `EventType` PHP Enum so `Brain` and `Hands & Feet`
 *                 can create new event types and soft-disable (`is_active = false`) unused ones
 *                 without breaking historical events.
 * Key Dependencies: `cells` table.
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
        Schema::create('event_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cell_id')->constrained('cells')->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['cell_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_types');
    }
};
