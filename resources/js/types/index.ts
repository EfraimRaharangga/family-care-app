/**
 * Purpose: Global TypeScript Domain Interfaces & Enum Mirrors for FC.
 * Domain Context: Strictly mirrors backend PHP 8.3+ Enums (`UserTier`, `VitalOrgan`,
 *                 `FundType`, `EventStatus`, `FeedbackCategory`) and Eloquent Models
 *                 (`Cell`, `User`, `EventType`, `Event`, `EventPhoto`, `Feedback`, `EventAttendance`)
 *                 with zero `any` usage and zero emojis.
 * Key Dependencies: lucide-react
 */
import { LucideIcon } from 'lucide-react';

// =========================================================================
// DOMAIN ENUM TYPES (MIRRORING APP\ENUMS\*)
// =========================================================================

export type UserTierValue = 'participant' | 'part' | 'vital';

export type VitalOrganValue =
    | 'brain'
    | 'lungs'
    | 'hands_and_feet'
    | 'vascular_system'
    | 'nervous_system';

export type FundTypeValue = 'routine' | 'diaconia' | 'special_event';

export type EventStatusValue = 'draft' | 'published' | 'completed';

export type FeedbackCategoryValue = 'materi' | 'hospitality' | 'acara_games' | 'lainnya';

export type AttendanceStatusValue = 'present' | 'absent' | 'excused';

export interface EventTypeOption {
    value: string;
    label: string;
}

export interface EventTypeItem {
    id: number;
    name: string;
    is_active: boolean;
}

export interface FeedbackCategoryOption {
    value: FeedbackCategoryValue;
    label: string;
    description: string;
}

// =========================================================================
// CORE DOMAIN INTERFACES
// =========================================================================

export interface CellTenant {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    settings: {
        organization?: string;
        meeting_day?: string;
        meeting_time?: string;
        target_duration_minutes?: number;
        currency?: string;
    } | null;
}

export interface User {
    id: number;
    cell_id?: number | null;
    name: string;
    email: string | null;
    avatar?: string;
    phone?: string | null;
    birth_date?: string | null;
    joined_at?: string | null;
    tier?: UserTierValue;
    vital_organ?: VitalOrganValue | null;
    is_whitelisted?: boolean;
    is_active?: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}

export interface VitalOrganMetadata {
    value: VitalOrganValue;
    label: string;
    team_name: string;
    icon_name: string;
    description: string;
    spatie_role: string;
    permissions: string[];
    surface_hex: string;
    accent_hex: string;
    steward_name: string | null;
    steward_email: string | null;
}

// =========================================================================
// UNIFIED EVENT HUB & MEDIA INTERFACES
// =========================================================================

export interface EventPhotoItem {
    id: number;
    url: string;
    caption: string | null;
    sort_order: number;
}

export interface EventHubListItem {
    id: number;
    title: string;
    event_type_id: number | null;
    event_type_name: string;
    status: EventStatusValue;
    status_label: string;
    scheduled_at: string;
    event_date_input: string;
    event_date_formatted: string;
    duration_minutes: number;
    location: string | null;
    description: string | null;
    poster_url: string | null;
    gdrive_archive_url: string | null;
    present_count: number;
    photos_count: number;
    feedbacks_count: number;
    average_rating: number | null;
    is_pin_active: boolean;
    feedback_pin: string | null;
}

export interface EventDetailItem {
    id: number;
    title: string;
    event_type_id: number | null;
    event_type_name: string;
    status: EventStatusValue;
    status_label: string;
    scheduled_at: string;
    scheduled_at_input: string;
    event_date_formatted: string;
    duration_minutes: number;
    location: string | null;
    description: string | null;
    poster_url: string | null;
    gdrive_archive_url: string | null;
    share_url: string;
    photos: EventPhotoItem[];
}

export interface EventHubFilters {
    event_type_id: string;
    search: string;
}

export interface AttendanceMemberItem {
    user_id: number;
    name: string;
    phone: string | null;
    tier: UserTierValue;
    tier_label: string;
    vital_organ: VitalOrganValue | null;
    vital_organ_label: string | null;
    status: AttendanceStatusValue | null;
    checked_in_at_formatted: string | null;
}

export interface AttendanceSummaryCounts {
    present: number;
    absent: number;
    excused: number;
    unmarked: number;
}

export interface EventFeedbackItem {
    id: number;
    rating: number;
    category: FeedbackCategoryValue;
    category_label: string;
    message: string;
    needs_prayer_care: boolean;
    contact_name: string | null;
    contact_info: string | null;
    is_reviewed: boolean;
    created_at_human: string;
    created_at_formatted: string;
}

export interface EventFeedbackTabPayload {
    feedback_pin: string;
    pin_expires_at: string | null;
    pin_expires_formatted: string | null;
    pin_expires_human: string | null;
    is_pin_active: boolean;
    feedback_url: string;
    summary: {
        total: number;
        average_rating: number;
        unreviewed_count: number;
        prayer_care_count: number;
    };
    items: EventFeedbackItem[];
    categories: FeedbackCategoryOption[];
}

// =========================================================================
// PHASE 1: ANONYMOUS FEEDBACK & NERVOUS SYSTEM ANALYTICS INTERFACES
// =========================================================================

