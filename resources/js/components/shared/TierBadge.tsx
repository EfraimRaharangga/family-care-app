/**
 * Purpose: Renders a Calm Editorial Neutral "Journey of Belonging" Tier Badge (`Participant`, `Part`, `Vital`).
 * Domain Context: Uses Muted Indigo (`bg-[#EEF2FF] text-[#4338CA]`) for `Vital`,
 *                 quiet Slate (`bg-[#F1F5F9] text-[#334155]`) for `Part`,
 *                 and soft Alabaster (`bg-[#F8FAFC] text-[#64748B]`) for `Participant`.
 * Key Dependencies: @/types, @/lib/utils
 */
import * as React from 'react';

import { cn } from '@/lib/utils';
import type { UserTierValue } from '@/types';

export interface TierBadgeProps {
    /** Membership tier ('participant' | 'part' | 'vital') */
    tier: UserTierValue;
    /** Optional additional CSS classes */
    className?: string;
}

/**
 * Displays a calm, 1px bordered monospace badge for `Participant`, `Part`, or `Vital`.
 */
export function TierBadge({ tier, className }: TierBadgeProps): React.ReactElement {
    const isVital = tier === 'vital';
    const isParticipant = tier === 'participant';

    const label = isVital ? 'VITAL' : isParticipant ? 'PARTICIPANT' : 'PART';

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 font-mono text-xs font-medium tracking-wide uppercase',
                isVital
                    ? 'border-[#C7D2FE] bg-[#EEF2FF] text-[#4338CA]'
                    : isParticipant
                      ? 'border-[#E2E8F0] bg-[#F8FAFC] text-[#64748B]'
                      : 'border-[#E2E8F0] bg-[#F1F5F9] text-[#334155]',
                className,
            )}
        >
            <span
                className={cn(
                    'inline-block h-1.5 w-1.5 rounded-full',
                    isVital ? 'bg-[#4F46E5]' : isParticipant ? 'bg-[#94A3B8]' : 'bg-[#64748B]',
                )}
            />
            {label}
        </span>
    );
}
