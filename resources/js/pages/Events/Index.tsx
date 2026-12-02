/**
 * Purpose: Unified Event Hub Index Page (`/events`).
 * Domain Context: Displays events split into "Acara Akan Datang" (`published` + `draft` badge for Vital)
 *                 and "Arsip Acara Selesai" (`completed`), filterable by dynamic Event Type.
 *                 Grants `Brain` & `Hands & Feet` modals to create events and manage dynamic Event Types.
 * Key Dependencies: @inertiajs/react, @/layouts/AuthenticatedLayout, lucide-react
 */
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    CalendarDays,
    CalendarPlus,
    CheckCircle2,
    Clock,
    Filter,
    FolderOpen,
    Image as ImageIcon,
    MapPin,
    Power,
    Search,
    Settings2,
    Star,
    Users,
} from 'lucide-react';
import * as React from 'react';

import InputError from '@/components/input-error';
import { EmptyState } from '@/components/shared/EmptyState';
import { PageHeader } from '@/components/shared/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBanner,
    CardContent,
    CardFooter,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type {
    EventHubFilters,
    EventHubListItem,
    EventStatusValue,
    EventTypeItem,
} from '@/types';

export interface EventsIndexProps {
    cellName: string;
    upcomingEvents: EventHubListItem[];
    completedEvents: EventHubListItem[];
    activeEventTypes: EventTypeItem[];
    allEventTypes: EventTypeItem[];
    permissions: {
        is_vital: boolean;
        can_manage_events: boolean;
    };
    filters: EventHubFilters;
    flashStatus?: string | null;
}

type CreateEventFormData = {
    title: string;
    event_type_id: string;
    status: EventStatusValue;
    scheduled_at: string;
    duration_minutes: number;
    location: string;
    description: string;
    poster: File | null;
};

/**
 * Unified Event Hub Index adhering strictly to Calm Editorial Neutral.
 */
