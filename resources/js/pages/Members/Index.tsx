/**
 * Purpose: 3-Tier Member Directory Page (`/members`) for Brain, Hands & Feet, and Nervous System.
 * Domain Context: Supports registering, filtering, promoting, and managing members across all
 *                 3 Journey of Belonging tiers (`Participant`, `Part`, `Vital`), including optional
 *                 login credentials for non-whitelisted `Participant` newcomers, WhatsApp phone numbers,
 *                 and `joined_at` dates.
 * Key Dependencies: @inertiajs/react, @/layouts/AuthenticatedLayout, @/components/shared/ViewModeToggle
 */
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Calendar,
    CheckCircle2,
    Filter,
    Pencil,
    Phone,
    Search,
    ShieldCheck,
    Trash2,
    UserCheck,
    UserPlus,
    Users,
} from 'lucide-react';
import * as React from 'react';

import InputError from '@/components/input-error';
import { EmptyState } from '@/components/shared/EmptyState';
import { OrganIcon } from '@/components/shared/OrganIcon';
import { PageHeader } from '@/components/shared/PageHeader';
import { TierBadge } from '@/components/shared/TierBadge';
import { type ViewMode, ViewModeToggle } from '@/components/shared/ViewModeToggle';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBanner,
    CardContent,
    CardFooter,
} from '@/components/ui/card';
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
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type {
    MemberFilters,
    MemberItem,
    MemberSummary,
    OrganOption,
    SharedData,
    TierOption,
    UserTierValue,
    VitalOrganValue,
} from '@/types';

export interface MembersIndexProps {
    cellName: string;
    members: MemberItem[];
    summary: MemberSummary;
    tierOptions: TierOption[];
    organOptions: OrganOption[];
    filters: MemberFilters;
    flashStatus?: string | null;
}

type MemberFormData = {
    name: string;
    email: string;
    password: string;
    phone: string;
    joined_at: string;
    tier: UserTierValue;
    vital_organ: VitalOrganValue | '';
    is_whitelisted: boolean;
    is_active: boolean;
};

/**
 * 3-Tier Member Directory adhering strictly to Calm Editorial Neutral.
 */
