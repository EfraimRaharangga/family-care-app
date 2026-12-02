/**
 * Purpose: Tab 2 ("Absensi Kehadiran") for Event Hub Detail (`/events/{id}?tab=attendance`).
 * Domain Context: Accessible strictly to `Brain` and `Hands & Feet`. Provides fast mobile-friendly
 *                 attendance check-in grouped by `Vital`, `Part`, and `Participant`, instant search,
 *                 bulk marking, and a "+ Tambah Tamu Baru" walk-in Participant modal.
 * Key Dependencies: @inertiajs/react, @/components/shared/TierBadge, lucide-react
 */
import { useForm } from '@inertiajs/react';
import {
    Check,
    CheckCheck,
    Clock,
    Save,
    Search,
    UserPlus,
    Users,
    X,
} from 'lucide-react';
import * as React from 'react';

import InputError from '@/components/input-error';
import { TierBadge } from '@/components/shared/TierBadge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBanner, CardContent } from '@/components/ui/card';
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
import type {
    AttendanceMemberItem,
    AttendanceStatusValue,
    AttendanceSummaryCounts,
    UserTierValue,
} from '@/types';

export interface AttendanceTabProps {
    eventId: number;
    members: AttendanceMemberItem[];
    summary: AttendanceSummaryCounts;
}

