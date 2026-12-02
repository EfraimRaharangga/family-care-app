/**
 * Purpose: Unified 4-Tab Event Detail Hub (`/events/{id}`).
 * Domain Context:
 *   - Tab 1 (All Authenticated): Detail, Poster, Hybrid WhatsApp Smart Share, Highlight Gallery
 *     (max 4 photos + lightbox), and Google Drive archive button (when `completed`).
 *   - Tab 2 (`Brain` & `Hands & Feet`): Absensi Kehadiran + Quick-Add Walk-in Participant.
 *   - Tab 3 (`Vital` Only): PIN 4-Digit & Hasil Feedback Anonim.
 *   - Tab 4 (`Brain` & `Hands & Feet`): Kelola Acara, Poster, Highlight Photos & Hapus.
 * Key Dependencies: @inertiajs/react, @/layouts/AuthenticatedLayout, Partials/*
 */
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    Download,
    ExternalLink,
    FolderOpen,
    Image as ImageIcon,
    KeyRound,
    MapPin,
    Settings,
    Share2,
    Sparkles,
} from 'lucide-react';
import * as React from 'react';

import { PageHeader } from '@/components/shared/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBanner, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { AttendanceTab } from '@/pages/Events/Partials/AttendanceTab';
import { FeedbackTab } from '@/pages/Events/Partials/FeedbackTab';
import { ManageEventTab } from '@/pages/Events/Partials/ManageEventTab';
import type {
    AttendanceMemberItem,
    AttendanceSummaryCounts,
    EventDetailItem,
    EventFeedbackTabPayload,
    EventPhotoItem,
    EventTypeItem,
} from '@/types';

export type EventHubTabKey = 'detail' | 'attendance' | 'feedback' | 'manage';

export interface EventShowProps {
    cellName: string;
    event: EventDetailItem;
    activeTab: EventHubTabKey;
    permissions: {
        is_vital: boolean;
        can_manage_events: boolean;
    };
    attendanceMembers: AttendanceMemberItem[];
    attendanceSummary: AttendanceSummaryCounts;
    feedbackData: EventFeedbackTabPayload | null;
    eventTypes: EventTypeItem[];
    maxHighlightPhotos: number;
    flashStatus?: string | null;
}

