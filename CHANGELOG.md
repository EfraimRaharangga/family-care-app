# Changelog

## [2026-12-03 00:33] - [Phase 1+: Unified Event Hub, 3-Tier Member Directory & Shepherd Radar]
- **Modified/Created/Deleted Files:**
  - `AGENTS.md`, `docs/ARCHITECTURE.md` (created/updated)
  - `database/migrations/2026_12_02_000001_create_event_types_table.php`, `database/migrations/2026_12_02_000002_update_users_table_for_three_tier_members.php`, `database/migrations/2026_12_02_000003_update_events_and_create_event_photos_tables.php`, `database/migrations/2026_12_02_000004_add_checked_in_by_to_event_attendances_table.php` (created); `database/migrations/2026_11_14_140001_create_events_table.php` (modified)
  - `app/Enums/EventType.php` (deleted); `app/Enums/UserTier.php`, `app/Enums/EventStatus.php`, `app/Enums/VitalOrgan.php` (modified)
  - `app/Models/EventType.php`, `app/Models/EventPhoto.php` (created); `app/Models/Event.php`, `app/Models/User.php`, `app/Models/EventAttendance.php`, `app/Models/Cell.php` (modified)
  - `app/Http/Middleware/EnsureVitalTier.php`, `app/Actions/Media/CompressEventImageAction.php`, `app/Services/ShepherdRadarService.php` (created/upgraded)
  - `app/Http/Controllers/Members/MemberManagementController.php`, `app/Http/Controllers/Events/EventController.php`, `app/Http/Controllers/Events/EventTypeController.php`, `app/Http/Controllers/Attendance/AttendanceAnalyticsController.php`, `app/Http/Requests/Members/*`, `app/Http/Requests/Events/*` (created)
  - `app/Http/Controllers/Accounts/*`, `app/Http/Requests/Accounts/*`, `app/Http/Requests/Events/QuickCreateEventSessionRequest.php` (deleted)
  - `app/Http/Controllers/Dashboard/FeedbackDashboardController.php`, `app/Http/Controllers/Feedback/GuestFeedbackController.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `routes/web.php`, `resources/views/app.blade.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php` (modified)
  - `resources/js/types/index.ts`, `resources/js/components/shared/TierBadge.tsx`, `resources/js/components/layout/nav-items.ts`, `resources/js/components/layout/SideBar.tsx`, `resources/js/components/layout/TopBar.tsx`, `resources/js/pages/dashboard.tsx`, `resources/js/pages/settings/profile.tsx` (modified)
  - `resources/js/pages/Members/Index.tsx`, `resources/js/pages/Events/Index.tsx`, `resources/js/pages/Events/Show.tsx`, `resources/js/pages/Events/Partials/*`, `resources/js/pages/Attendance/Index.tsx` (created/upgraded); `resources/js/pages/Accounts/*`, `resources/js/components/events/QuickEventFormFields.tsx` (deleted)
  - `tests/Feature/PhaseTwoEventHubAndRadarTest.php` (created); `tests/Unit/DomainEnumsTest.php`, `tests/Feature/PhaseZeroArchitectureTest.php`, `tests/Feature/PhaseOneFeedbackTest.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/Auth/AuthenticationTest.php` (modified)
- **Summary & Rationale:** Postponed Finance (Phase 2) and expanded Phase 1 into a Unified Event Hub (`/events` & `/events/{id}` with 4 RBAC-gated tabs, dynamic `event_types`, PHP GD `<300KB` poster/highlight compression capped at 4 photos, Google Drive archive links, Hybrid WhatsApp Smart Share, and inline Attendance + walk-in `Participant` quick-add), a 3-tier Member Directory (`/members`), and a rolling 90-day Attendance Analytics & Shepherd Radar dashboard (`/attendance`) enforcing `Vital` exclusion and the 14-day newcomer grace period.

## [2026-12-02 14:00] - [Revert Phase 2 Functional Changes, Retain Zero-Emoji & Calm Editorial Cleanup]
- **Modified/Created/Deleted Files:**
  - `app/Actions/Finance/*`, `app/Actions/Members/*`, `app/Http/Controllers/Finance/*`, `app/Http/Controllers/Members/*`, `app/Http/Middleware/EnsureVitalTier.php`, `app/Http/Requests/Finance/*`, `app/Http/Requests/Members/*`, `database/migrations/2026_12_01_000001_add_receipt_and_reason_columns_to_transactions_table.php`, `resources/js/pages/Finance/*`, `resources/js/pages/Members/*`, `tests/Feature/PhaseTwoFinanceAndMembersTest.php` (deleted)
  - `app/Http/Controllers/Accounts/*`, `app/Http/Requests/Accounts/*`, `resources/js/pages/Accounts/Index.tsx`, `routes/web.php`, `app/Models/Transaction.php`, `app/Policies/TransactionPolicy.php`, `app/Services/LedgerBalanceService.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `database/seeders/DatabaseSeeder.php`, `resources/js/components/layout/nav-items.ts`, `resources/js/components/layout/TopBar.tsx`, `resources/js/pages/Profile/Index.tsx`, `tests/Feature/*` (restored to `HEAD`)
  - `app/Enums/VitalOrgan.php`, `app/Http/Controllers/Accounts/AccountManagementController.php`, `resources/js/pages/Accounts/Index.tsx`, `resources/js/components/shared/OrganIcon.tsx`, `resources/js/components/layout/SideBar.tsx`, `resources/js/pages/auth/login.tsx`, `resources/js/types/index.ts`, `tests/Unit/DomainEnumsTest.php` (retained Zero-Emoji & Calm Editorial Neutral cleanup)
- **Summary & Rationale:** Reverted Phase 2 functional modules (`/finance`, `/members`, `EnsureVitalTier`, receipt compression, and role-based home redirects) back to the `HEAD` baseline while preserving the Zero-Emoji & Calm Editorial Neutral cleanup across enums, Lucide organ icons, sidebar, login page, and account management.

## [2026-12-02 01:31] - [Bugfix: Preserve Financial Audit Trail When Deleting Members]
- **Modified/Created/Deleted Files:**
  - `app/Http/Controllers/Members/MemberManagementController.php` (modified)
  - `resources/js/pages/Members/Index.tsx` (modified)
  - `tests/Feature/PhaseTwoFinanceAndMembersTest.php` (modified)
- **Summary & Rationale:** Fixed `SQLSTATE[23000]` foreign key constraint failure (`transactions_recorded_by_foreign`) when deleting a member who has recorded financial transactions; instead of hard-deleting, `MemberManagementController@destroy` now revokes their login access (`is_active = false`, `is_whitelisted = false`) to preserve the immutable financial audit trail.

## [2026-12-01 22:55] - [Phase 2: Transparent Finance, Private Receipts, Audit Trail, Member Whitelist & Zero-Emoji UI]
- **Modified/Created/Deleted Files:**
  - `database/migrations/2026_12_01_000001_add_receipt_and_reason_columns_to_transactions_table.php` (created)
  - `app/Actions/Finance/CompressReceiptImageAction.php`, `app/Actions/Members/ProvisionMemberAction.php`, `app/Actions/Members/UpdateMemberAction.php` (created)
  - `app/Http/Middleware/EnsureVitalTier.php`, `app/Http/Controllers/Finance/FinanceController.php`, `app/Http/Controllers/Members/MemberManagementController.php` (created)
  - `app/Http/Requests/Finance/*`, `app/Http/Requests/Members/*` (created)
  - `app/Enums/VitalOrgan.php`, `app/Models/Transaction.php`, `app/Policies/TransactionPolicy.php`, `app/Services/LedgerBalanceService.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `database/seeders/DatabaseSeeder.php`, `routes/web.php` (modified)
  - `resources/js/pages/Finance/Index.tsx`, `resources/js/pages/Finance/Partials/*`, `resources/js/pages/Members/Index.tsx` (created)
  - `resources/js/components/shared/OrganIcon.tsx`, `resources/js/components/layout/nav-items.ts`, `resources/js/components/layout/SideBar.tsx`, `resources/js/components/layout/TopBar.tsx`, `resources/js/pages/auth/login.tsx`, `resources/js/pages/Profile/Index.tsx`, `resources/js/types/index.ts` (modified)
  - `app/Http/Controllers/Accounts/*`, `app/Http/Requests/Accounts/*`, `resources/js/pages/Accounts/Index.tsx` (deleted; replaced by `/members`)
  - `tests/Feature/PhaseTwoFinanceAndMembersTest.php` (created); `tests/Unit/DomainEnumsTest.php`, `tests/Feature/PhaseOneFeedbackTest.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Auth/RegistrationTest.php` (modified)
- **Summary & Rationale:** Implemented Phase 2 Transparent Virtual Fund Finance (`/finance`) with server-side `<300KB` receipt compression in private storage (`Vital`-only visibility), mandatory `reason` on edit/void (`SoftDeletes`) with permanent Spatie Activitylog audit diffs (`Brain` & `Vascular System`), upgraded Member & Whitelist Management (`/members`), role-based navigation and redirects (`Part` → `/profile`, `Vital` → `/dashboard`), and removed all emojis across PHP Enums and React components.

## [2026-11-25 01:56] - [User Profile Page: History Maker Vision & Mission, Vital Job Descriptions & Change Password]
- **Modified/Created/Deleted Files:**
  - `app/Http/Controllers/Profile/UserProfileController.php` (created)
  - `resources/js/pages/Profile/Index.tsx` (created)
  - `routes/web.php`, `resources/js/types/index.ts` (modified)
  - `resources/js/components/layout/nav-items.ts`, `resources/js/components/layout/SideBar.tsx`, `resources/js/components/layout/TopBar.tsx` (modified)
  - `tests/Feature/PhaseOneFeedbackTest.php` (modified)
- **Summary & Rationale:** Added the `/profile` page displaying History Maker's vision ("Menjadi rumah yang menjangkau generasi") with an interactive hover/tap Tooltip on "menjangkau" explaining Pemuridan & Penerimaan, tailored Vital Organ job descriptions exclusively for Vital members, account metadata & quick links, and a Change Password form reusing `PUT /settings/password`.

## [2026-11-25 01:13] - [Auth & Branding Cleanup: Favicon, Remove Password Reset & Google OAuth]
- **Modified/Created/Deleted Files:**
  - `resources/views/app.blade.php` (modified)
  - `public/favicon.ico` (deleted)
  - `app/Http/Controllers/Auth/GoogleOAuthController.php` (deleted)
  - `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `app/Http/Controllers/Auth/NewPasswordController.php` (deleted)
  - `resources/js/pages/auth/forgot-password.tsx`, `resources/js/pages/auth/reset-password.tsx` (deleted)
  - `tests/Feature/Auth/PasswordResetTest.php` (deleted)
  - `routes/auth.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `resources/js/pages/auth/login.tsx`, `config/services.php`, `app/Models/User.php` (modified)
- **Summary & Rationale:** Replaced the default browser favicon with `/img/logoHM.png` and removed all forgot-password, reset-password, and Google OAuth routes, controllers, pages, tests, and config entries to keep authentication strictly whitelisted email & password login.

## [2026-11-22 16:04] - [Phase 1+: Prayer Care Terminology Refactor, Brain-Only Event Deletion & Account Management]
- **Modified/Created/Deleted Files:**
  - `database/migrations/2026_11_14_140002_create_feedbacks_table.php` (modified)
  - `database/migrations/2026_11_14_140007_create_prayer_care_follow_ups_table.php` (created; replaced `2026_11_14_140007_create_pastoral_follow_ups_table.php`)
  - `app/Models/PrayerCareFollowUp.php` (created; replaced `app/Models/PastoralFollowUp.php`)
  - `app/Models/Feedback.php`, `app/Models/Cell.php`, `app/Models/User.php`, `app/Models/EventAttendance.php` (modified)
  - `app/Enums/VitalOrgan.php`, `app/Services/ShepherdRadarService.php`, `database/seeders/DatabaseSeeder.php` (modified)
  - `app/Http/Requests/Feedback/StoreAnonymousFeedbackRequest.php`, `app/Http/Controllers/Feedback/GuestFeedbackController.php`, `app/Http/Controllers/Dashboard/FeedbackDashboardController.php` (modified)
  - `app/Http/Controllers/Accounts/AccountManagementController.php`, `app/Http/Requests/Accounts/StoreAccountRequest.php`, `app/Http/Requests/Accounts/UpdateAccountRequest.php` (created)
  - `routes/web.php` (modified)
  - `resources/js/types/index.ts`, `resources/js/components/layout/nav-items.ts`, `resources/js/components/layout/SideBar.tsx` (modified)
  - `resources/js/pages/dashboard.tsx`, `resources/js/pages/Feedback/GuestPortal.tsx`, `resources/js/pages/FeedbackData/Index.tsx`, `resources/js/pages/Events/Index.tsx` (modified)
  - `resources/js/pages/Accounts/Index.tsx` (created)
  - `tests/Feature/PhaseZeroArchitectureTest.php`, `tests/Feature/PhaseOneFeedbackTest.php` (modified)
- **Summary & Rationale:** Refactored all `pastoral` terminology across database schema, Spatie permissions, models, controllers, React components, and tests to `prayer_care` (`Prayer & Care`); added a `brain`-only delete event action with confirmation dialog on `/events`; and built the dedicated `/accounts` Account Management page restricted to `Brain` and `Nervous System` roles.