export default function MembersIndex({
    cellName = 'FC',
    members = [],
    summary,
    tierOptions = [],
    organOptions = [],
    filters,
    flashStatus,
}: MembersIndexProps): React.ReactElement {
    const { auth } = usePage<SharedData>().props;
    const currentUserId = auth?.user?.id;

    const todayIso = React.useMemo(() => new Date().toISOString().slice(0, 10), []);

    const [viewMode, setViewMode] = React.useState<ViewMode>('cards');
    const [searchInput, setSearchInput] = React.useState<string>(filters?.search ?? '');
    const [isFormModalOpen, setIsFormModalOpen] = React.useState<boolean>(false);
    const [editingMember, setEditingMember] = React.useState<MemberItem | null>(null);
    const [memberToDelete, setMemberToDelete] = React.useState<MemberItem | null>(null);
    const [deletingMember, setDeletingMember] = React.useState<boolean>(false);

    const memberForm = useForm<MemberFormData>({
        name: '',
        email: '',
        password: '',
        phone: '',
        joined_at: todayIso,
        tier: 'participant',
        vital_organ: '',
        is_whitelisted: false,
        is_active: true,
    });

    const requiresLoginFields =
        memberForm.data.tier !== 'participant' || memberForm.data.is_whitelisted;

    const openCreateModal = (): void => {
        setEditingMember(null);
        memberForm.setData({
            name: '',
            email: '',
            password: '',
            phone: '',
            joined_at: todayIso,
            tier: 'participant',
            vital_organ: '',
            is_whitelisted: false,
            is_active: true,
        });
        memberForm.clearErrors();
        setIsFormModalOpen(true);
    };

    const openEditModal = (member: MemberItem): void => {
        setEditingMember(member);
        memberForm.setData({
            name: member.name,
            email: member.email ?? '',
            password: '',
            phone: member.phone ?? '',
            joined_at: member.joined_at ?? todayIso,
            tier: member.tier,
            vital_organ: member.vital_organ ?? '',
            is_whitelisted: member.is_whitelisted,
            is_active: member.is_active,
        });
        memberForm.clearErrors();
        setIsFormModalOpen(true);
    };

    const handleTierChange = (nextTier: UserTierValue): void => {
        memberForm.setData((prev) => ({
            ...prev,
            tier: nextTier,
            vital_organ: nextTier === 'vital' ? prev.vital_organ || 'brain' : '',
            is_whitelisted: nextTier === 'participant' ? false : true,
        }));
    };

    const handleSubmitForm = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();

        if (editingMember) {
            memberForm.patch(route('members.update', editingMember.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormModalOpen(false);
                    setEditingMember(null);
                },
            });
            return;
        }

        memberForm.post(route('members.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setIsFormModalOpen(false);
            },
        });
    };

    const handleConfirmDelete = (): void => {
        if (!memberToDelete) {
            return;
        }
        setDeletingMember(true);
        router.delete(route('members.destroy', memberToDelete.id), {
            preserveScroll: true,
            onFinish: () => {
                setDeletingMember(false);
                setMemberToDelete(null);
            },
        });
    };

    const applyFilters = (overrides: Partial<MemberFilters>): void => {
        const next: MemberFilters = {
            tier: overrides.tier ?? filters?.tier ?? 'all',
            vital_organ: overrides.vital_organ ?? filters?.vital_organ ?? 'all',
            status: overrides.status ?? filters?.status ?? 'all',
            search: overrides.search !== undefined ? overrides.search : searchInput,
        };

        router.get(
            route('members.index'),
            {
                tier: next.tier === 'all' ? undefined : next.tier,
                vital_organ: next.vital_organ === 'all' ? undefined : next.vital_organ,
                status: next.status === 'all' ? undefined : next.status,
                search: next.search.trim() !== '' ? next.search.trim() : undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const tierTabs: Array<{ value: string; label: string; count: number }> = [
        { value: 'all', label: 'Semua', count: summary?.total ?? 0 },
        { value: 'vital', label: 'Vital', count: summary?.vital ?? 0 },
        { value: 'part', label: 'Part', count: summary?.part ?? 0 },
        { value: 'participant', label: 'Participant', count: summary?.participant ?? 0 },
    ];

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title="Direktori Anggota" />

            <div className="space-y-6">
                <PageHeader
                    title="Direktori Anggota"
                    description="Kelola anggota di seluruh Journey of Belonging (Participant, Part, dan Vital) beserta kontak WhatsApp dan akses login."
                    actions={
                        <Button type="button" onClick={openCreateModal}>
                            <UserPlus className="h-4 w-4" />
                            <span>Tambah Anggota</span>
                        </Button>
                    }
                />

                {flashStatus && (
                    <div className="flex items-center gap-2 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857]">
                        <CheckCircle2 className="h-4 w-4 shrink-0" />
                        <span className="font-medium">{flashStatus}</span>
                    </div>
                )}

                {/* Summary KPI Strip */}
                <section className="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <Card>
                        <CardBanner>
                            <span>TOTAL ANGGOTA</span>
                            <Users className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-2xl font-bold text-[#0F172A]">
                                {summary?.total ?? 0}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>VITAL (INTI)</span>
                            <ShieldCheck className="h-3.5 w-3.5 text-[#4F46E5]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-2xl font-bold text-[#4338CA]">
                                {summary?.vital ?? 0}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>PART (ANGGOTA)</span>
                            <UserCheck className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-2xl font-bold text-[#0F172A]">
                                {summary?.part ?? 0}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>PARTICIPANT</span>
                            <Users className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-2xl font-bold text-[#0F172A]">
                                {summary?.participant ?? 0}
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="col-span-2 lg:col-span-1">
                        <CardBanner>
                            <span>STATUS AKTIF</span>
                            <CheckCircle2 className="h-3.5 w-3.5 text-[#047857]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-2xl font-bold text-[#047857]">
                                {summary?.active ?? 0}
                            </div>
                        </CardContent>
                    </Card>
                </section>

                {/* Tier Segmentation Tabs & Filters */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Filter className="h-3.5 w-3.5 text-[#64748B]" />
                            <span>FILTER DIREKTORI ANGGOTA</span>
                        </span>
                        <ViewModeToggle value={viewMode} onChange={setViewMode} />
                    </CardBanner>
                    <CardContent className="space-y-4 pt-4 pb-4">
                        {/* Tier Segmented Tabs */}
                        <div className="flex flex-wrap gap-2">
                            {tierTabs.map((tab) => {
                                const active = (filters?.tier ?? 'all') === tab.value;
                                return (
                                    <button
                                        key={tab.value}
                                        type="button"
                                        onClick={() => applyFilters({ tier: tab.value })}
                                        className={`inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-medium transition-colors ${
                                            active
                                                ? 'border-[#C7D2FE] bg-[#EEF2FF] text-[#4338CA]'
                                                : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-[#F8FAFC]'
                                        }`}
                                    >
                                        <span>{tab.label}</span>
                                        <span className="rounded bg-[#F1F5F9] px-1.5 py-0.5 font-mono text-[10px] text-[#334155]">
                                            {tab.count}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>

                        <div className="grid grid-cols-1 gap-3 md:grid-cols-4">
                            <div>
                                <Label htmlFor="filter-organ" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    VITAL ORGAN
                                </Label>
                                <select
                                    id="filter-organ"
                                    value={filters?.vital_organ ?? 'all'}
                                    onChange={(e) => applyFilters({ vital_organ: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Organ</option>
                                    {organOptions.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <Label htmlFor="filter-status" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    STATUS AKUN
                                </Label>
                                <select
                                    id="filter-status"
                                    value={filters?.status ?? 'all'}
                                    onChange={(e) => applyFilters({ status: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                    <option value="whitelisted">Punya Akses Login</option>
                                </select>
                            </div>

                            <div className="md:col-span-2">
                                <Label htmlFor="filter-search" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    PENCARIAN NAMA / EMAIL / WHATSAPP
                                </Label>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        applyFilters({ search: searchInput });
                                    }}
                                    className="flex gap-2"
                                >
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-[#94A3B8]" />
                                        <Input
                                            id="filter-search"
                                            value={searchInput}
                                            onChange={(e) => setSearchInput(e.target.value)}
                                            placeholder="Cari nama, email, atau nomor WA..."
                                            className="h-9 pl-8 text-xs"
                                        />
                                    </div>
                                    <Button type="submit" variant="outline" size="sm" className="h-9">
                                        Cari
                                    </Button>
                                </form>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* Member Listing */}
                {members.length === 0 ? (
                    <EmptyState
                        tag="DIREKTORI ANGGOTA"
                        title="Belum ada anggota sesuai filter"
                        description="Ubah kata kunci pencarian atau tambahkan anggota baru ke dalam direktori komsel."
                        action={
                            <Button type="button" size="sm" onClick={openCreateModal}>
                                <UserPlus className="h-4 w-4" />
                                <span>Tambah Anggota</span>
                            </Button>
                        }
                    />
                ) : viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {members.map((member) => (
                            <Card key={member.id} className="flex flex-col justify-between">
                                <div>
                                    <CardBanner>
                                        <TierBadge tier={member.tier} />
                                        <div className="flex items-center gap-1.5">
                                            {member.is_whitelisted && (
                                                <Badge variant="indigo">Login Aktif</Badge>
                                            )}
                                            {!member.is_active && (
                                                <Badge variant="destructive">Nonaktif</Badge>
                                            )}
                                        </div>
                                    </CardBanner>
                                    <CardContent className="space-y-3 pt-4">
                                        <div>
                                            <h3 className="font-heading text-base font-semibold text-[#0F172A]">
                                                {member.name}
                                            </h3>
                                            <p className="mt-0.5 text-xs text-[#64748B]">
                                                {member.email ?? 'Tanpa email (absensi tamu)'}
                                            </p>
                                        </div>

                                        {member.vital_organ && (
                                            <OrganIcon organ={member.vital_organ} showTeam />
                                        )}

                                        <div className="space-y-1.5 pt-1 text-xs text-[#475569]">
                                            <div className="flex items-center gap-2">
                                                <Phone className="h-3.5 w-3.5 text-[#64748B]" />
                                                <span>{member.phone ?? 'Nomor WA belum diisi'}</span>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Calendar className="h-3.5 w-3.5 text-[#64748B]" />
                                                <span>Bergabung: {member.joined_at_formatted}</span>
                                            </div>
                                        </div>
                                    </CardContent>
                                </div>

                                <CardFooter className="justify-between">
                                    <span className="font-mono text-[11px] text-[#64748B]">
                                        ID #{member.id}
                                    </span>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => openEditModal(member)}
                                        >
                                            <Pencil className="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </Button>
                                        {member.id !== currentUserId && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => setMemberToDelete(member)}
                                                className="text-[#E11D48] hover:border-[#FECDD3] hover:bg-[#FFF1F2]"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </Button>
                                        )}
                                    </div>
                                </CardFooter>
                            </Card>
                        ))}
                    </div>
                ) : (
                    <Card>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-[#E2E8F0] bg-[#F1F5F9] font-mono text-[11px] text-[#64748B] uppercase">
                                    <tr>
                                        <th className="px-4 py-3">Nama & Email</th>
                                        <th className="px-4 py-3">Tier & Organ</th>
                                        <th className="px-4 py-3">WhatsApp</th>
                                        <th className="px-4 py-3">Bergabung</th>
                                        <th className="px-4 py-3">Akses</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#F1F5F9] bg-white">
                                    {members.map((member) => (
                                        <tr key={member.id} className="hover:bg-[#F8FAFC]">
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-[#0F172A]">{member.name}</div>
                                                <div className="text-xs text-[#64748B]">
                                                    {member.email ?? 'Tanpa email'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <TierBadge tier={member.tier} />
                                                    {member.vital_organ && <OrganIcon organ={member.vital_organ} />}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-[#475569]">
                                                {member.phone ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-[#64748B]">
                                                {member.joined_at_formatted}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap gap-1">
                                                    <Badge variant={member.is_active ? 'success' : 'destructive'}>
                                                        {member.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                    {member.is_whitelisted && (
                                                        <Badge variant="indigo">Whitelist</Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <div className="inline-flex items-center gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => openEditModal(member)}
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </Button>
                                                    {member.id !== currentUserId && (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setMemberToDelete(member)}
                                                            className="text-[#E11D48] hover:bg-[#FFF1F2]"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}
            </div>

            {/* Create / Edit Member Modal */}
            <Dialog open={isFormModalOpen} onOpenChange={setIsFormModalOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editingMember ? `Edit Anggota: ${editingMember.name}` : 'Tambah Anggota Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Lengkapi profil Journey of Belonging anggota. Untuk Participant (tamu baru), email dan password bersifat opsional.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmitForm} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="member-name">Nama Lengkap</Label>
                            <Input
                                id="member-name"
                                required
                                value={memberForm.data.name}
                                onChange={(e) => memberForm.setData('name', e.target.value)}
                                placeholder="Contoh: Raka Wijaksono"
                            />
                            <InputError message={memberForm.errors.name} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="member-tier">Tier Keanggotaan</Label>
                                <select
                                    id="member-tier"
                                    value={memberForm.data.tier}
                                    onChange={(e) => handleTierChange(e.target.value as UserTierValue)}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    {tierOptions.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={memberForm.errors.tier} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="member-joined-at">Tanggal Bergabung</Label>
                                <Input
                                    id="member-joined-at"
                                    type="date"
                                    value={memberForm.data.joined_at}
                                    onChange={(e) => memberForm.setData('joined_at', e.target.value)}
                                />
                                <InputError message={memberForm.errors.joined_at} />
                            </div>
                        </div>

                        {memberForm.data.tier === 'vital' && (
                            <div className="space-y-1.5">
                                <Label htmlFor="member-organ">Vital Organ Pelayanan</Label>
                                <select
                                    id="member-organ"
                                    value={memberForm.data.vital_organ}
                                    onChange={(e) =>
                                        memberForm.setData('vital_organ', e.target.value as VitalOrganValue)
                                    }
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="">Pilih Organ...</option>
                                    {organOptions.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={memberForm.errors.vital_organ} />
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="member-phone">Nomor WhatsApp (Opsional)</Label>
                            <Input
                                id="member-phone"
                                type="text"
                                value={memberForm.data.phone}
                                onChange={(e) => memberForm.setData('phone', e.target.value)}
                                placeholder="+6281234567890"
                            />
                            <InputError message={memberForm.errors.phone} />
                        </div>

                        <div className="space-y-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="member-whitelisted" className="cursor-pointer text-xs font-medium text-[#1E293B]">
                                    Izinkan Login ke Aplikasi (Whitelist)
                                </Label>
                                <Checkbox
                                    id="member-whitelisted"
                                    checked={memberForm.data.is_whitelisted}
                                    onCheckedChange={(checked) =>
                                        memberForm.setData('is_whitelisted', Boolean(checked))
                                    }
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="member-email">
                                    Email {requiresLoginFields ? '(Wajib)' : '(Opsional untuk Participant)'}
                                </Label>
                                <Input
                                    id="member-email"
                                    type="email"
                                    required={requiresLoginFields}
                                    value={memberForm.data.email}
                                    onChange={(e) => memberForm.setData('email', e.target.value)}
                                    placeholder="nama@email.com"
                                />
                                <InputError message={memberForm.errors.email} />
                            </div>

                            {requiresLoginFields && (
                                <div className="space-y-1.5">
                                    <Label htmlFor="member-password">
                                        {editingMember && editingMember.has_password
                                            ? 'Password Baru (Kosongkan jika tidak diubah)'
                                            : 'Password Login (Min. 8 karakter)'}
                                    </Label>
                                    <Input
                                        id="member-password"
                                        type="password"
                                        required={!editingMember || !editingMember.has_password}
                                        value={memberForm.data.password}
                                        onChange={(e) => memberForm.setData('password', e.target.value)}
                                        placeholder="Minimal 8 karakter"
                                    />
                                    <InputError message={memberForm.errors.password} />
                                </div>
                            )}

                            <div className="flex items-center justify-between gap-2 pt-1">
                                <Label htmlFor="member-active" className="cursor-pointer text-xs font-medium text-[#1E293B]">
                                    Status Anggota Aktif (Muncul di Absensi)
                                </Label>
                                <Checkbox
                                    id="member-active"
                                    checked={memberForm.data.is_active}
                                    onCheckedChange={(checked) =>
                                        memberForm.setData('is_active', Boolean(checked))
                                    }
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsFormModalOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={memberForm.processing}>
                                {memberForm.processing
                                    ? 'Menyimpan...'
                                    : editingMember
                                      ? 'Simpan Perubahan'
                                      : 'Tambahkan Anggota'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Delete Confirmation Dialog */}
            <Dialog open={memberToDelete !== null} onOpenChange={(open) => !open && setMemberToDelete(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Hapus Anggota dari Direktori?</DialogTitle>
                        <DialogDescription>
                            Anda akan menghapus <strong>{memberToDelete?.name}</strong>. Data kehadiran pada acara sebelumnya juga akan ikut terhapus.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setMemberToDelete(null)}>
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deletingMember}
                            onClick={handleConfirmDelete}
                        >
                            {deletingMember ? 'Menghapus...' : 'Ya, Hapus Anggota'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AuthenticatedLayout>
    );
}