export interface VerifiedGuestEvent {
    id: number;
    cell_name: string;
    title: string;
    type: string;
    type_label: string;
    scheduled_at: string;
    event_date_formatted: string;
    feedback_pin: string;
    pin_expires_at: string | null;
}

export interface ActivePinSession {
    id: number;
    title: string;
    type: string;
    type_label: string;
    event_date_formatted: string;
    feedback_pin: string;
    pin_expires_at: string | null;
    pin_expires_formatted: string | null;
    pin_expires_human: string | null;
    is_pin_active: boolean;
    feedback_url: string;
}

export interface FeedbackDashboardKpis {
    total_feedbacks: number;
    average_rating: number;
    unreviewed_count: number;
    prayer_care_count: number;
    unreviewed_prayer_care_count: number;
}

export interface FeedbackTrendPoint {
    event_id: number;
    short_label: string;
    title: string;
    type_label: string;
    event_date: string;
    average_rating: number;
    feedbacks_count: number;
}

export interface FeedbackEventOption {
    id: number;
    title: string;
    type: string;
    type_label: string;
    scheduled_at: string;
    event_date_formatted: string;
    feedback_pin: string;
    pin_expires_at: string | null;
    is_pin_active: boolean;
    feedbacks_count: number;
    average_rating: number | null;
}

export interface FeedbackItem {
    id: number;
    event_id: number;
    event_title: string;
    event_type_label: string;
    event_date: string;
    rating: number;
    category: FeedbackCategoryValue;
    category_label: string;
    message: string;
    needs_prayer_care: boolean;
    contact_name: string | null;
    contact_info: string | null;
    is_reviewed: boolean;
    created_at_human: string;
    created_at_formatted: string;
}

export interface FeedbackDashboardFilters {
    event_id: string;
    category: string;
    review_status: string;
    prayer_care_only: boolean;
    search: string;
}

export interface OverviewDashboardKpis {
    total_events: number;
    active_pin_events: number;
    total_members: number;
    vital_members: number;
    part_members: number;
    participant_members: number;
    total_feedbacks: number;
    average_rating: number;
    unreviewed_count: number;
    prayer_care_count: number;
    total_funds_balance: number;
}

export interface CategoryBreakdownPoint {
    category: FeedbackCategoryValue;
    label: string;
    count: number;
    avg_rating: number;
}

export interface OverviewDashboardFilters {
    event_type: string;
    period: string;
}

// =========================================================================
// 3-TIER MEMBER DIRECTORY INTERFACES (`/members`)
// =========================================================================

export interface MemberItem {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    joined_at: string | null;
    joined_at_formatted: string;
    tier: UserTierValue;
    tier_label: string;
    vital_organ: VitalOrganValue | null;
    vital_organ_label: string | null;
    is_whitelisted: boolean;
    is_active: boolean;
    has_password: boolean;
    created_at_formatted: string;
}

export interface MemberSummary {
    total: number;
    vital: number;
    part: number;
    participant: number;
    active: number;
}

export interface MemberFilters {
    tier: string;
    vital_organ: string;
    status: string;
    search: string;
}

export interface TierOption {
    value: UserTierValue;
    label: string;
    description: string;
}

export interface OrganOption {
    value: VitalOrganValue;
    label: string;
    icon_name: string;
    team_name: string;
}

// =========================================================================
// ATTENDANCE ANALYTICS & SHEPHERD RADAR INTERFACES (`/attendance`)
// =========================================================================

export interface AttendanceAnalyticsKpis {
    total_events_held: number;
    average_attendance_rate: number;
    average_newcomers_per_session: number;
    total_active_members: number;
}

export interface AttendanceChartPoint {
    event_id: number;
    short_label: string;
    title: string;
    event_date: string;
    type_label: string;
    vital: number;
    part: number;
    participant: number;
    total_present: number;
}

export interface ShepherdRadarMemberStat {
    user_id: number;
    name: string;
    phone: string | null;
    whatsapp_url: string | null;
    tier: UserTierValue;
    tier_label: string;
    vital_organ: VitalOrganValue | null;
    vital_organ_label: string | null;
    joined_at_formatted: string;
    is_within_grace_period: boolean;
    eligible_count: number;
    present_count: number;
    absent_count: number;
    excused_count: number;
    attendance_rate: number;
}

export interface AttendanceMatrixEventCol {
    id: number;
    title: string;
    short_title: string;
    date_short: string;
    type_label: string;
    status: EventStatusValue;
}

export interface AttendanceMatrixRow extends ShepherdRadarMemberStat {
    statuses: Record<string, AttendanceStatusValue | null>;
}

export interface AttendanceAnalyticsFilters {
    period: string;
    event_type_id: string;
}

// =========================================================================
// USER PROFILE PAGE INTERFACES
// =========================================================================

export interface UserProfileData {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    tier: UserTierValue;
    tier_label: string;
    vital_organ: VitalOrganValue | null;
    vital_organ_label: string | null;
    is_whitelisted: boolean;
    is_active: boolean;
    created_at_formatted: string;
}

export interface VitalOrganJobDescription {
    title: string;
    mandate: string;
    responsibilities: string[];
    permissions: string[];
}

// =========================================================================
// INERTIA SHARED & NAVIGATION INTERFACES
// =========================================================================

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    [key: string]: unknown;
}
