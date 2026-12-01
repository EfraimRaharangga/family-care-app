# Changelog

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
