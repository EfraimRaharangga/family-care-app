# FC (Family Care — History Maker) Agent & Engineering Guidelines

## 1. Strategic Phase Roadmap
- **Phase 0 (Completed):** Core Laravel 12 + React 19 + Inertia v2 + Tailwind CSS v4 + MySQL (`fc_rnd`) scaffold, Soft Multi-Tenancy (`cell_id` / `BelongsToCell` / `CellScope`), Spatie RBAC (`tier` & 5 `VitalOrgan` roles), and Calm Editorial Neutral design system.
- **Phase 1+ (Current — Unified Event Hub, Attendance Tracking, Member Directory & Shepherd Radar):**
  - **Public Anonymous Feedback (`/feedback`):** Standalone, login-free guest portal gated by a 24-hour 4-digit PIN. 100% technical anonymity (`feedbacks` has zero `user_id`, IP, user agent, or browser fingerprint).
  - **Unified Event Hub (`/events` & `/events/{id}`):** 4-tab event lifecycle management (`draft` -> `published` -> `completed`), dynamic `event_types` table, poster & highlight gallery (max 4 photos, `< 300KB`), Google Drive archive link, WhatsApp Hybrid Smart Share, inline Attendance Check-in + walk-in `Participant` quick-add, and integrated PIN & Feedback triage.
  - **Member Directory (`/members`):** 3-tier Journey of Belonging registration (`Participant`, `Part`, `Vital`) with optional login credentials for `Participant` guests (`is_whitelisted = false`) and phone/WhatsApp + `joined_at` tracking.
  - **Attendance Analytics & Shepherd Radar (`/attendance`):** Rolling 90-day analytics, Recharts tier breakdown, 4 Shepherd Radar cards (Top 5 & Bottom 5 for `Part` and `Participant` excluding `Vital` and `< 14`-day newcomers), and full attendance matrix.
- **Phase 2 (Postponed):** Transparent Virtual Fund Finance (`/finance`) — postponed until Phase 1+ is verified in production.

---

## 2. Strict Architecture & Security Guardrails
1. **Soft Multi-Tenancy (`cell_id`):**
   - Every domain table (`users`, `event_types`, `events`, `event_photos`, `event_attendances`, `feedbacks`, `event_rosters`, `finance_funds`, `transactions`, `prayer_care_follow_ups`) MUST include `cell_id`.
   - Domain models (except `User` and `Cell`) MUST use the `BelongsToCell` trait / `CellScope`.
2. **100% Technical Anonymity (`feedbacks`):**
   - Never add `user_id`, `ip_address`, `user_agent`, session ID, or fingerprint columns to `feedbacks`.
   - Never write to `prayer_care_follow_ups` during anonymous feedback submission.
3. **Server-Side Image Compression (`< 300KB`):**
   - All uploaded event posters and highlight photos MUST be compressed server-side via PHP GD (`CompressEventImageAction`) to strictly **< 300KB** and stored in `storage/app/public/events/{cell_id}/`.
   - Highlight photos are capped at **maximum 4 photos per event**.
4. **RBAC Enforcement:**
   - `Participant` (`tier = participant`): Attendance-only tier (`is_whitelisted = false`, nullable `email`/`google_id`). Cannot authenticate unless explicitly whitelisted.
   - `Part` (`tier = part`): Redirects to `/events` on login. Read-only access to `published` and `completed` events (`/events`, `/events/{id}` Tab 1) and `/profile`. Receives `403` on `draft` events, `/dashboard`, `/feedback-data`, `/attendance`, `/members`, and all management/PIN/attendance mutations.
   - `Vital` (`lungs`, `vascular_system`, `nervous_system`): Access to `/dashboard`, `/feedback-data`, `/attendance`, `/events` (including `draft` read-only), and Tab 3 (PIN & Feedback results/triage). `nervous_system` also accesses `/members`.
   - `Vital` (`brain` & `hands_and_feet`): Full CRUD on Events, dynamic Event Types, posters/highlights, Google Drive archive links, Attendance Check-in, and `/members`.

---

## 3. UI, Design System & Copy Guardrails
1. **Calm Editorial Neutral Light Mode (`docs/DESIGN_SYSTEM.md`):**
   - Canvas `#F8FAFC`, cards `#FFFFFF`, borders `1px solid #E2E8F0`, primary charcoal ink `#1E293B`, muted indigo accent `#4F46E5`.
   - Use only `shadcn/ui` primitives + Tailwind CSS v4 utilities.
2. **Zero-Emoji Rule:**
   - Never place Unicode emojis anywhere in `app/`, `resources/js/`, `database/`, or `tests/`. Use `lucide-react` icons exclusively.
3. **Indonesian UI Copy:**
   - All user-facing labels, navigation items, buttons, empty states, validation messages, and flash notifications must be written in warm, natural Indonesian.
4. **cPanel Shared Hosting Native:**
   - Zero Redis, zero Supervisor, zero Node SSR in production. Pre-compile assets with `npm run build`.

---

## 4. Verification & Changelog Protocol
Before concluding any feature milestone:
1. Run `php artisan migrate:fresh --seed` on MySQL (`fc_rnd`).
2. Run `php artisan test`, `npm run types`, and `npm run build` with zero errors.
3. Verify zero emojis across `app/`, `resources/js/`, `database/`, and `tests/`.
4. Prepend a summary entry to `CHANGELOG.md` and `docs/CHANGELOG_AI.md`.