export function AttendanceTab({
    eventId,
    members = [],
    summary,
}: AttendanceTabProps): React.ReactElement {
    const [searchQuery, setSearchQuery] = React.useState<string>('');
    const [statusMap, setStatusMap] = React.useState<Record<number, AttendanceStatusValue | null>>(() => {
        const initial: Record<number, AttendanceStatusValue | null> = {};
        for (const m of members) {
            initial[m.user_id] = m.status;
        }
        return initial;
    });
    const [isDirty, setIsDirty] = React.useState<boolean>(false);
    const [isGuestModalOpen, setIsGuestModalOpen] = React.useState<boolean>(false);

    React.useEffect(() => {
        const updated: Record<number, AttendanceStatusValue | null> = {};
        for (const m of members) {
            updated[m.user_id] = m.status;
        }
        setStatusMap(updated);
        setIsDirty(false);
    }, [members]);

    const saveForm = useForm<{ records: Array<{ user_id: number; status: AttendanceStatusValue }> }>({
        records: [],
    });

    const guestForm = useForm<{ name: string; phone: string; mark_present: boolean }>({
        name: '',
        phone: '',
        mark_present: true,
    });

    const filteredMembers = React.useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        if (q === '') {
            return members;
        }
        return members.filter(
            (m) =>
                m.name.toLowerCase().includes(q) ||
                (m.phone ?? '').toLowerCase().includes(q) ||
                m.tier_label.toLowerCase().includes(q),
        );
    }, [members, searchQuery]);

    const groupedMembers = React.useMemo(() => {
        const groups: Array<{ tier: UserTierValue; title: string; items: AttendanceMemberItem[] }> = [
            { tier: 'vital', title: 'Vital (Pelayan Inti)', items: [] },
            { tier: 'part', title: 'Part (Anggota Komsel)', items: [] },
            { tier: 'participant', title: 'Participant (Tamu & Anggota Baru)', items: [] },
        ];
        for (const member of filteredMembers) {
            const group = groups.find((g) => g.tier === member.tier);
            if (group) {
                group.items.push(member);
            }
        }
        return groups.filter((g) => g.items.length > 0);
    }, [filteredMembers]);

    const setMemberStatus = (userId: number, status: AttendanceStatusValue): void => {
        setStatusMap((prev) => ({
            ...prev,
            [userId]: status,
        }));
        setIsDirty(true);
    };

    const markGroupPresent = (items: AttendanceMemberItem[]): void => {
        setStatusMap((prev) => {
            const next = { ...prev };
            for (const item of items) {
                next[item.user_id] = 'present';
            }
            return next;
        });
        setIsDirty(true);
    };

    const handleSaveAll = (): void => {
        const records: Array<{ user_id: number; status: AttendanceStatusValue }> = [];
        for (const m of members) {
            const chosen = statusMap[m.user_id];
            if (chosen !== null && chosen !== undefined) {
                records.push({ user_id: m.user_id, status: chosen });
            }
        }
        if (records.length === 0) {
            return;
        }
        saveForm.transform(() => ({ records }));
        saveForm.post(route('events.attendance.store', eventId), {
            preserveScroll: true,
            onSuccess: () => setIsDirty(false),
        });
    };

    const handleQuickAddGuest = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        guestForm.post(route('events.participants.quick', eventId), {
            preserveScroll: true,
            onSuccess: () => {
                setIsGuestModalOpen(false);
                guestForm.reset('name', 'phone');
            },
        });
    };

    const liveCounts = React.useMemo(() => {
        let present = 0;
        let absent = 0;
        let excused = 0;
        let unmarked = 0;
        for (const m of members) {
            const st = statusMap[m.user_id];
            if (st === 'present') present++;
            else if (st === 'absent') absent++;
            else if (st === 'excused') excused++;
            else unmarked++;
        }
        return { present, absent, excused, unmarked };
    }, [members, statusMap]);

    return (
        <div className="space-y-6">
            {/* Summary & Quick Toolbar */}
            <Card>
                <CardBanner>
                    <span className="inline-flex items-center gap-1.5">
                        <Users className="h-3.5 w-3.5 text-[#64748B]" />
                        <span>CHECKLIST KEHADIRAN ANGGOTA</span>
                    </span>
                    <div className="flex items-center gap-2 font-mono text-[11px]">
                        <Badge variant="success">Hadir: {liveCounts.present}</Badge>
                        <Badge variant="destructive">Absen: {liveCounts.absent}</Badge>
                        <Badge variant="warning">Izin: {liveCounts.excused}</Badge>
                        {summary.unmarked > 0 && liveCounts.unmarked > 0 && (
                            <Badge variant="secondary">Belum Dicatat: {liveCounts.unmarked}</Badge>
                        )}
                    </div>
                </CardBanner>
                <CardContent className="pt-4 pb-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="relative flex-1 sm:max-w-sm">
                            <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-[#94A3B8]" />
                            <Input
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Cari nama atau nomor WA..."
                                className="h-9 pl-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setIsGuestModalOpen(true)}
                            >
                                <UserPlus className="h-3.5 w-3.5" />
                                <span>+ Tambah Tamu Baru</span>
                            </Button>

                            <Button
                                type="button"
                                size="sm"
                                disabled={saveForm.processing || !isDirty}
                                onClick={handleSaveAll}
                            >
                                <Save className="h-3.5 w-3.5" />
                                <span>{saveForm.processing ? 'Menyimpan...' : 'Simpan Absensi'}</span>
                            </Button>
                        </div>
                    </div>

                    {isDirty && (
                        <p className="mt-2 font-mono text-[11px] text-[#B45309]">
                            Ada perubahan absensi yang belum disimpan. Klik &quot;Simpan Absensi&quot; untuk merekam.
                        </p>
                    )}
                </CardContent>
            </Card>

            {/* Grouped Checklist */}
            {groupedMembers.map((group) => (
                <Card key={group.tier}>
                    <CardBanner>
                        <span className="font-semibold text-[#1E293B]">
                            {group.title} ({group.items.length})
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="h-7 px-2.5 text-[11px]"
                            onClick={() => markGroupPresent(group.items)}
                        >
                            <CheckCheck className="h-3.5 w-3.5 text-[#047857]" />
                            <span>Tandai Semua Hadir</span>
                        </Button>
                    </CardBanner>
                    <div className="divide-y divide-[#F1F5F9]">
                        {group.items.map((member) => {
                            const currentStatus = statusMap[member.user_id];
                            return (
                                <div
                                    key={member.user_id}
                                    className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0 space-y-0.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-medium text-[#0F172A]">{member.name}</span>
                                            <TierBadge tier={member.tier} className="px-2 py-0 text-[10px]" />
                                            {member.vital_organ_label && (
                                                <span className="font-mono text-[11px] text-[#64748B]">
                                                    {member.vital_organ_label}
                                                </span>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-3 text-xs text-[#64748B]">
                                            <span>{member.phone ?? 'Tanpa nomor WA'}</span>
                                            {member.checked_in_at_formatted && currentStatus === 'present' && (
                                                <span className="inline-flex items-center gap-1 font-mono text-[11px] text-[#047857]">
                                                    <Clock className="h-3 w-3" />
                                                    {member.checked_in_at_formatted}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 items-center gap-1.5">
                                        <button
                                            type="button"
                                            onClick={() => setMemberStatus(member.user_id, 'present')}
                                            className={`inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors ${
                                                currentStatus === 'present'
                                                    ? 'border-[#047857] bg-[#ECFDF5] text-[#047857]'
                                                    : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-[#F8FAFC]'
                                            }`}
                                        >
                                            <Check className="h-3.5 w-3.5" />
                                            <span>Hadir</span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => setMemberStatus(member.user_id, 'excused')}
                                            className={`inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors ${
                                                currentStatus === 'excused'
                                                    ? 'border-[#B45309] bg-[#FFFBEB] text-[#B45309]'
                                                    : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-[#F8FAFC]'
                                            }`}
                                        >
                                            <span>Izin</span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => setMemberStatus(member.user_id, 'absent')}
                                            className={`inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors ${
                                                currentStatus === 'absent'
                                                    ? 'border-[#E11D48] bg-[#FFF1F2] text-[#E11D48]'
                                                    : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-[#F8FAFC]'
                                            }`}
                                        >
                                            <X className="h-3.5 w-3.5" />
                                            <span>Tidak Hadir</span>
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </Card>
            ))}

            {/* Quick-Add Walk-in Participant Modal */}
            <Dialog open={isGuestModalOpen} onOpenChange={setIsGuestModalOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tambah Tamu Baru (Walk-in Participant)</DialogTitle>
                        <DialogDescription>
                            Tamu baru akan otomatis didaftarkan sebagai <strong>Participant</strong> (tanggal bergabung hari ini) dan langsung dicatat hadir di acara ini.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleQuickAddGuest} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="guest-name">Nama Lengkap Tamu</Label>
                            <Input
                                id="guest-name"
                                required
                                value={guestForm.data.name}
                                onChange={(e) => guestForm.setData('name', e.target.value)}
                                placeholder="Contoh: Bella Anastasia"
                            />
                            <InputError message={guestForm.errors.name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="guest-phone">Nomor WhatsApp (Opsional)</Label>
                            <Input
                                id="guest-phone"
                                value={guestForm.data.phone}
                                onChange={(e) => guestForm.setData('phone', e.target.value)}
                                placeholder="+6281234567890"
                            />
                            <InputError message={guestForm.errors.phone} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsGuestModalOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={guestForm.processing}>
                                {guestForm.processing ? 'Mendaftarkan...' : 'Daftarkan & Catat Hadir'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
