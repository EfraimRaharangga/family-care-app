<?php

declare(strict_types=1);

/**
 * Purpose: Production-Safe Foundation Bootstrap Seeder for `FC` (Family Care — History Maker).
 * Domain Context: Safe to execute on live production cPanel servers (`php artisan db:seed --force`).
 *                 Seeds ONLY:
 *                 1. Spatie RBAC Roles (`part`, `vital`, and the 5 `vital:*` organ roles) + permissions.
 *                 2. The primary `FC` cell tenant (`slug: fc-rnd`).
 *                 3. The 3 virtual funds (`Kas Rutin`, `Dana Diakonia & Kado`, `Dana Acara Khusus`) at Rp 0.00.
 *                 4. The initial whitelisted Brain (Leader/Admin) user configured via `.env` (`INITIAL_ADMIN_*`).
 *                 Contains ZERO fake `@fcrnd.local` members, ZERO dummy events, and ZERO fake feedbacks.
 * Key Dependencies: `Spatie\Permission\PermissionRegistrar`, `Cell`, `User`, `FinanceFund`.
 */

namespace Database\Seeders;

use App\Enums\FundType;
use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\Cell;
use App\Models\FinanceFund;
use App\Models\Scopes\CellScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's foundational production database records.
     */
    public function run(): void
    {
        // =========================================================================
        // 1. SPATIE ROLES & PERMISSIONS (JOURNEY OF BELONGING & 5 VITAL ORGANS)
        // =========================================================================
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissionNames = collect(VitalOrgan::cases())
            ->flatMap(fn (VitalOrgan $organ): array => $organ->permissions())
            ->push('events.view', 'feedback.submit')
            ->unique()
            ->values();

        foreach ($allPermissionNames as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        // Base Tier Roles
        $partRole = Role::findOrCreate(UserTier::Part->spatieRoleName(), 'web');
        $partRole->syncPermissions(['events.view', 'feedback.submit']);

        $vitalRole = Role::findOrCreate(UserTier::Vital->spatieRoleName(), 'web');
        $vitalRole->syncPermissions([
            'events.view',
            'feedback.submit',
            'feedback.manage_pins',
            'feedback.view_analytics',
        ]);

        // 5 Vital Organ Sub-Roles
        foreach (VitalOrgan::cases() as $organ) {
            $organRole = Role::findOrCreate($organ->spatieRoleName(), 'web');
            $organRole->syncPermissions($organ->permissions());
        }

        // =========================================================================
        // 2. PRIMARY CELL TENANT: FC (FAMILY CARE — HISTORY MAKER)
        // =========================================================================
        $fcRndCell = Cell::query()->updateOrCreate(
            ['slug' => 'fc-rnd'],
            [
                'name' => 'FC',
                'description' => 'Family Care — History Maker (R&D Cell Community). A warm, high-trust community growing through the Journey of Belonging.',
                'is_active' => true,
                'settings' => [
                    'organization' => 'History Maker',
                    'meeting_day' => 'Friday',
                    'meeting_time' => '19:00',
                    'target_duration_minutes' => 90,
                    'currency' => 'IDR',
                ],
            ]
        );

        CellScope::setCurrentCellId($fcRndCell->id);

        // =========================================================================
        // 3. INITIAL VIRTUAL FUNDS (INITIALIZED AT RP 0.00 BALANCE)
        // =========================================================================
        foreach (FundType::cases() as $fundType) {
            FinanceFund::query()->firstOrCreate(
                [
                    'cell_id' => $fcRndCell->id,
                    'slug' => $fundType->defaultSlug(),
                ],
                [
                    'name' => $fundType->label(),
                    'type' => $fundType,
                    'description' => $fundType->description(),
                    'cached_balance' => 0.00,
                    'is_active' => true,
                ]
            );
        }

        // =========================================================================
        // 4. INITIAL WHITELISTED BRAIN (LEADER / ADMIN) ACCOUNT FROM `.env`
        // =========================================================================
        $adminEmail = strtolower(trim((string) env('INITIAL_ADMIN_EMAIL', 'admin@familycare-hm.org')));
        $adminName = trim((string) env('INITIAL_ADMIN_NAME', 'FC Leader'));
        $adminPassword = (string) env('INITIAL_ADMIN_PASSWORD', 'ChangeMeInProduction!2026');

        if ($adminEmail !== '') {
            /** @var User $adminUser */
            $adminUser = User::query()->updateOrCreate(
                ['email' => $adminEmail],
                [
                    'cell_id' => $fcRndCell->id,
                    'name' => $adminName,
                    'tier' => UserTier::Vital,
                    'vital_organ' => VitalOrgan::Brain,
                    'is_whitelisted' => true,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => Hash::make($adminPassword),
                ]
            );

            $adminUser->syncTierAndOrganRoles();
        }
    }
}
