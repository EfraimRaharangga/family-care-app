/**
 * Purpose: Renders the biological organ badge/icon for the 5 Vital Organs of FC using Lucide icons.
 * Domain Context: Styles all 5 `OrganIcon` badges uniformly in a clean neutral pill
 *                 (`bg-[#F8FAFC] border-[#E2E8F0] text-[#334155]`) with zero emojis.
 * Key Dependencies: lucide-react, @/types, @/lib/utils
 */
import { Brain, HandHeart, HeartPulse, type LucideIcon, Wind, Zap } from 'lucide-react';
import * as React from 'react';

import { cn } from '@/lib/utils';
import type { VitalOrganValue } from '@/types';

interface OrganPresentation {
    Icon: LucideIcon;
    label: string;
    team: string;
}

export const ORGAN_MAP: Record<VitalOrganValue, OrganPresentation> = {
    brain: {
        Icon: Brain,
        label: 'Brain',
        team: 'Leader',
    },
    lungs: {
        Icon: Wind,
        label: 'Lungs',
        team: 'Event Team',
    },
    hands_and_feet: {
        Icon: HandHeart,
        label: 'Hands & Feet',
        team: 'Hospitality Team',
    },
    vascular_system: {
        Icon: HeartPulse,
        label: 'Vascular System',
        team: 'Treasurer',
    },
    nervous_system: {
        Icon: Zap,
        label: 'Nervous System',
        team: 'IT Team',
    },
};

export interface OrganIconProps {
    /** Vital organ identifier */
    organ: VitalOrganValue;
    /** Whether to include the functional team subtitle */
    showTeam?: boolean;
    /** Optional CSS classes */
    className?: string;
}

/**
 * Renders a uniform, low-glare neutral organ pill with Lucide icon and role label (zero emojis).
 */
export function OrganIcon({ organ, showTeam = true, className }: OrganIconProps): React.ReactElement {
    const meta = ORGAN_MAP[organ];
    const IconComponent = meta.Icon;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-0.5 font-mono text-xs font-medium text-[#334155]',
                className,
            )}
        >
            <IconComponent className="h-3.5 w-3.5 shrink-0 text-[#4F46E5]" aria-hidden="true" />
            <span className="font-semibold text-[#1E293B]">{meta.label}</span>
            {showTeam && <span className="text-[#64748B]">({meta.team})</span>}
        </span>
    );
}
