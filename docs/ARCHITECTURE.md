# FC (Family Care — History Maker) System Architecture & ERD

## 1. Architectural Vision & Soft Multi-Tenancy

**FC** is engineered for **Family Care — History Maker** starting with a single cell group (`FC`, ~15–30 members) while embedding **Soft Multi-Tenancy (`cell_id`)** on every core domain table from Day 1. This allows the platform to scale horizontally to dozens of cell groups under *History Maker* without schema rewrites.

### Key Architectural Pillars
1. **cPanel Shared Hosting Native:**
   - **Zero Redis / Zero Supervisor / Zero Node SSR:** Sessions (`sessions`), Cache (`cache`), and Queues (`jobs`) use native MySQL drivers.
   - **Single Cron Entrypoint:** Background jobs and scheduled pastoral radar checks run through a single standard cPanel Cron Job (`* * * * * php /home/cpanel_user/app/artisan schedule:run >> /dev/null 2>&1`).
   - **Pre-Compiled Vite Assets:** Frontend assets (`React 19` + `TypeScript` + `Tailwind CSS v4`) compile locally into `public/build/manifest.json` so the production server requires zero Node.js runtime.
2. **100% Technical Anonymity (`feedbacks`):**
   - Stewarded by the **Nervous System (IT Team)**. The `feedbacks` table deliberately omits `user_id`, `ip_address`, `user_agent`, and browser fingerprint columns. Access is gated solely by a daily 4-digit numeric event PIN (`feedback_pin` + `pin_expires_at` 24-hour window).
3. **Server-Side Image Compression (`< 300KB` via PHP GD):**
   - Event posters (`events.poster_path`) and highlight gallery photos (`event_photos.photo_path`, max 4 per event) are compressed server-side via PHP GD (`CompressEventImageAction`) to strictly `< 300KB` under `storage/app/public/events/{cell_id}/`.
4. **Immutable Financial Audit Trail (`transactions` — Phase 2, Postponed):**
   - Stewarded by the **Vascular System (Treasurer)**. Schema and audit infrastructure remain prepared (`SoftDeletes` + `spatie/laravel-activitylog`), while Phase 2 Finance UI is postponed in favor of the Phase 1+ Unified Event Hub, Attendance Tracking & Shepherd Radar.

---

## 2. Domain Model: Journey of Belonging & The 5 Vital Organs

Every member in `users` is assigned a **Journey of Belonging** tier (`App\Enums\UserTier`):
- **`participant` (Tier 1 — Participant / Tamu & Newcomer):** Guests or newcomers tracked in attendance without requiring login credentials (`email` and `google_id` nullable, `is_whitelisted = false`, `joined_at` tracked for the 14-day Shepherd Radar grace period).
- **`part` (Tier 2 — Part / Cell Member):** Whitelisted cell members actively participating in weekly fellowship and spiritual growth (read-only access to `published`/`completed` events and personal profile).
- **`vital` (Tier 3 — Vital / Core Servant):** Core servants stewarding one of the **5 Vital Organs** (`App\Enums\VitalOrgan`):
  1. **`brain` — Brain (Leader):** Vision, teaching, pastoral care, full Event/EventType/Attendance CRUD, Member Directory, and Analytics (`vital:brain`).
  2. **`lungs` — Lungs (Event Team):** Managing the rhythm and flow of the event (`90-minute run sheet`), read-only Event view (including `draft`), Feedback PINs/results, and Analytics (`vital:lungs`).
  3. **`hands_and_feet` — Hands & Feet (Hospitality Team):** Welcoming newcomers, full Event/EventType/Attendance CRUD, walk-in Participant registration, Member Directory, and Shepherd Radar outreach (`vital:hands_and_feet`).
  4. **`vascular_system` — Vascular System (Treasurer):** Virtual funds stewardship (Phase 2), read-only Event view (including `draft`), Feedback PINs/results, and Analytics (`vital:vascular_system`).
  5. **`nervous_system` — Nervous System (IT Team):** Processing data, analytics, Member Directory, Feedback PINs/results, and Shepherd Radar (`vital:nervous_system`).

