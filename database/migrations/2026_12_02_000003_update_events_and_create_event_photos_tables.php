<?php

declare(strict_types=1);

/**
 * Purpose: Upgrades `events` for unified Event Hub (`event_type_id`, `description`, `poster_path`,
 *          `gdrive_archive_url`) and creates `event_photos` (max 4 highlight photos per event).
 * Domain Context: Replaces static `events.type` string with foreign key `event_type_id` and
 *                 normalizes legacy statuses (`upcoming`/`ongoing` -> `published`).
 * Key Dependencies: `cells`, `event_types`, `events`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->foreignId('event_type_id')
                ->nullable()
                ->after('title')
                ->constrained('event_types')
                ->nullOnDelete();
            $table->text('description')->nullable()->after('location');
            $table->string('poster_path')->nullable()->after('description');
            $table->string('gdrive_archive_url', 500)->nullable()->after('poster_path');
        });

        // Normalize any legacy statuses into the 3-state flow (`draft`, `published`, `completed`)
        DB::table('events')
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->update(['status' => 'published']);

        if (Schema::hasColumn('events', 'type')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropIndex(['type']);
                $table->dropColumn('type');
            });
        }

        Schema::create('event_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cell_id')->constrained('cells')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('photo_path');
            $table->string('caption')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_photos');

        Schema::table('events', function (Blueprint $table): void {
            $table->string('type', 48)->default('regular')->after('title')->index();
            $table->dropForeign(['event_type_id']);
            $table->dropColumn(['event_type_id', 'description', 'poster_path', 'gdrive_archive_url']);
        });
    }
};
