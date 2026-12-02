<?php

declare(strict_types=1);

/**
 * Purpose: Expands `users` for 3-tier Journey of Belonging registration (`Participant`, `Part`, `Vital`).
 * Domain Context: Makes `email` and `google_id` nullable so `Participant` guests can be tracked
 *                 in attendance without login credentials (`is_whitelisted = false`), and adds
 *                 `joined_at` (`date`, nullable) for the 14-day Shepherd Radar grace period.
 * Key Dependencies: `users` table.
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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('google_id')->nullable()->change();
            $table->date('joined_at')->nullable()->after('birth_date')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('joined_at');
        });
    }
};
