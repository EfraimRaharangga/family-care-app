/**
 * Purpose: Shared navigation item definitions for desktop SideBar and mobile hamburger menu.
 * Domain Context: Centralizes authenticated navigation routes (Dashboard, Feedback Data, Event List,
 *                 and role-gated Account Management for Brain & Nervous System).
 * Key Dependencies: lucide-react, @/types
 */
import { BarChart3, CalendarDays, type LucideIcon, MessageSquareText, UserCircle, Users } from 'lucide-react';

import type { User } from '@/types';

export interface LayoutNavItem {
    id: string;
    label: string;
    href: string;
    icon: LucideIcon;
    isActive: (url: string) => boolean;
    canAccess?: (user?: User | null) => boolean;
}

export const LAYOUT_NAV_ITEMS: LayoutNavItem[] = [
    {
        id: 'dashboard',
        label: 'Dashboard',
        href: '/dashboard',
        icon: BarChart3,
        isActive: (url: string) => url.startsWith('/dashboard') || url.startsWith('/feedback-analytics'),
    },
    {
        id: 'feedback-data',
        label: 'Feedback Data',
        href: '/feedback-data',
        icon: MessageSquareText,
        isActive: (url: string) => url.startsWith('/feedback-data'),
    },
    {
        id: 'events',
        label: 'Event List',
        href: '/events',
        icon: CalendarDays,
        isActive: (url: string) => url.startsWith('/events'),
    },
    {
        id: 'accounts',
        label: 'Kelola Akun',
        href: '/accounts',
        icon: Users,
        isActive: (url: string) => url.startsWith('/accounts'),
        canAccess: (user) => user?.vital_organ === 'brain' || user?.vital_organ === 'nervous_system',
    },
    {
        id: 'profile',
        label: 'Profil Saya',
        href: '/profile',
        icon: UserCircle,
        isActive: (url: string) => url.startsWith('/profile'),
    },
];