---

## 3. Entity-Relationship Diagram (Current Phase 1+ Schema)

```mermaid
erDiagram
    CELLS ||--o{ USERS : "scopes (cell_id)"
    CELLS ||--o{ EVENT_TYPES : "scopes (cell_id)"
    CELLS ||--o{ EVENTS : "scopes (cell_id)"
    CELLS ||--o{ EVENT_PHOTOS : "scopes (cell_id)"
    CELLS ||--o{ FEEDBACKS : "scopes (cell_id)"
    CELLS ||--o{ EVENT_ROSTERS : "scopes (cell_id)"
    CELLS ||--o{ FINANCE_FUNDS : "scopes (cell_id)"
    CELLS ||--o{ TRANSACTIONS : "scopes (cell_id)"
    CELLS ||--o{ EVENT_ATTENDANCES : "scopes (cell_id)"
    CELLS ||--o{ PRAYER_CARE_FOLLOW_UPS : "scopes (cell_id)"

    EVENT_TYPES ||--o{ EVENTS : "categorizes (event_type_id)"
    EVENTS ||--o{ EVENT_PHOTOS : "highlights max 4 (event_id)"
    EVENTS ||--o{ FEEDBACKS : "receives anonymous (event_id)"
    EVENTS ||--o{ EVENT_ROSTERS : "90m run sheet (event_id)"
    EVENTS ||--o{ EVENT_ATTENDANCES : "tracks check-in (event_id)"
    EVENTS ||--o{ TRANSACTIONS : "links offering/expense (event_id)"

    USERS ||--o{ EVENT_ROSTERS : "serves in (user_id)"
    USERS ||--o{ EVENT_ATTENDANCES : "attends (user_id)"
    USERS ||--o{ EVENT_ATTENDANCES : "checked in by (checked_in_by)"
    USERS ||--o{ TRANSACTIONS : "records (recorded_by)"
    USERS ||--o{ PRAYER_CARE_FOLLOW_UPS : "cared for (member_id)"
    USERS ||--o{ PRAYER_CARE_FOLLOW_UPS : "assigned to (assigned_to)"

    FINANCE_FUNDS ||--o{ TRANSACTIONS : "allocates (finance_fund_id)"

    CELLS {
        bigint id PK
        string name
        string slug UK
        boolean is_active
        json settings
    }

    USERS {
        bigint id PK
        bigint cell_id FK
        string name
        string email UK "Nullable for Participant"
        string google_id "Nullable"
        string phone "Nullable"
        date joined_at "Nullable (14d grace period)"
        string tier "UserTier (participant|part|vital)"
        string vital_organ "VitalOrgan nullable"
        boolean is_whitelisted
        boolean is_active
    }

    EVENT_TYPES {
        bigint id PK
        bigint cell_id FK
        string name
        boolean is_active
    }

    EVENTS {
        bigint id PK
        bigint cell_id FK
        bigint event_type_id FK
        string title
        string status "EventStatus (draft|published|completed)"
        datetime scheduled_at
        smallint duration_minutes "Default 90"
        string location "Nullable"
        text description "Nullable"
        string poster_path "Nullable (<300KB)"
        string gdrive_archive_url "Nullable"
        string feedback_pin UK "4-digit PIN"
        timestamp pin_expires_at "24h window"
    }

    EVENT_PHOTOS {
        bigint id PK
        bigint cell_id FK
        bigint event_id FK
        string photo_path "<300KB"
        string caption "Nullable"
        tinyint sort_order
    }

    EVENT_ATTENDANCES {
        bigint id PK
        bigint cell_id FK
        bigint event_id FK
        bigint user_id FK
        string status "present|absent|excused"
        bigint checked_in_by FK "Nullable"
        timestamp checked_in_at
    }

    FEEDBACKS {
        bigint id PK
        bigint cell_id FK
        bigint event_id FK
        tinyint rating "1-5 (NO user_id / NO IP)"
        string category "FeedbackCategory"
        text message
        boolean needs_prayer_care
        string contact_name "Nullable"
        string contact_info "Nullable"
        boolean is_reviewed
    }
```
