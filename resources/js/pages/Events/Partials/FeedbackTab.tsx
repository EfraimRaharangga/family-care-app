/**
 * Purpose: Tab 3 ("PIN & Hasil Feedback") for Event Hub Detail (`/events/{id}?tab=feedback`).
 * Domain Context: Accessible strictly to `Vital` members. Integrates the 24-hour 4-digit PIN
 *                 generator/banner, 1-click WhatsApp invitation copy, and event-specific anonymous
 *                 feedback list with 1-click triage (`Belum Dibahas` <-> `Sudah Dievaluasi`).
 * Key Dependencies: @inertiajs/react, lucide-react
 */
import { router } from '@inertiajs/react';
import {
    Ban,
    Check,
    CheckCircle2,
    Copy,
    ExternalLink,
    HeartHandshake,
    KeyRound,
    MessageSquareHeart,
    RefreshCw,
    Star,
} from 'lucide-react';
import * as React from 'react';

import { EmptyState } from '@/components/shared/EmptyState';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBanner, CardContent, CardFooter } from '@/components/ui/card';
import type { EventFeedbackTabPayload } from '@/types';

export interface FeedbackTabProps {
    eventId: number;
    eventTitle: string;
    feedbackData: EventFeedbackTabPayload;
}

export function FeedbackTab({
    eventId,
    eventTitle,
    feedbackData,
}: FeedbackTabProps): React.ReactElement {
    const [copiedInvite, setCopiedInvite] = React.useState<boolean>(false);
    const [regenerating, setRegenerating] = React.useState<boolean>(false);
    const [expiring, setExpiring] = React.useState<boolean>(false);
    const [togglingId, setTogglingId] = React.useState<number | null>(null);

    const handleRegeneratePin = (): void => {
        setRegenerating(true);
        router.post(
            route('dashboard.events.regenerate-pin', eventId),
            {},
            {
                preserveScroll: true,
                onFinish: () => setRegenerating(false),
            },
        );
    };

    const handleExpirePin = (): void => {
        setExpiring(true);
        router.post(
            route('dashboard.events.expire-pin', eventId),
            {},
            {
                preserveScroll: true,
                onFinish: () => setExpiring(false),
            },
        );
    };

    const handleCopyWhatsappInvite = async (): Promise<void> => {
        const text = [
            `Shalom teman-teman! Terima kasih sudah hadir di *${eventTitle}*.`,
            `Yuk bagikan masukan anonim kalian (kurang dari 1 menit) lewat link ini:`,
            feedbackData.feedback_url,
            `PIN Sesi: *${feedbackData.feedback_pin}*`,
        ].join('\n');

        try {
            await navigator.clipboard.writeText(text);
            setCopiedInvite(true);
            setTimeout(() => setCopiedInvite(false), 2500);
        } catch {
            // Clipboard fallback ignored if blocked
        }
    };

    const handleToggleReview = (feedbackId: number): void => {
        setTogglingId(feedbackId);
        router.patch(
            route('dashboard.feedbacks.toggle-review', feedbackId),
            {},
            {
                preserveScroll: true,
                onFinish: () => setTogglingId(null),
            },
        );
    };

    return (
        <div className="space-y-6">
            {/* Active 4-Digit PIN Banner */}
            <Card>
                <CardBanner>
                    <span className="inline-flex items-center gap-1.5">
                        <KeyRound className="h-3.5 w-3.5 text-[#4F46E5]" />
                        <span>PORTAL FEEDBACK ANONIM (4-DIGIT PIN · 24 JAM)</span>
                    </span>
                    <Badge variant={feedbackData.is_pin_active ? 'success' : 'secondary'}>
                        {feedbackData.is_pin_active ? 'PIN AKTIF' : 'KEDALUWARSA / NONAKTIF'}
                    </Badge>
                </CardBanner>
                <CardContent className="pt-5 pb-5">
                    <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div className="flex items-center gap-4">
                            <div className="flex h-16 min-w-28 items-center justify-center rounded-lg border border-[#C7D2FE] bg-[#EEF2FF] px-4 font-mono text-3xl font-bold tracking-[0.25em] text-[#4338CA]">
                                {feedbackData.feedback_pin}
                            </div>
                            <div className="space-y-1">
                                <p className="text-sm font-medium text-[#0F172A]">
                                    Tautan Langsung:{' '}
                                    <a
                                        href={feedbackData.feedback_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-mono text-xs text-[#4F46E5] underline-offset-2 hover:underline"
                                    >
                                        {feedbackData.feedback_url}
                                    </a>
                                </p>
                                <p className="text-xs text-[#64748B]">
                                    {feedbackData.is_pin_active && feedbackData.pin_expires_formatted
                                        ? `Berlaku hingga ${feedbackData.pin_expires_formatted} (${feedbackData.pin_expires_human ?? ''})`
                                        : 'PIN saat ini tidak aktif. Buat PIN baru untuk membuka pengisian feedback 24 jam ke depan.'}
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={handleCopyWhatsappInvite}
                            >
                                {copiedInvite ? (
                                    <Check className="h-3.5 w-3.5 text-[#047857]" />
                                ) : (
                                    <Copy className="h-3.5 w-3.5" />
                                )}
                                <span>{copiedInvite ? 'Undangan Tersalin' : 'Salin Undangan WA'}</span>
                            </Button>

                            <a href={feedbackData.feedback_url} target="_blank" rel="noreferrer">
                                <Button type="button" variant="outline" size="sm">
                                    <ExternalLink className="h-3.5 w-3.5" />
                                    <span>Buka Portal</span>
                                </Button>
                            </a>

                            <Button
                                type="button"
                                size="sm"
                                disabled={regenerating}
                                onClick={handleRegeneratePin}
                            >
                                <RefreshCw className={`h-3.5 w-3.5 ${regenerating ? 'animate-spin' : ''}`} />
                                <span>{feedbackData.is_pin_active ? 'Regenerate PIN' : 'Aktifkan PIN 24 Jam'}</span>
                            </Button>

                            {feedbackData.is_pin_active && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={expiring}
                                    onClick={handleExpirePin}
                                    className="text-[#E11D48] hover:bg-[#FFF1F2]"
                                >
                                    <Ban className="h-3.5 w-3.5" />
                                    <span>Matikan PIN</span>
                                </Button>
                            )}
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* Summary KPIs */}
            <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Card>
                    <CardBanner>
                        <span>TOTAL MASUKAN</span>
                        <MessageSquareHeart className="h-3.5 w-3.5 text-[#64748B]" />
                    </CardBanner>
                    <CardContent className="pt-4">
                        <div className="font-heading text-2xl font-bold text-[#0F172A]">
                            {feedbackData.summary.total}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardBanner>
                        <span>RATA-RATA RATING</span>
                        <Star className="h-3.5 w-3.5 text-[#4F46E5]" />
                    </CardBanner>
                    <CardContent className="pt-4">
                        <div className="font-heading text-2xl font-bold text-[#0F172A]">
                            {feedbackData.summary.total > 0
                                ? `${feedbackData.summary.average_rating.toFixed(1)} / 5.0`
                                : '-'}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardBanner>
                        <span>BELUM DIBAHAS</span>
                        <CheckCircle2 className="h-3.5 w-3.5 text-[#B45309]" />
                    </CardBanner>
                    <CardContent className="pt-4">
                        <div className="font-heading text-2xl font-bold text-[#B45309]">
                            {feedbackData.summary.unreviewed_count}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardBanner>
                        <span>PRAYER &amp; CARE</span>
                        <HeartHandshake className="h-3.5 w-3.5 text-[#4F46E5]" />
                    </CardBanner>
                    <CardContent className="pt-4">
                        <div className="font-heading text-2xl font-bold text-[#4338CA]">
                            {feedbackData.summary.prayer_care_count}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Event Feedback List */}
            {feedbackData.items.length === 0 ? (
                <EmptyState
                    tag="BELUM ADA FEEDBACK"
                    title="Belum ada masukan anonim untuk acara ini"
                    description="Bagikan PIN 4-digit di atas kepada peserta setelah acara berlangsung untuk mulai menerima feedback."
                />
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {feedbackData.items.map((item) => (
                        <Card key={item.id} className="flex flex-col justify-between">
                            <div>
                                <CardBanner>
                                    <span className="font-mono text-[11px] text-[#475569]">
                                        {item.category_label}
                                    </span>
                                    <div className="flex items-center gap-1.5">
                                        {item.needs_prayer_care && (
                                            <Badge variant="indigo">Prayer &amp; Care</Badge>
                                        )}
                                        <Badge variant={item.is_reviewed ? 'success' : 'warning'}>
                                            {item.is_reviewed ? 'Sudah Dievaluasi' : 'Belum Dibahas'}
                                        </Badge>
                                    </div>
                                </CardBanner>

                                <CardContent className="space-y-3 pt-4">
                                    <div className="flex items-center gap-1">
                                        {Array.from({ length: 5 }).map((_, idx) => (
                                            <Star
                                                key={idx}
                                                className={`h-4 w-4 ${
                                                    idx < item.rating
                                                        ? 'fill-[#4F46E5] text-[#4F46E5]'
                                                        : 'text-[#CBD5E1]'
                                                }`}
                                            />
                                        ))}
                                        <span className="ml-1.5 font-mono text-xs text-[#64748B]">
                                            {item.rating}/5
                                        </span>
                                    </div>

                                    <p className="text-sm leading-relaxed text-[#1E293B]">
                                        {item.message}
                                    </p>

                                    {item.needs_prayer_care && (item.contact_name || item.contact_info) && (
                                        <div className="rounded-md border border-[#C7D2FE] bg-[#EEF2FF]/60 p-2.5 text-xs text-[#312E81]">
                                            <span className="font-semibold">Kontak Doa: </span>
                                            <span>{item.contact_name ?? 'Anonim'}</span>
                                            {item.contact_info && <span> · {item.contact_info}</span>}
                                        </div>
                                    )}
                                </CardContent>
                            </div>

                            <CardFooter className="justify-between">
                                <span className="font-mono text-[11px] text-[#64748B]">
                                    {item.created_at_formatted}
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={togglingId === item.id}
                                    onClick={() => handleToggleReview(item.id)}
                                >
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    <span>
                                        {item.is_reviewed ? 'Tandai Belum Dibahas' : 'Tandai Dievaluasi'}
                                    </span>
                                </Button>
                            </CardFooter>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}
