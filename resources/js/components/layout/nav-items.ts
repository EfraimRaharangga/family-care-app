/**
 * Purpose: Shared navigation item definitions for desktop SideBar and mobile hamburger menu.
 * Domain Context: Centralizes authenticated navigation routes with strict RBAC visibility:
 *                 - `Part` (Tier 2): `Acara` & `Profil Saya`
 *                 - `Vital` (Tier 3): `Dashboard`, `Data Feedback`, `Acara`, `Absensi & Radar`, `Profil Saya`
 *                 - `Brain` / `Hands & Feet` / `Nervous System`: also `Direktori Anggota` (`/members`)
 * Key Dependencies: lucide-react, @/types
 */
import {
    BarChart3,
    CalendarDays,
    ClipboardCheck,
    type LucideIcon,
    MessageSquareText,
    UserCircle,
    Users,
} from 'lucide-react';

import type { User } from '@/types';

export interface LayoutNavItem {
    id: string;
    label: string;
    href: string;
    icon: LucideIcon;
    isActive: (url: string) => boolean;
    canAccess?: (user?: User | null) => boolean;
}

const isVitalUser = (user?: User | null): boolean => user?.tier === 'vital';

export const LAYOUT_NAV_ITEMS: LayoutNavItem[] = [
    {
        id: 'dashboard',
        label: 'Dashboard',
        href: '/dashboard',
        icon: BarChart3,
        isActive: (url: string) => url.startsWith('/dashboard') || url.startsWith('/feedback-analytics'),
        canAccess: isVitalUser,
    },
    {
        id: 'feedback-data',
        label: 'Data Feedback',
        href: '/feedback-data',
        icon: MessageSquareText,
        isActive: (url: string) => url.startsWith('/feedback-data'),
        canAccess: isVitalUser,
    },
    {
        id: 'events',
        label: 'Acara',
        href: '/events',
        icon: CalendarDays,
        isActive: (url: string) => url.startsWith('/events'),
    },
    {
        id: 'attendance',
        label: 'Absensi & Radar',
        href: '/attendance',
        icon: ClipboardCheck,
        isActive: (url: string) => url.startsWith('/attendance'),
        canAccess: isVitalUser,
    },
    {
        id: 'members',
        label: 'Anggota',
        href: '/members',
        icon: Users,
        isActive: (url: string) => url.startsWith('/members'),
        canAccess: (user) =>
            user?.tier === 'vital' &&
            (user?.vital_organ === 'brain' ||
                user?.vital_organ === 'hands_and_feet' ||
                user?.vital_organ === 'nervous_system'),
    },
    {
        id: 'profile',
        label: 'Profil Saya',
        href: '/profile',
        icon: UserCircle,
        isActive: (url: string) => url.startsWith('/profile'),
    },
];
