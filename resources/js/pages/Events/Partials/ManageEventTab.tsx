/**
 * Purpose: Tab 4 ("Kelola Acara") for Event Hub Detail (`/events/{id}?tab=manage`).
 * Domain Context: Accessible strictly to `Brain` and `Hands & Feet`. Allows editing event metadata,
 *                 transitioning status (`draft` -> `published` -> `completed`), uploading/replacing poster
 *                 (< 300KB), managing up to 4 highlight photos (< 300KB each), setting Google Drive
 *                 archive URL, and deleting the event.
 * Key Dependencies: @inertiajs/react, lucide-react
 */
import { router, useForm } from '@inertiajs/react';
import {
    ImagePlus,
    Save,
    Trash2,
    Upload,
} from 'lucide-react';
import * as React from 'react';

import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBanner, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import type { EventDetailItem, EventStatusValue, EventTypeItem } from '@/types';

export interface ManageEventTabProps {
    event: EventDetailItem;
    eventTypes: EventTypeItem[];
    maxHighlightPhotos: number;
}

type UpdateEventFormData = {
    title: string;
    event_type_id: string;
    status: EventStatusValue;
    scheduled_at: string;
    duration_minutes: number;
    location: string;
    description: string;
    gdrive_archive_url: string;
    poster: File | null;
    remove_poster: boolean;
};