export default function EventShow({
    cellName = 'FC',
    event,
    activeTab: initialTab = 'detail',
    permissions,
    attendanceMembers = [],
    attendanceSummary,
    feedbackData,
    eventTypes = [],
    maxHighlightPhotos = 4,
    flashStatus,
}: EventShowProps): React.ReactElement {
    const isVital = permissions?.is_vital ?? false;
    const canManageEvents = permissions?.can_manage_events ?? false;

    const [currentTab, setCurrentTab] = React.useState<EventHubTabKey>(initialTab);
    const [shareNotice, setShareNotice] = React.useState<string | null>(null);
    const [sharing, setSharing] = React.useState<boolean>(false);
    const [lightboxPhoto, setLightboxPhoto] = React.useState<EventPhotoItem | null>(null);

    React.useEffect(() => {
        setCurrentTab(initialTab);
    }, [initialTab]);

    const switchTab = (tab: EventHubTabKey): void => {
        setCurrentTab(tab);
        router.get(
            route('events.show', event.id),
            { tab: tab === 'detail' ? undefined : tab },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const buildWhatsappAnnouncement = (): string => {
        const lines = [
            `Shalom teman-teman *${cellName}*!`,
            '',
            `Yuk hadir di *${event.title}*`,
            `Jenis: ${event.event_type_name}`,
            `Waktu: ${event.event_date_formatted}`,
            event.location ? `Lokasi: ${event.location}` : null,
            event.description ? `\n${event.description}` : null,
            '',
            `Info lengkap acara: ${event.share_url}`,
        ].filter((line): line is string => line !== null);

        return lines.join('\n');
    };

    /**
     * Hybrid Smart Share:
     * - Mobile browsers supporting `navigator.canShare({ files })`: shares poster File + Indonesian text natively.
     * - Desktop fallback: copies announcement text, triggers poster download (if available), opens `wa.me`,
     *   and displays an Indonesian guide toast.
     */
    const handleShareToWhatsapp = async (): Promise<void> => {
        setSharing(true);
        setShareNotice(null);
        const announcementText = buildWhatsappAnnouncement();

        try {
            if (event.poster_url && typeof navigator !== 'undefined' && 'share' in navigator) {
                try {
                    const response = await fetch(event.poster_url);
                    const blob = await response.blob();
                    const file = new File([blob], `poster-acara-${event.id}.jpg`, {
                        type: blob.type || 'image/jpeg',
                    });

                    if (
                        typeof navigator.canShare === 'function' &&
                        navigator.canShare({ files: [file] })
                    ) {
                        await navigator.share({
                            title: event.title,
                            text: announcementText,
                            files: [file],
                        });
                        setShareNotice('Poster dan detail acara berhasil dibagikan.');
                        return;
                    }
                } catch {
                    // Fall through to desktop WhatsApp share flow
                }
            }

            // Desktop / Fallback Flow
            if (typeof navigator !== 'undefined' && navigator.clipboard) {
                try {
                    await navigator.clipboard.writeText(announcementText);
                } catch {
                    // Ignore clipboard permission denial
                }
            }

            if (event.poster_url) {
                const anchor = document.createElement('a');
                anchor.href = event.poster_url;
                anchor.download = `poster-acara-${event.id}.jpg`;
                document.body.appendChild(anchor);
                anchor.click();
                document.body.removeChild(anchor);
            }

            const waUrl = `https://wa.me/?text=${encodeURIComponent(announcementText)}`;
            window.open(waUrl, '_blank', 'noopener,noreferrer');

            setShareNotice(
                event.poster_url
                    ? 'Teks undangan telah disalin ke clipboard dan poster sedang diunduh. Silakan tempel teks lalu lampirkan file poster di WhatsApp.'
                    : 'Teks undangan telah disalin ke clipboard dan WhatsApp dibuka. Silakan kirim ke grup komsel.',
            );
        } finally {
            setSharing(false);
        }
    };

    const allTabs: Array<{ key: EventHubTabKey; label: string; icon: React.ReactNode; visible: boolean }> = [
        {
            key: 'detail',
            label: 'Detail, Poster & Bagikan',
            icon: <Sparkles className="h-3.5 w-3.5" />,
            visible: true,
        },
        {
            key: 'attendance',
            label: 'Absensi Kehadiran',
            icon: <ClipboardCheck className="h-3.5 w-3.5" />,
            visible: canManageEvents,
        },
        {
            key: 'feedback',
            label: 'PIN & Hasil Feedback',
            icon: <KeyRound className="h-3.5 w-3.5" />,
            visible: isVital,
        },
        {
            key: 'manage',
            label: 'Kelola Acara',
            icon: <Settings className="h-3.5 w-3.5" />,
            visible: canManageEvents,
        },
    ];

    const tabs = allTabs.filter((t) => t.visible);

    const statusBadge =
        event.status === 'draft' ? (
            <Badge variant="warning">{event.status_label}</Badge>
        ) : event.status === 'published' ? (
            <Badge variant="indigo">{event.status_label}</Badge>
        ) : (
            <Badge variant="success">{event.status_label}</Badge>
        );

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title={event.title}>
                <meta property="og:title" content={`${event.title} — ${cellName}`} />
                <meta
                    property="og:description"
                    content={event.description ?? `${event.event_type_name} · ${event.event_date_formatted}`}
                />
                {event.poster_url && <meta property="og:image" content={event.poster_url} />}
            </Head>

            <div className="space-y-6">
                <div>
                    <Link
                        href={route('events.index')}
                        className="mb-3 inline-flex items-center gap-1.5 font-mono text-xs text-[#64748B] transition-colors hover:text-[#0F172A]"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Daftar Acara</span>
                    </Link>

                    <PageHeader
                        title={event.title}
                        description={`${event.event_type_name} · ${event.event_date_formatted}`}
                        actions={
                            <div className="flex items-center gap-2">
                                <Badge variant="secondary">{event.event_type_name}</Badge>
                                {statusBadge}
                            </div>
                        }
                    />
                </div>

                {flashStatus && (
                    <div className="flex items-center gap-2 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857]">
                        <CheckCircle2 className="h-4 w-4 shrink-0" />
                        <span className="font-medium">{flashStatus}</span>
                    </div>
                )}

                {shareNotice && (
                    <div className="flex items-center gap-2 rounded-lg border border-[#C7D2FE] bg-[#EEF2FF] px-4 py-3 text-sm text-[#312E81]">
                        <Share2 className="h-4 w-4 shrink-0 text-[#4F46E5]" />
                        <span>{shareNotice}</span>
                    </div>
                )}

                {/* Unified Event Hub Tabs */}
                <div className="flex flex-wrap gap-2 border-b border-[#E2E8F0] pb-3">
                    {tabs.map((tab) => {
                        const isActive = currentTab === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => switchTab(tab.key)}
                                className={`inline-flex items-center gap-2 rounded-md border px-3.5 py-2 text-xs font-medium transition-colors ${
                                    isActive
                                        ? 'border-[#C7D2FE] bg-[#EEF2FF] text-[#4338CA]'
                                        : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-[#F8FAFC]'
                                }`}
                            >
                                {tab.icon}
                                <span>{tab.label}</span>
                            </button>
                        );
                    })}
                </div>

                {/* TAB 1: DETAIL, POSTER & SHARE */}
                {currentTab === 'detail' && (
                    <div className="space-y-6">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {/* Poster Preview */}
                            <Card className="overflow-hidden lg:col-span-5">
                                <CardBanner>
                                    <span>POSTER ACARA</span>
                                    {event.poster_url && (
                                        <a
                                            href={event.poster_url}
                                            download={`poster-${event.id}.jpg`}
                                            className="inline-flex items-center gap-1 font-mono text-[11px] text-[#4F46E5] hover:underline"
                                        >
                                            <Download className="h-3 w-3" />
                                            <span>Unduh</span>
                                        </a>
                                    )}
                                </CardBanner>
                                {event.poster_url ? (
                                    <div className="bg-[#F8FAFC] p-3">
                                        <img
                                            src={event.poster_url}
                                            alt={`Poster ${event.title}`}
                                            className="mx-auto max-h-[520px] w-full rounded-md border border-[#E2E8F0] object-contain"
                                        />
                                    </div>
                                ) : (
                                    <div className="flex min-h-72 flex-col items-center justify-center bg-[#F8FAFC] p-6 text-center">
                                        <ImageIcon className="mb-2 h-8 w-8 text-[#CBD5E1]" />
                                        <p className="text-sm font-medium text-[#475569]">
                                            Belum ada poster diunggah
                                        </p>
                                        <p className="mt-1 text-xs text-[#64748B]">
                                            Pengurus dapat mengunggah poster di tab Kelola Acara.
                                        </p>
                                    </div>
                                )}
                            </Card>

                            {/* Event Info & Share */}
                            <Card className="flex flex-col justify-between lg:col-span-7">
                                <div>
                                    <CardBanner>
                                        <span>INFORMASI &amp; UNDANGAN ACARA</span>
                                        <span className="font-mono text-[11px] text-[#64748B]">
                                            {event.duration_minutes} MENIT
                                        </span>
                                    </CardBanner>
                                    <CardContent className="space-y-5 pt-5">
                                        <div>
                                            <h2 className="font-heading text-xl font-bold text-[#0F172A]">
                                                {event.title}
                                            </h2>
                                            <div className="mt-3 grid grid-cols-1 gap-2.5 text-sm text-[#475569] sm:grid-cols-2">
                                                <div className="flex items-center gap-2">
                                                    <CalendarDays className="h-4 w-4 shrink-0 text-[#4F46E5]" />
                                                    <span>{event.event_date_formatted}</span>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <Clock className="h-4 w-4 shrink-0 text-[#4F46E5]" />
                                                    <span>Durasi {event.duration_minutes} menit</span>
                                                </div>
                                                <div className="flex items-center gap-2 sm:col-span-2">
                                                    <MapPin className="h-4 w-4 shrink-0 text-[#4F46E5]" />
                                                    <span>{event.location ?? 'Basecamp History Maker'}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                                            <h3 className="mb-1.5 font-mono text-[11px] font-semibold tracking-wide text-[#64748B] uppercase">
                                                Deskripsi Acara
                                            </h3>
                                            <p className="text-sm leading-relaxed whitespace-pre-line text-[#334155]">
                                                {event.description ??
                                                    'Belum ada deskripsi tambahan untuk pertemuan ini.'}
                                            </p>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-3 pt-1">
                                            <Button
                                                type="button"
                                                disabled={sharing}
                                                onClick={handleShareToWhatsapp}
                                            >
                                                <Share2 className="h-4 w-4" />
                                                <span>
                                                    {sharing ? 'Menyiapkan...' : 'Bagikan ke WhatsApp'}
                                                </span>
                                            </Button>

                                            {event.status === 'completed' && event.gdrive_archive_url && (
                                                <a
                                                    href={event.gdrive_archive_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <Button type="button" variant="outline">
                                                        <FolderOpen className="h-4 w-4 text-[#4F46E5]" />
                                                        <span>Buka Dokumentasi Lengkap (Google Drive)</span>
                                                        <ExternalLink className="h-3.5 w-3.5" />
                                                    </Button>
                                                </a>
                                            )}
                                        </div>
                                    </CardContent>
                                </div>
                            </Card>
                        </div>

                        {/* Highlight Gallery for Completed Events */}
                        {event.status === 'completed' && (
                            <Card>
                                <CardBanner>
                                    <span className="inline-flex items-center gap-1.5">
                                        <ImageIcon className="h-3.5 w-3.5 text-[#4F46E5]" />
                                        <span>GALERI HIGHLIGHT ACARA</span>
                                    </span>
                                    <Badge variant="secondary">{event.photos.length} FOTO</Badge>
                                </CardBanner>
                                <CardContent className="pt-5">
                                    {event.photos.length === 0 ? (
                                        <p className="text-sm text-[#64748B]">
                                            Belum ada foto highlight yang diunggah untuk arsip acara ini.
                                        </p>
                                    ) : (
                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                            {event.photos.map((photo) => (
                                                <button
                                                    key={photo.id}
                                                    type="button"
                                                    onClick={() => setLightboxPhoto(photo)}
                                                    className="group overflow-hidden rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] text-left transition-all hover:border-[#CBD5E1] hover:shadow-sm"
                                                >
                                                    <img
                                                        src={photo.url}
                                                        alt={photo.caption ?? event.title}
                                                        className="aspect-[4/3] w-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                                                    />
                                                    {photo.caption && (
                                                        <p className="truncate px-3 py-2 text-xs text-[#475569]">
                                                            {photo.caption}
                                                        </p>
                                                    )}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                )}

                {/* TAB 2: ABSENSI KEHADIRAN */}
                {currentTab === 'attendance' && canManageEvents && (
                    <AttendanceTab
                        eventId={event.id}
                        members={attendanceMembers}
                        summary={attendanceSummary}
                    />
                )}

                {/* TAB 3: PIN & HASIL FEEDBACK */}
                {currentTab === 'feedback' && isVital && feedbackData && (
                    <FeedbackTab
                        eventId={event.id}
                        eventTitle={event.title}
                        feedbackData={feedbackData}
                    />
                )}

                {/* TAB 4: KELOLA ACARA */}
                {currentTab === 'manage' && canManageEvents && (
                    <ManageEventTab
                        event={event}
                        eventTypes={eventTypes}
                        maxHighlightPhotos={maxHighlightPhotos}
                    />
                )}
            </div>

            {/* Lightbox Preview Modal */}
            <Dialog open={lightboxPhoto !== null} onOpenChange={(open) => !open && setLightboxPhoto(null)}>
                <DialogContent className="max-w-3xl bg-white p-4">
                    <DialogTitle className="text-sm font-semibold text-[#0F172A]">
                        {lightboxPhoto?.caption ?? event.title}
                    </DialogTitle>
                    {lightboxPhoto && (
                        <img
                            src={lightboxPhoto.url}
                            alt={lightboxPhoto.caption ?? event.title}
                            className="max-h-[75vh] w-full rounded-md object-contain"
                        />
                    )}
                </DialogContent>
            </Dialog>
        </AuthenticatedLayout>
    );
}
