<?php

declare(strict_types=1);

/**
 * Purpose: Seeds the complete Phase 0 & Phase 1+ dataset for `FC` (Family Care — History Maker).
 * Domain Context: Initializes the `FC` cell tenant, Spatie RBAC roles & permissions
 *                 (`Participant`, `Part`, `Vital`, and all 5 `VitalOrgan` sub-roles),
 *                 dynamic `event_types` (`Meet FC 5`, `Cerita Nabi-Nabi`, `Tend Maker`, `Regular`),
 *                 15 members across all 3 tiers (including `< 14` day newcomers for Shepherd Radar),
 *                 3-month event history with compressed `< 300KB` posters & highlight photos,
 *                 multi-session attendance records, active 4-digit PIN (`2408`), and feedbacks.
 * Key Dependencies: `Spatie\Permission\PermissionRegistrar`, `CompressEventImageAction`, `GenerateEventPinAction`.
 */

namespace Database\Seeders;

use App\Actions\GenerateEventPinAction;
use App\Actions\Media\CompressEventImageAction;
use App\Enums\EventStatus;
use App\Enums\FeedbackCategory;
use App\Enums\FundType;
use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\Cell;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventPhoto;
use App\Models\EventRoster;
use App\Models\EventType;
use App\Models\Feedback;
use App\Models\FinanceFund;
use App\Models\PrayerCareFollowUp;
use App\Models\Scopes\CellScope;
use App\Models\User;
use App\Services\LedgerBalanceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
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
        $participantRole = Role::findOrCreate(UserTier::Participant->spatieRoleName(), 'web');
        $participantRole->syncPermissions(['feedback.submit']);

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
                'description' => 'Family Care — History Maker. Komunitas sel yang bertumbuh bersama dalam Journey of Belonging.',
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
        // 3. DYNAMIC EVENT TYPES (4 DEFAULT TYPES)
        // =========================================================================
        $defaultTypeNames = ['Meet FC 5', 'Cerita Nabi-Nabi', 'Tend Maker', 'Regular'];
        /** @var array<string, EventType> $eventTypes */
        $eventTypes = [];
        foreach ($defaultTypeNames as $typeName) {
            $eventTypes[$typeName] = EventType::query()->updateOrCreate(
                [
                    'cell_id' => $fcRndCell->id,
                    'name' => $typeName,
                ],
                [
                    'is_active' => true,
                ]
            );
        }

        // =========================================================================
        // 4. 3-TIER MEMBERS (5 VITAL, 5 PART, 5 PARTICIPANT)
        // =========================================================================
        $defaultPassword = Hash::make('password');

        $vitalRosterSpecs = [
            [
                'name' => 'Efraim Pratama',
                'email' => 'brain@fcrnd.local',
                'phone' => '+6281234560001',
                'birth_date' => '1999-04-12',
                'joined_at' => now()->subDays(180)->toDateString(),
                'organ' => VitalOrgan::Brain,
            ],
            [
                'name' => 'Nadine Kusuma',
                'email' => 'lungs@fcrnd.local',
                'phone' => '+6281234560002',
                'birth_date' => '2000-08-24',
                'joined_at' => now()->subDays(170)->toDateString(),
                'organ' => VitalOrgan::Lungs,
            ],
            [
                'name' => 'Joshua Wijaya',
                'email' => 'hospitality@fcrnd.local',
                'phone' => '+6281234560003',
                'birth_date' => '2001-01-19',
                'joined_at' => now()->subDays(160)->toDateString(),
                'organ' => VitalOrgan::HandsAndFeet,
            ],
            [
                'name' => 'Clara Halim',
                'email' => 'treasurer@fcrnd.local',
                'phone' => '+6281234560004',
                'birth_date' => '2000-11-05',
                'joined_at' => now()->subDays(165)->toDateString(),
                'organ' => VitalOrgan::VascularSystem,
            ],
            [
                'name' => 'Kevin Santoso',
                'email' => 'it@fcrnd.local',
                'phone' => '+6281234560005',
                'birth_date' => '2001-06-30',
                'joined_at' => now()->subDays(155)->toDateString(),
                'organ' => VitalOrgan::NervousSystem,
            ],
        ];

        /** @var array<string, User> $vitalUsers */
        $vitalUsers = [];

        foreach ($vitalRosterSpecs as $spec) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'cell_id' => $fcRndCell->id,
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'birth_date' => $spec['birth_date'],
                    'joined_at' => $spec['joined_at'],
                    'tier' => UserTier::Vital,
                    'vital_organ' => $spec['organ'],
                    'is_whitelisted' => true,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => $defaultPassword,
                ]
            );
            $user->syncTierAndOrganRoles();
            $vitalUsers[$spec['organ']->value] = $user;
        }

        $partRosterSpecs = [
            ['name' => 'Daniel Setiawan', 'email' => 'daniel.part@fcrnd.local', 'birth_date' => '2002-02-14', 'joined_days' => 120],
            ['name' => 'Grace Tanoto', 'email' => 'grace.part@fcrnd.local', 'birth_date' => '2002-07-09', 'joined_days' => 110],
            ['name' => 'Samuel Gunawan', 'email' => 'samuel.part@fcrnd.local', 'birth_date' => '2001-12-03', 'joined_days' => 100],
            ['name' => 'Kezia Putri', 'email' => 'kezia.part@fcrnd.local', 'birth_date' => '2003-03-21', 'joined_days' => 95],
            ['name' => 'Michael Hendrawan', 'email' => 'michael.part@fcrnd.local', 'birth_date' => '2002-09-17', 'joined_days' => 90],
        ];

        /** @var list<User> $partUsers */
        $partUsers = [];
        foreach ($partRosterSpecs as $index => $spec) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'cell_id' => $fcRndCell->id,
                    'name' => $spec['name'],
                    'phone' => sprintf('+628123456010%d', $index + 1),
                    'birth_date' => $spec['birth_date'],
                    'joined_at' => now()->subDays($spec['joined_days'])->toDateString(),
                    'tier' => UserTier::Part,
                    'vital_organ' => null,
                    'is_whitelisted' => true,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => $defaultPassword,
                ]
            );
            $user->syncTierAndOrganRoles();
            $partUsers[] = $user;
        }

        // Participant tier (Tier 1 newcomers/guests without login credentials)
        $participantSpecs = [
            ['name' => 'Raka Wijaksono', 'phone' => '+6281377880001', 'joined_days' => 60],
            ['name' => 'Tasya Salsabila', 'phone' => '+6281377880002', 'joined_days' => 50],
            ['name' => 'Andrew Halim', 'phone' => '+6281377880003', 'joined_days' => 45],
            // Within 14-day grace period (must be excluded from Participant Bottom 5 Shepherd Radar)
            ['name' => 'Bella Anastasia', 'phone' => '+6281377880004', 'joined_days' => 5],
            ['name' => 'Yosua Pranata', 'phone' => '+6281377880005', 'joined_days' => 3],
        ];

        /** @var list<User> $participantUsers */
        $participantUsers = [];
        foreach ($participantSpecs as $spec) {
            $existing = User::query()
                ->where('cell_id', $fcRndCell->id)
                ->where('name', $spec['name'])
                ->first();

            if ($existing === null) {
                $existing = User::query()->create([
                    'cell_id' => $fcRndCell->id,
                    'name' => $spec['name'],
                    'email' => null,
                    'password' => null,
                    'phone' => $spec['phone'],
                    'joined_at' => now()->subDays($spec['joined_days'])->toDateString(),
                    'tier' => UserTier::Participant,
                    'vital_organ' => null,
                    'is_whitelisted' => false,
                    'is_active' => true,
                ]);
            }
            $existing->syncTierAndOrganRoles();
            $participantUsers[] = $existing;
        }

        // =========================================================================
        // 5. INITIAL VIRTUAL FUNDS & LEDGER TRANSACTIONS (PHASE 2 INFRASTRUCTURE)
        // =========================================================================
        $ledgerService = app(LedgerBalanceService::class);

        /** @var array<string, FinanceFund> $funds */
        $funds = [];
        foreach (FundType::cases() as $fundType) {
            $funds[$fundType->value] = FinanceFund::query()->updateOrCreate(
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

        if ($fcRndCell->transactions()->count() === 0) {
            $treasurer = $vitalUsers[VitalOrgan::VascularSystem->value];

            $ledgerService->recordTransaction([
                'cell_id' => $fcRndCell->id,
                'finance_fund_id' => $funds[FundType::Routine->value]->id,
                'recorded_by' => $treasurer->id,
                'direction' => 'in',
                'amount' => 1850000.00,
                'category' => 'Weekly Offering',
                'description' => 'Saldo Awal & Kolekte Bulanan Kas Rutin FC',
                'transaction_date' => now()->subDays(10)->toDateString(),
                'reference_note' => 'BATCH-RND-001',
            ]);

            $ledgerService->recordTransaction([
                'cell_id' => $fcRndCell->id,
                'finance_fund_id' => $funds[FundType::Routine->value]->id,
                'recorded_by' => $treasurer->id,
                'direction' => 'out',
                'amount' => 325000.00,
                'category' => 'Fellowship Consumption',
                'description' => 'Konsumsi Fellowship & Air Mineral FC',
                'transaction_date' => now()->subDays(7)->toDateString(),
                'reference_note' => 'EXP-RND-002',
            ]);
        }

        // =========================================================================
        // 6. EVENTS ACROSS 90 DAYS, POSTERS/PHOTOS (<300KB), ATTENDANCE & FEEDBACKS
        // =========================================================================
        $pinAction = app(GenerateEventPinAction::class);
        $compressor = app(CompressEventImageAction::class);

        $brainUser = $vitalUsers[VitalOrgan::Brain->value];
        $lungsUser = $vitalUsers[VitalOrgan::Lungs->value];
        $hospitalityUser = $vitalUsers[VitalOrgan::HandsAndFeet->value];
        $itUser = $vitalUsers[VitalOrgan::NervousSystem->value];

        $poster1 = $compressor->createEditorialPlaceholder(
            $fcRndCell->id,
            'FC Gathering #15: Architecture of Belonging',
            'Jumat, 19:00 WIB - Basecamp History Maker',
            'poster-15'
        );
        $poster2 = $compressor->createEditorialPlaceholder(
            $fcRndCell->id,
            'Meet FC 5: Vision Night & Table Fellowship',
            'Malam Keakraban Lintas Komsel History Maker',
            'poster-14'
        );

        $event10 = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Regular Fellowship: Berakar dalam Firman',
            ],
            [
                'event_type_id' => $eventTypes['Regular']->id,
                'status' => EventStatus::Completed,
                'scheduled_at' => now()->subDays(72)->setTime(19, 0),
                'duration_minutes' => 90,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Pertemuan rutin awal kuartal membahas kebiasaan saat teduh dan saling mendoakan.',
                'gdrive_archive_url' => 'https://drive.google.com/drive/folders/fc-gathering-10-demo',
                'feedback_pin' => '1120',
                'pin_expires_at' => now()->subDays(71),
                'created_by' => $brainUser->id,
            ]
        );

        $event11 = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Regular Fellowship: Mengasihi Tanpa Syarat',
            ],
            [
                'event_type_id' => $eventTypes['Regular']->id,
                'status' => EventStatus::Completed,
                'scheduled_at' => now()->subDays(45)->setTime(19, 0),
                'duration_minutes' => 90,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Sharing kelompok kecil dan doa berantai untuk keluarga setiap anggota.',
                'gdrive_archive_url' => 'https://drive.google.com/drive/folders/fc-gathering-11-demo',
                'feedback_pin' => '1533',
                'pin_expires_at' => now()->subDays(44),
                'created_by' => $hospitalityUser->id,
            ]
        );

        $event12 = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Cerita Nabi-Nabi: Kesetiaan Elia di Gunung Karmel',
            ],
            [
                'event_type_id' => $eventTypes['Cerita Nabi-Nabi']->id,
                'status' => EventStatus::Completed,
                'scheduled_at' => now()->subDays(28)->setTime(19, 0),
                'duration_minutes' => 90,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Diskusi naratif Perjanjian Lama dan refleksi keberanian iman di tengah tekanan.',
                'gdrive_archive_url' => 'https://drive.google.com/drive/folders/fc-cerita-nabi-12-demo',
                'feedback_pin' => '1842',
                'pin_expires_at' => now()->subDays(27),
                'created_by' => $brainUser->id,
            ]
        );

        $event13 = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Tend Maker Night: Faith & Career Excellence',
            ],
            [
                'event_type_id' => $eventTypes['Tend Maker']->id,
                'status' => EventStatus::Completed,
                'scheduled_at' => now()->subDays(14)->setTime(19, 0),
                'duration_minutes' => 90,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Sharing praktis panggilan di dunia kampus dan profesional bersama mentor marketplace.',
                'gdrive_archive_url' => 'https://drive.google.com/drive/folders/fc-tend-maker-13-demo',
                'feedback_pin' => '3910',
                'pin_expires_at' => now()->subDays(13),
                'created_by' => $brainUser->id,
            ]
        );

        $event14 = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Meet FC 5: Vision Night & Table Fellowship',
            ],
            [
                'event_type_id' => $eventTypes['Meet FC 5']->id,
                'status' => EventStatus::Completed,
                'scheduled_at' => now()->subDays(7)->setTime(19, 0),
                'duration_minutes' => 120,
                'location' => 'Main Hall History Maker',
                'description' => 'Malam keakraban lintas komsel, makan bersama, dan penyelarasan visi generasi.',
                'poster_path' => $poster2,
                'gdrive_archive_url' => 'https://drive.google.com/drive/folders/fc-meet-fc-5-demo',
                'feedback_pin' => '7504',
                'pin_expires_at' => now()->subDays(6),
                'created_by' => $brainUser->id,
            ]
        );

        // Seed up to 3 highlight photos on completed event #14
        if ($event14->photos()->count() === 0) {
            for ($p = 1; $p <= 3; $p++) {
                $highlightPath = $compressor->createEditorialPlaceholder(
                    $fcRndCell->id,
                    "Highlight Meet FC 5 #{$p}",
                    'Dokumentasi Fellowship & Table Talk',
                    "highlight-14-{$p}",
                    true
                );

                EventPhoto::query()->create([
                    'cell_id' => $fcRndCell->id,
                    'event_id' => $event14->id,
                    'photo_path' => $highlightPath,
                    'caption' => "Momen kebersamaan sesi #{$p}",
                    'sort_order' => $p,
                ]);
            }
        }

        // Active Published Event with live 24-hour 4-Digit PIN (`2408`)
        $activeEvent = Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'FC Gathering #15: Architecture of Belonging',
            ],
            [
                'event_type_id' => $eventTypes['Regular']->id,
                'status' => EventStatus::Published,
                'scheduled_at' => now()->setTime(19, 0),
                'duration_minutes' => 90,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Pertemuan malam ini membahas peran setiap organ dalam membangun komunitas yang hangat dan menyambut jiwa baru.',
                'poster_path' => $poster1,
                'feedback_pin' => '2408',
                'pin_expires_at' => now()->addHours(24),
                'created_by' => $itUser->id,
            ]
        );

        // Draft Upcoming Event (visible only to Vital, hidden from Part)
        Event::query()->updateOrCreate(
            [
                'cell_id' => $fcRndCell->id,
                'title' => 'Retreat Persiapan Pelayan Kuartal Baru',
            ],
            [
                'event_type_id' => $eventTypes['Tend Maker']->id,
                'status' => EventStatus::Draft,
                'scheduled_at' => now()->addDays(14)->setTime(18, 30),
                'duration_minutes' => 120,
                'location' => 'Basecamp History Maker — Ruang R&D Lt. 2',
                'description' => 'Draf konsep acara pembekalan pengurus Vital dan calon anggota baru.',
                'feedback_pin' => $pinAction->execute(4),
                'pin_expires_at' => null,
                'created_by' => $brainUser->id,
            ]
        );

        // Seed 90-Minute Run Sheet segments on the active event
        if ($activeEvent->rosters()->count() === 0) {
            $runSheetSegments = [
                [
                    'user_id' => $hospitalityUser->id,
                    'role_name' => 'Hands & Feet — Welcome & Icebreaker',
                    'segment_title' => 'Warm Check-In & Table Connection Game',
                    'duration_minutes' => 15,
                    'sort_order' => 1,
                ],
                [
                    'user_id' => $lungsUser->id,
                    'role_name' => 'Lungs — Worship & Flow Lead',
                    'segment_title' => 'Acoustic Worship & Centering Prayer',
                    'duration_minutes' => 20,
                    'sort_order' => 2,
                ],
                [
                    'user_id' => $brainUser->id,
                    'role_name' => 'Brain — Word & Interactive Sharing',
                    'segment_title' => 'Interactive Discussion: Every Organ Matters',
                    'duration_minutes' => 40,
                    'sort_order' => 3,
                ],
                [
                    'user_id' => $itUser->id,
                    'role_name' => 'Nervous System & Vascular — Care & Feedback PIN',
                    'segment_title' => 'Birthday Blessing, Diaconia Update & Live Anonymous PIN (2408)',
                    'duration_minutes' => 15,
                    'sort_order' => 4,
                ],
            ];

            foreach ($runSheetSegments as $segment) {
                EventRoster::query()->create(array_merge($segment, [
                    'cell_id' => $fcRndCell->id,
                    'event_id' => $activeEvent->id,
                ]));
            }
        }

        // Seed 100% Anonymous Feedbacks across events (zero user_id or IP stored)
        if (Feedback::query()->forCell($fcRndCell->id)->count() === 0) {
            $sampleFeedbacks = [
                [
                    'event_id' => $event12->id,
                    'rating' => 4,
                    'category' => FeedbackCategory::Materi,
                    'message' => 'Pembahasan latar belakang sejarah Elia sangat membuka wawasan, diskusi kelompok berjalan hidup.',
                    'needs_prayer_care' => false,
                    'contact_name' => null,
                    'contact_info' => null,
                    'is_reviewed' => true,
                ],
                [
                    'event_id' => $event12->id,
                    'rating' => 5,
                    'category' => FeedbackCategory::Hospitality,
                    'message' => 'Suasana ruang R&D sangat nyaman dan sambutan tim Hands & Feet hangat sekali.',
                    'needs_prayer_care' => false,
                    'contact_name' => null,
                    'contact_info' => null,
                    'is_reviewed' => true,
                ],
                [
                    'event_id' => $event13->id,
                    'rating' => 5,
                    'category' => FeedbackCategory::Materi,
                    'message' => 'Topik Tend Maker sangat relevan dengan pergumulan skripsi dan magang kami saat ini.',
                    'needs_prayer_care' => true,
                    'contact_name' => 'Raka (Anggota Baru)',
                    'contact_info' => 'WA: 0812-9988-7766',
                    'is_reviewed' => true,
                ],
                [
                    'event_id' => $event14->id,
                    'rating' => 4,
                    'category' => FeedbackCategory::AcaraGames,
                    'message' => 'Games pembuka seru dan mencairkan suasana, namun transisi ke sesi sharing bisa sedikit dipercepat.',
                    'needs_prayer_care' => false,
                    'contact_name' => null,
                    'contact_info' => null,
                    'is_reviewed' => true,
                ],
                [
                    'event_id' => $activeEvent->id,
                    'rating' => 5,
                    'category' => FeedbackCategory::Materi,
                    'message' => 'Alur 90 menit sangat tepat waktu dan pembagian 5 organ tubuh Kristus membuat setiap anggota merasa punya peran.',
                    'needs_prayer_care' => false,
                    'contact_name' => null,
                    'contact_info' => null,
                    'is_reviewed' => false,
                ],
                [
                    'event_id' => $activeEvent->id,
                    'rating' => 5,
                    'category' => FeedbackCategory::Hospitality,
                    'message' => 'Terima kasih untuk sambutan hangat malam ini. Saya ingin didoakan untuk pemulihan kesehatan orang tua minggu ini.',
                    'needs_prayer_care' => true,
                    'contact_name' => 'Tasya',
                    'contact_info' => 'IG: @tasyaputri / WA: 0813-4455-6677',
                    'is_reviewed' => false,
                ],
                [
                    'event_id' => $activeEvent->id,
                    'rating' => 4,
                    'category' => FeedbackCategory::Lainnya,
                    'message' => 'Usul agar lirik lagu worship juga dibagikan lewat grup WA sebelum acara dimulai.',
                    'needs_prayer_care' => false,
                    'contact_name' => null,
                    'contact_info' => null,
                    'is_reviewed' => false,
                ],
            ];

            foreach ($sampleFeedbacks as $feedbackData) {
                Feedback::query()->create(array_merge($feedbackData, [
                    'cell_id' => $fcRndCell->id,
                ]));
            }
        }

        // Seed 3-Month Attendance Records across all 3 tiers (`Vital`, `Part`, `Participant`)
        $pastEvents = [$event10, $event11, $event12, $event13, $event14, $activeEvent];
        $allSeededMembers = array_merge(array_values($vitalUsers), $partUsers, $participantUsers);

        foreach ($pastEvents as $evIdx => $ev) {
            foreach ($allSeededMembers as $member) {
                $joinedAt = $member->effectiveJoinedAt();
                if ($joinedAt->copy()->startOfDay()->gt($ev->scheduled_at->copy()->endOfDay())) {
                    continue;
                }

                $status = 'present';
                // Create realistic variation for Shepherd Radar Top 5 & Bottom 5
                if ($member->tier === UserTier::Part) {
                    if ($member->name === 'Kezia Putri' && $evIdx >= 2) {
                        $status = 'absent';
                    } elseif ($member->name === 'Michael Hendrawan' && $evIdx % 2 === 1) {
                        $status = 'absent';
                    } elseif ($member->name === 'Samuel Gunawan' && $evIdx === 4) {
                        $status = 'excused';
                    }
                } elseif ($member->tier === UserTier::Participant) {
                    if ($member->name === 'Andrew Halim' && $evIdx >= 3) {
                        $status = 'absent';
                    } elseif ($member->name === 'Tasya Salsabila' && $evIdx === 3) {
                        $status = 'absent';
                    }
                }

                EventAttendance::query()->updateOrCreate(
                    [
                        'event_id' => $ev->id,
                        'user_id' => $member->id,
                    ],
                    [
                        'cell_id' => $fcRndCell->id,
                        'status' => $status,
                        'checked_in_by' => $hospitalityUser->id,
                        'checked_in_at' => $status === 'present' ? $ev->scheduled_at : null,
                    ]
                );
            }
        }

        if ($fcRndCell->prayerCareFollowUps()->count() === 0 && isset($partUsers[3])) {
            PrayerCareFollowUp::query()->create([
                'cell_id' => $fcRndCell->id,
                'member_id' => $partUsers[3]->id,
                'assigned_to' => $hospitalityUser->id,
                'triggered_by_event_id' => $activeEvent->id,
                'reason' => 'Absen pada Gathering #15 — Hubungi via WhatsApp untuk doa & sapaan hangat',
                'status' => 'in_progress',
                'notes' => 'Tim Hands & Feet sudah menyapa melalui WhatsApp.',
            ]);
        }
    }
}