export function ManageEventTab({
    event,
    eventTypes = [],
    maxHighlightPhotos = 4,
}: ManageEventTabProps): React.ReactElement {
    const [isDeleteModalOpen, setIsDeleteModalOpen] = React.useState<boolean>(false);
    const [deletingEvent, setDeletingEvent] = React.useState<boolean>(false);
    const [deletingPhotoId, setDeletingPhotoId] = React.useState<number | null>(null);

    const editForm = useForm<UpdateEventFormData>({
        title: event.title,
        event_type_id: event.event_type_id ? String(event.event_type_id) : '',
        status: event.status,
        scheduled_at: event.scheduled_at_input,
        duration_minutes: event.duration_minutes,
        location: event.location ?? '',
        description: event.description ?? '',
        gdrive_archive_url: event.gdrive_archive_url ?? '',
        poster: null,
        remove_poster: false,
    });

    const photosForm = useForm<{ photos: File[] }>({
        photos: [],
    });

    const remainingPhotoSlots = Math.max(0, maxHighlightPhotos - event.photos.length);

    const handleUpdateEvent = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        editForm.post(route('events.update.post', event.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editForm.setData('poster', null);
                editForm.setData('remove_poster', false);
            },
        });
    };

    const handleUploadPhotos = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        if (photosForm.data.photos.length === 0) {
            return;
        }
        photosForm.post(route('events.photos.store', event.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                photosForm.reset('photos');
            },
        });
    };

    const handleDeletePhoto = (photoId: number): void => {
        setDeletingPhotoId(photoId);
        router.delete(route('events.photos.destroy', { event: event.id, photo: photoId }), {
            preserveScroll: true,
            onFinish: () => setDeletingPhotoId(null),
        });
    };

    const handleDeleteEvent = (): void => {
        setDeletingEvent(true);
        router.delete(route('events.destroy', event.id), {
            onFinish: () => setDeletingEvent(false),
        });
    };

    return (
        <div className="space-y-6">
            {/* Edit Event Metadata & Poster */}
            <Card>
                <CardBanner>
                    <span>PENGATURAN ACARA, STATUS &amp; POSTER</span>
                    <Badge variant="indigo">BRAIN &amp; HANDS &amp; FEET</Badge>
                </CardBanner>
                <CardContent className="pt-5">
                    <form onSubmit={handleUpdateEvent} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="manage-title">Judul Acara</Label>
                            <Input
                                id="manage-title"
                                required
                                value={editForm.data.title}
                                onChange={(e) => editForm.setData('title', e.target.value)}
                            />
                            <InputError message={editForm.errors.title} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="manage-type">Jenis Acara</Label>
                                <select
                                    id="manage-type"
                                    required
                                    value={editForm.data.event_type_id}
                                    onChange={(e) => editForm.setData('event_type_id', e.target.value)}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    {eventTypes.map((t) => (
                                        <option key={t.id} value={String(t.id)}>
                                            {t.name} {!t.is_active ? '(Nonaktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={editForm.errors.event_type_id} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="manage-status">Status Acara</Label>
                                <select
                                    id="manage-status"
                                    value={editForm.data.status}
                                    onChange={(e) =>
                                        editForm.setData('status', e.target.value as EventStatusValue)
                                    }
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="draft">Draf (Khusus Vital)</option>
                                    <option value="published">Dipublikasikan (Terbuka untuk Part)</option>
                                    <option value="completed">Selesai (Tampilkan Arsip &amp; Galeri)</option>
                                </select>
                                <InputError message={editForm.errors.status} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="manage-duration">Durasi (Menit)</Label>
                                <Input
                                    id="manage-duration"
                                    type="number"
                                    min={15}
                                    max={720}
                                    value={editForm.data.duration_minutes}
                                    onChange={(e) =>
                                        editForm.setData('duration_minutes', Number(e.target.value) || 90)
                                    }
                                />
                                <InputError message={editForm.errors.duration_minutes} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="manage-scheduled">Tanggal &amp; Waktu</Label>
                                <Input
                                    id="manage-scheduled"
                                    type="datetime-local"
                                    required
                                    value={editForm.data.scheduled_at}
                                    onChange={(e) => editForm.setData('scheduled_at', e.target.value)}
                                />
                                <InputError message={editForm.errors.scheduled_at} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="manage-location">Lokasi</Label>
                                <Input
                                    id="manage-location"
                                    value={editForm.data.location}
                                    onChange={(e) => editForm.setData('location', e.target.value)}
                                    placeholder="Basecamp History Maker"
                                />
                                <InputError message={editForm.errors.location} />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="manage-description">Deskripsi Acara</Label>
                            <textarea
                                id="manage-description"
                                rows={3}
                                value={editForm.data.description}
                                onChange={(e) => editForm.setData('description', e.target.value)}
                                className="w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                            />
                            <InputError message={editForm.errors.description} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="manage-gdrive">Tautan Dokumentasi Lengkap (Google Drive)</Label>
                            <Input
                                id="manage-gdrive"
                                type="url"
                                value={editForm.data.gdrive_archive_url}
                                onChange={(e) => editForm.setData('gdrive_archive_url', e.target.value)}
                                placeholder="https://drive.google.com/drive/folders/..."
                            />
                            <InputError message={editForm.errors.gdrive_archive_url} />
                        </div>

                        <div className="space-y-2 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                            <Label htmlFor="manage-poster">Poster Acara (Kompresi otomatis &lt; 300KB)</Label>
                            <Input
                                id="manage-poster"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(e) => editForm.setData('poster', e.target.files?.[0] ?? null)}
                            />
                            <InputError message={editForm.errors.poster} />

                            {event.poster_url && (
                                <div className="flex items-center justify-between pt-2">
                                    <a
                                        href={event.poster_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-mono text-xs text-[#4F46E5] underline"
                                    >
                                        Lihat Poster Saat Ini
                                    </a>
                                    <label className="flex cursor-pointer items-center gap-2 text-xs text-[#E11D48]">
                                        <Checkbox
                                            checked={editForm.data.remove_poster}
                                            onCheckedChange={(checked) =>
                                                editForm.setData('remove_poster', Boolean(checked))
                                            }
                                        />
                                        <span>Hapus poster saat ini</span>
                                    </label>
                                </div>
                            )}
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={editForm.processing}>
                                <Save className="h-4 w-4" />
                                <span>{editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Acara'}</span>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            {/* Highlight Photos Management (Max 4) */}
            <Card>
                <CardBanner>
                    <span className="inline-flex items-center gap-1.5">
                        <ImagePlus className="h-3.5 w-3.5 text-[#64748B]" />
                        <span>GALERI HIGHLIGHT ACARA (MAKSIMAL {maxHighlightPhotos} FOTO)</span>
                    </span>
                    <Badge variant="secondary">
                        {event.photos.length} / {maxHighlightPhotos} FOTO
                    </Badge>
                </CardBanner>
                <CardContent className="space-y-4 pt-5">
                    {event.photos.length > 0 && (
                        <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            {event.photos.map((photo) => (
                                <div
                                    key={photo.id}
                                    className="overflow-hidden rounded-lg border border-[#E2E8F0] bg-[#F8FAFC]"
                                >
                                    <img
                                        src={photo.url}
                                        alt={photo.caption ?? 'Highlight Acara'}
                                        className="aspect-[4/3] w-full object-cover"
                                    />
                                    <div className="flex items-center justify-between p-2">
                                        <span className="truncate text-[11px] text-[#64748B]">
                                            {photo.caption ?? `Foto #${photo.sort_order}`}
                                        </span>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            disabled={deletingPhotoId === photo.id}
                                            onClick={() => handleDeletePhoto(photo.id)}
                                            className="h-7 w-7 p-0 text-[#E11D48] hover:bg-[#FFF1F2]"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}

                    {remainingPhotoSlots > 0 ? (
                        <form onSubmit={handleUploadPhotos} className="space-y-3 rounded-lg border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-4">
                            <Label htmlFor="highlight-photos">
                                Unggah Foto Highlight (Sisa kuota: {remainingPhotoSlots} foto · otomatis dikompresi &lt; 300KB)
                            </Label>
                            <Input
                                id="highlight-photos"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(e) => {
                                    const files = e.target.files ? Array.from(e.target.files).slice(0, remainingPhotoSlots) : [];
                                    photosForm.setData('photos', files);
                                }}
                            />
                            <InputError message={photosForm.errors.photos} />
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={photosForm.processing || photosForm.data.photos.length === 0}
                                >
                                    <Upload className="h-3.5 w-3.5" />
                                    <span>{photosForm.processing ? 'Mengunggah...' : 'Unggah Foto Highlight'}</span>
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <p className="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs text-[#64748B]">
                            Kuota maksimal 4 foto highlight telah tercapai. Hapus salah satu foto jika ingin mengganti.
                        </p>
                    )}
                </CardContent>
            </Card>

            {/* Danger Zone */}
            <Card className="border-[#FECDD3]">
                <CardBanner className="border-[#FECDD3] bg-[#FFF1F2]/60 text-[#9F1239]">
                    <span>HAPUS ACARA</span>
                </CardBanner>
                <CardContent className="flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs text-[#64748B]">
                        Menghapus acara akan menghapus poster, galeri foto, catatan absensi, dan feedback yang terkait secara permanen.
                    </p>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        onClick={() => setIsDeleteModalOpen(true)}
                    >
                        <Trash2 className="h-3.5 w-3.5" />
                        <span>Hapus Acara</span>
                    </Button>
                </CardContent>
            </Card>

            <Dialog open={isDeleteModalOpen} onOpenChange={setIsDeleteModalOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Hapus Acara</DialogTitle>
                        <DialogDescription>
                            Apakah Anda yakin ingin menghapus <strong>{event.title}</strong>? Tindakan ini tidak dapat dibatalkan.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setIsDeleteModalOpen(false)}>
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deletingEvent}
                            onClick={handleDeleteEvent}
                        >
                            {deletingEvent ? 'Menghapus...' : 'Ya, Hapus Permanen'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