export default function EventsIndex({
    cellName = 'FC',
    upcomingEvents = [],
    completedEvents = [],
    activeEventTypes = [],
    allEventTypes = [],
    permissions,
    filters,
    flashStatus,
}: EventsIndexProps): React.ReactElement {
    const isVital = permissions?.is_vital ?? false;
    const canManageEvents = permissions?.can_manage_events ?? false;

    const defaultScheduledAt = React.useMemo(() => {
        const now = new Date();
        now.setHours(19, 0, 0, 0);
        const pad = (n: number): string => String(n).padStart(2, '0');
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T19:00`;
    }, []);

    const [searchInput, setSearchInput] = React.useState<string>(filters?.search ?? '');
    const [isCreateModalOpen, setIsCreateModalOpen] = React.useState<boolean>(false);
    const [isTypesModalOpen, setIsTypesModalOpen] = React.useState<boolean>(false);
    const [togglingTypeId, setTogglingTypeId] = React.useState<number | null>(null);

    const createForm = useForm<CreateEventFormData>({
        title: '',
        event_type_id: activeEventTypes[0]?.id ? String(activeEventTypes[0].id) : '',
        status: 'published',
        scheduled_at: defaultScheduledAt,
        duration_minutes: 90,
        location: 'Basecamp History Maker',
        description: '',
        poster: null,
    });

    const newTypeForm = useForm<{ name: string }>({
        name: '',
    });

    const applyFilters = (overrides: Partial<EventHubFilters>): void => {
        const next: EventHubFilters = {
            event_type_id: overrides.event_type_id ?? filters?.event_type_id ?? 'all',
            search: overrides.search !== undefined ? overrides.search : searchInput,
        };

        router.get(
            route('events.index'),
            {
                event_type_id: next.event_type_id === 'all' ? undefined : next.event_type_id,
                search: next.search.trim() !== '' ? next.search.trim() : undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleCreateEvent = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        createForm.post(route('events.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setIsCreateModalOpen(false);
                createForm.reset('title', 'description', 'poster');
            },
        });
    };

    const handleCreateEventType = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        newTypeForm.post(route('event-types.store'), {
            preserveScroll: true,
            onSuccess: () => {
                newTypeForm.reset();
            },
        });
    };

    const handleToggleEventType = (type: EventTypeItem): void => {
        setTogglingTypeId(type.id);
        router.patch(
            route('event-types.update', type.id),
            { is_active: !type.is_active },
            {
                preserveScroll: true,
                onFinish: () => setTogglingTypeId(null),
            },
        );
    };

    const renderStatusBadge = (status: EventStatusValue, label: string): React.ReactElement => {
        if (status === 'draft') {
            return <Badge variant="warning">{label}</Badge>;
        }
        if (status === 'published') {
            return <Badge variant="indigo">{label}</Badge>;
        }
        return <Badge variant="success">{label}</Badge>;
    };

    const renderEventCard = (event: EventHubListItem): React.ReactElement => (
        <Link key={event.id} href={route('events.show', event.id)} className="group block">
            <Card interactive className="flex h-full flex-col justify-between overflow-hidden">
                <div>
                    <CardBanner>
                        <span className="truncate font-mono text-[11px] font-medium text-[#475569]">
                            {event.event_type_name}
                        </span>
                        {renderStatusBadge(event.status, event.status_label)}
                    </CardBanner>

                    {event.poster_url ? (
                        <div className="aspect-[16/9] w-full overflow-hidden border-b border-[#F1F5F9] bg-[#F8FAFC]">
                            <img
                                src={event.poster_url}
                                alt={`Poster ${event.title}`}
                                className="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.02]"
                            />
                        </div>
                    ) : (
                        <div className="flex aspect-[16/9] w-full flex-col items-center justify-center border-b border-[#F1F5F9] bg-[#F8FAFC] px-4 text-center">
                            <ImageIcon className="mb-1.5 h-6 w-6 text-[#CBD5E1]" />
                            <span className="font-mono text-[11px] text-[#94A3B8]">
                                {event.event_type_name}
                            </span>
                        </div>
                    )}

                    <CardContent className="space-y-2.5 pt-4">
                        <h3 className="line-clamp-2 font-heading text-base font-semibold text-[#0F172A] group-hover:text-[#4F46E5]">
                            {event.title}
                        </h3>

                        {event.description && (
                            <p className="line-clamp-2 text-xs leading-relaxed text-[#64748B]">
                                {event.description}
                            </p>
                        )}

                        <div className="space-y-1 pt-1 text-xs text-[#475569]">
                            <div className="flex items-center gap-1.5">
                                <CalendarDays className="h-3.5 w-3.5 shrink-0 text-[#64748B]" />
                                <span>{event.event_date_formatted}</span>
                            </div>
                            {event.location && (
                                <div className="flex items-center gap-1.5">
                                    <MapPin className="h-3.5 w-3.5 shrink-0 text-[#64748B]" />
                                    <span className="truncate">{event.location}</span>
                                </div>
                            )}
                        </div>
                    </CardContent>
                </div>

                <CardFooter className="justify-between">
                    <div className="flex items-center gap-3 font-mono text-[11px] text-[#64748B]">
                        <span className="inline-flex items-center gap-1">
                            <Users className="h-3.5 w-3.5" />
                            <span>{event.present_count} hadir</span>
                        </span>
                        {event.photos_count > 0 && (
                            <span className="inline-flex items-center gap-1">
                                <ImageIcon className="h-3.5 w-3.5" />
                                <span>{event.photos_count} foto</span>
                            </span>
                        )}
                    </div>

                    {isVital && (
                        <div className="flex items-center gap-2 font-mono text-[11px]">
                            {event.average_rating !== null && (
                                <span className="inline-flex items-center gap-1 text-[#1E293B]">
                                    <Star className="h-3.5 w-3.5 fill-[#4F46E5] text-[#4F46E5]" />
                                    <span>{event.average_rating.toFixed(1)}</span>
                                </span>
                            )}
                            {event.is_pin_active && event.feedback_pin && (
                                <Badge variant="indigo">PIN {event.feedback_pin}</Badge>
                            )}
                        </div>
                    )}
                </CardFooter>
            </Card>
        </Link>
    );

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title="Pusat Acara" />

            <div className="space-y-8">
                <PageHeader
                    title="Pusat Acara & Dokumentasi"
                    description="Lihat jadwal acara komsel, bagikan poster ke WhatsApp, catat kehadiran, dan simpan arsip dokumentasi."
                    actions={
                        canManageEvents ? (
                            <div className="flex flex-wrap items-center gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setIsTypesModalOpen(true)}
                                >
                                    <Settings2 className="h-4 w-4" />
                                    <span>Jenis Acara</span>
                                </Button>
                                <Button type="button" onClick={() => setIsCreateModalOpen(true)}>
                                    <CalendarPlus className="h-4 w-4" />
                                    <span>Buat Acara Baru</span>
                                </Button>
                            </div>
                        ) : undefined
                    }
                />

                {flashStatus && (
                    <div className="flex items-center gap-2 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857]">
                        <CheckCircle2 className="h-4 w-4 shrink-0" />
                        <span className="font-medium">{flashStatus}</span>
                    </div>
                )}

                {/* Filter Bar */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Filter className="h-3.5 w-3.5 text-[#64748B]" />
                            <span>FILTER ACARA</span>
                        </span>
                        <span className="font-mono text-[11px] text-[#64748B]">
                            {upcomingEvents.length + completedEvents.length} ACARA DITEMUKAN
                        </span>
                    </CardBanner>
                    <CardContent className="pt-4 pb-4">
                        <div className="flex flex-col gap-3 md:flex-row md:items-end">
                            <div className="w-full md:w-64">
                                <Label htmlFor="event-type-filter" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    JENIS ACARA
                                </Label>
                                <select
                                    id="event-type-filter"
                                    value={filters?.event_type_id ?? 'all'}
                                    onChange={(e) => applyFilters({ event_type_id: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Jenis Acara</option>
                                    {allEventTypes.map((type) => (
                                        <option key={type.id} value={String(type.id)}>
                                            {type.name} {!type.is_active ? '(Nonaktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    applyFilters({ search: searchInput });
                                }}
                                className="flex flex-1 items-end gap-2"
                            >
                                <div className="flex-1">
                                    <Label htmlFor="event-search" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                        CARI JUDUL / LOKASI
                                    </Label>
                                    <div className="relative">
                                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-[#94A3B8]" />
                                        <Input
                                            id="event-search"
                                            value={searchInput}
                                            onChange={(e) => setSearchInput(e.target.value)}
                                            placeholder="Cari acara, topik, atau lokasi..."
                                            className="h-9 pl-8 text-xs"
                                        />
                                    </div>
                                </div>
                                <Button type="submit" variant="outline" size="sm" className="h-9">
                                    Cari
                                </Button>
                            </form>
                        </div>
                    </CardContent>
                </Card>

                {/* Section 1: Acara Akan Datang */}
                <section className="space-y-4">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <Clock className="h-4 w-4 text-[#4F46E5]" />
                            <h2 className="font-heading text-lg font-semibold text-[#0F172A]">
                                Acara Akan Datang
                            </h2>
                            <Badge variant="indigo">{upcomingEvents.length}</Badge>
                        </div>
                    </div>

                    {upcomingEvents.length === 0 ? (
                        <EmptyState
                            tag="JADWAL ACARA"
                            title="Belum ada acara mendatang"
                            description={
                                canManageEvents
                                    ? 'Buat acara baru agar anggota bisa melihat jadwal dan membagikan poster.'
                                    : 'Belum ada jadwal acara baru yang dipublikasikan oleh pengurus.'
                            }
                            action={
                                canManageEvents ? (
                                    <Button type="button" size="sm" onClick={() => setIsCreateModalOpen(true)}>
                                        <CalendarPlus className="h-4 w-4" />
                                        <span>Buat Acara Baru</span>
                                    </Button>
                                ) : undefined
                            }
                        />
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {upcomingEvents.map(renderEventCard)}
                        </div>
                    )}
                </section>

                {/* Section 2: Arsip Acara Selesai */}
                <section className="space-y-4">
                    <div className="flex items-center gap-2">
                        <Archive className="h-4 w-4 text-[#64748B]" />
                        <h2 className="font-heading text-lg font-semibold text-[#0F172A]">
                            Arsip Acara Selesai
                        </h2>
                        <Badge variant="secondary">{completedEvents.length}</Badge>
                    </div>

                    {completedEvents.length === 0 ? (
                        <EmptyState
                            tag="ARSIP ACARA"
                            title="Belum ada arsip acara selesai"
                            description="Acara yang telah ditandai selesai akan tampil di sini bersama galeri foto dan tautan dokumentasi."
                        />
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {completedEvents.map(renderEventCard)}
                        </div>
                    )}
                </section>
            </div>

            {/* Create Event Modal (`Brain` & `Hands & Feet`) */}
            <Dialog open={isCreateModalOpen} onOpenChange={setIsCreateModalOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Buat Acara Baru</DialogTitle>
                        <DialogDescription>
                            Tambahkan acara baru ke dalam kalender komsel. Poster yang diunggah otomatis dikompresi ke bawah 300KB.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleCreateEvent} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="create-title">Judul Acara</Label>
                            <Input
                                id="create-title"
                                required
                                value={createForm.data.title}
                                onChange={(e) => createForm.setData('title', e.target.value)}
                                placeholder="Contoh: FC Gathering #16: Walking in Grace"
                            />
                            <InputError message={createForm.errors.title} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="create-type">Jenis Acara</Label>
                                <select
                                    id="create-type"
                                    required
                                    value={createForm.data.event_type_id}
                                    onChange={(e) => createForm.setData('event_type_id', e.target.value)}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    {activeEventTypes.map((type) => (
                                        <option key={type.id} value={String(type.id)}>
                                            {type.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={createForm.errors.event_type_id} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="create-status">Status Awal</Label>
                                <select
                                    id="create-status"
                                    value={createForm.data.status}
                                    onChange={(e) =>
                                        createForm.setData('status', e.target.value as EventStatusValue)
                                    }
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="draft">Draf (Hanya Vital)</option>
                                    <option value="published">Dipublikasikan (Terbuka untuk Part)</option>
                                    <option value="completed">Selesai (Arsip)</option>
                                </select>
                                <InputError message={createForm.errors.status} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="create-scheduled">Tanggal & Waktu</Label>
                                <Input
                                    id="create-scheduled"
                                    type="datetime-local"
                                    required
                                    value={createForm.data.scheduled_at}
                                    onChange={(e) => createForm.setData('scheduled_at', e.target.value)}
                                />
                                <InputError message={createForm.errors.scheduled_at} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="create-duration">Durasi (Menit)</Label>
                                <Input
                                    id="create-duration"
                                    type="number"
                                    min={15}
                                    max={720}
                                    value={createForm.data.duration_minutes}
                                    onChange={(e) =>
                                        createForm.setData('duration_minutes', Number(e.target.value) || 90)
                                    }
                                />
                                <InputError message={createForm.errors.duration_minutes} />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="create-location">Lokasi</Label>
                            <Input
                                id="create-location"
                                value={createForm.data.location}
                                onChange={(e) => createForm.setData('location', e.target.value)}
                                placeholder="Basecamp History Maker"
                            />
                            <InputError message={createForm.errors.location} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="create-description">Deskripsi Singkat (Opsional)</Label>
                            <textarea
                                id="create-description"
                                rows={3}
                                value={createForm.data.description}
                                onChange={(e) => createForm.setData('description', e.target.value)}
                                placeholder="Ringkasan tema, dress code, atau catatan untuk jemaat..."
                                className="w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                            />
                            <InputError message={createForm.errors.description} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="create-poster">Poster Acara (Opsional, otomatis &lt; 300KB)</Label>
                            <Input
                                id="create-poster"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(e) =>
                                    createForm.setData('poster', e.target.files?.[0] ?? null)
                                }
                            />
                            <InputError message={createForm.errors.poster} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsCreateModalOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={createForm.processing}>
                                {createForm.processing ? 'Menyimpan...' : 'Simpan Acara'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Manage Dynamic Event Types Modal (`Brain` & `Hands & Feet`) */}
            <Dialog open={isTypesModalOpen} onOpenChange={setIsTypesModalOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Kelola Jenis Acara Dinamis</DialogTitle>
                        <DialogDescription>
                            Tambahkan jenis acara baru atau nonaktifkan sementara tanpa merusak arsip acara terdahulu.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleCreateEventType} className="flex gap-2">
                        <div className="flex-1">
                            <Input
                                value={newTypeForm.data.name}
                                onChange={(e) => newTypeForm.setData('name', e.target.value)}
                                placeholder="Nama jenis acara baru..."
                                required
                            />
                            <InputError message={newTypeForm.errors.name} />
                        </div>
                        <Button type="submit" disabled={newTypeForm.processing}>
                            Tambah
                        </Button>
                    </form>

                    <div className="max-h-72 space-y-2 overflow-y-auto pt-2">
                        {allEventTypes.map((type) => (
                            <div
                                key={type.id}
                                className="flex items-center justify-between rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2"
                            >
                                <div className="flex items-center gap-2">
                                    <span
                                        className={`text-sm font-medium ${
                                            type.is_active ? 'text-[#0F172A]' : 'text-[#94A3B8] line-through'
                                        }`}
                                    >
                                        {type.name}
                                    </span>
                                    <Badge variant={type.is_active ? 'success' : 'secondary'}>
                                        {type.is_active ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={togglingTypeId === type.id}
                                    onClick={() => handleToggleEventType(type)}
                                >
                                    <Power className="h-3.5 w-3.5" />
                                    <span>{type.is_active ? 'Nonaktifkan' : 'Aktifkan'}</span>
                                </Button>
                            </div>
                        ))}
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setIsTypesModalOpen(false)}>
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AuthenticatedLayout>
    );
}
