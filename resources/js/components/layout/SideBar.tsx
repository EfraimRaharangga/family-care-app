/**
 * Purpose: Calm Editorial Neutral Desktop Sidebar Navigation & Shared Drawer Parts for FC.
 * Domain Context: Displays role-based navigation links on desktop (`md+`) and houses the
 *                 compact combined User Tier + Organ Lucide Icon + Name profile pill at the bottom
 *                 with zero emojis.
 * Key Dependencies: @inertiajs/react, @/components/layout/nav-items, @/components/shared/OrganIcon
 */
import { Link, usePage } from '@inertiajs/react';
import * as React from 'react';

import { LAYOUT_NAV_ITEMS } from '@/components/layout/nav-items';
import { ORGAN_MAP } from '@/components/shared/OrganIcon';
import { cn } from '@/lib/utils';
import type { SharedData, User } from '@/types';

export interface SidebarNavLinksProps {
    onNavigate?: () => void;
    className?: string;
}

/**
 * Role-filtered navigation links shared between the desktop sidebar and mobile hamburger drawer.
 */
export function SidebarNavLinks({ onNavigate, className }: SidebarNavLinksProps): React.ReactElement {
    const page = usePage<SharedData>();
    const currentUrl = page.url;
    const user = page.props.auth?.user;

    const visibleItems = LAYOUT_NAV_ITEMS.filter((item) => (item.canAccess ? item.canAccess(user) : true));

    return (
        <nav aria-label="Menu Navigasi" className={cn('space-y-1', className)}>
            <p className="px-3 pb-2 font-mono text-[10px] font-medium tracking-wider text-[#64748B] uppercase">
                Navigasi
            </p>
            {visibleItems.map((item) => {
                const Icon = item.icon;
                const active =
                    item.id === 'dashboard'
                        ? currentUrl.startsWith('/dashboard') || currentUrl.startsWith('/feedback-analytics')
                        : item.isActive(currentUrl);

                return (
                    <Link
                        key={item.id}
                        href={item.href}
                        onClick={onNavigate}
                        className={cn(
                            'flex items-center gap-2.5 rounded-md border px-3 py-2 font-mono text-xs font-medium transition-colors',
                            active
                                ? 'border-[#C7D2FE] bg-[#EEF2FF] text-[#4338CA]'
                                : 'border-transparent text-[#475569] hover:border-[#E2E8F0] hover:bg-[#F8FAFC] hover:text-[#0F172A]',
                        )}
                    >
                        <Icon className={cn('h-4 w-4 shrink-0', active ? 'text-[#4F46E5]' : 'text-[#64748B]')} />
                        <span className="truncate">{item.label}</span>
                    </Link>
                );
            })}
        </nav>
    );
}

export interface CompactUserProfileProps {
    user?: User | null;
    onNavigate?: () => void;
    className?: string;
}

/**
 * Single, compact clickable element combining tier badge, Lucide organ icon, and username (zero emojis).
 */
export function CompactUserProfile({ user, onNavigate, className }: CompactUserProfileProps): React.ReactElement | null {
    if (!user) {
        return null;
    }

    const isVital = user.tier === 'vital';
    const OrganLucideIcon = user.vital_organ ? ORGAN_MAP[user.vital_organ]?.Icon : null;

    return (
        <div className={cn('border-t border-[#E2E8F0] p-3', className)}>
            <Link
                href="/profile"
                onClick={onNavigate}
                className={cn(
                    'flex items-center justify-between gap-2 rounded-md border px-2.5 py-2 transition-colors',
                    isVital
                        ? 'border-[#C7D2FE] bg-[#EEF2FF]/70 hover:bg-[#E0E7FF]/70'
                        : 'border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9]',
                )}
            >
                <div className="flex min-w-0 items-center gap-2">
                    <span
                        className={cn(
                            'inline-block h-2 w-2 shrink-0 rounded-full',
                            isVital ? 'bg-[#4F46E5]' : 'bg-[#64748B]',
                        )}
                        aria-hidden="true"
                    />
                    <span className="truncate font-mono text-xs font-semibold text-[#1E293B]">
                        {user.name}
                    </span>
                </div>

                <div className="flex shrink-0 items-center gap-1.5">
                    {OrganLucideIcon && (
                        <OrganLucideIcon
                            className="h-3.5 w-3.5 text-[#4F46E5]"
                            aria-label={user.vital_organ ?? undefined}
                        />
                    )}
                    {user.tier && (
                        <span
                            className={cn(
                                'rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold tracking-wide uppercase',
                                isVital ? 'bg-[#E0E7FF] text-[#4338CA]' : 'bg-[#E2E8F0]/70 text-[#334155]',
                            )}
                        >
                            {isVital ? 'VITAL' : user.tier === 'participant' ? 'PARTICIPANT' : 'PART'}
                        </span>
                    )}
                </div>
            </Link>
        </div>
    );
}

/**
 * Sticky desktop sidebar with role-based navigation links and bottom profile pill.
 */
export function SideBar(): React.ReactElement {
    const { auth } = usePage<SharedData>().props;
    const user = auth?.user;

    return (
        <aside
            aria-label="Navigasi Utama"
            className="sticky top-16 hidden h-[calc(100vh-4rem)] w-64 shrink-0 flex-col justify-between border-r border-[#E2E8F0] bg-white md:flex"
        >
            <SidebarNavLinks className="p-3 pt-5" />
            <CompactUserProfile user={user} />
        </aside>
    );
}
