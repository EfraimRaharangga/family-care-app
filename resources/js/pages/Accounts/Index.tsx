/**
 * Purpose: Dedicated Account Management Page (`/accounts`) for Brain & Nervous System.
 * Domain Context: Allows Cell Leaders (`Brain`) and IT Team (`Nervous System`) to create,
 *                 filter, edit tier/organ/whitelist/active status, and delete cell accounts
 *                 with Card/Table view toggle adhering to `docs/DESIGN_SYSTEM.md`.
 * Key Dependencies: @inertiajs/react, @/layouts/AuthenticatedLayout, @/components/shared/ViewModeToggle
 */
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Filter,
    Pencil,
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
    AccountFilters,
    AccountItem,
    AccountSummary,
    OrganOption,
    SharedData,
    TierOption,
    UserTierValue,
    VitalOrganValue,
} from '@/types';

export interface AccountsIndexProps {
    cellName: string;
    accounts: AccountItem[];
    summary: AccountSummary;
    tierOptions: TierOption[];
    organOptions: OrganOption[];
    filters: AccountFilters;
    flashStatus?: string | null;
}

type AccountFormData = {
    name: string;
    email: string;
    password: string;
    phone: string;
    tier: UserTierValue;
    vital_organ: VitalOrganValue | '';
    is_whitelisted: boolean;
    is_active: boolean;
};

/**
 * Account Management Page restricted to Brain and Nervous System roles.
 */
export default function AccountsIndex({
    cellName = 'Family Care',
    accounts = [],
    summary,
    tierOptions = [],
    organOptions = [],
    filters,
    flashStatus,
}: AccountsIndexProps): React.ReactElement {
    const { auth } = usePage<SharedData>().props;
    const currentUserId = auth?.user?.id;

    const [viewMode, setViewMode] = React.useState<ViewMode>('cards');
    const [searchInput, setSearchInput] = React.useState<string>(filters?.search ?? '');
    const [isFormModalOpen, setIsFormModalOpen] = React.useState<boolean>(false);
    const [editingAccount, setEditingAccount] = React.useState<AccountItem | null>(null);
    const [accountToDelete, setAccountToDelete] = React.useState<AccountItem | null>(null);
    const [deletingAccount, setDeletingAccount] = React.useState<boolean>(false);

    const accountForm = useForm<AccountFormData>({
        name: '',
        email: '',
        password: '',
        phone: '',
        tier: 'part',
        vital_organ: '',
        is_whitelisted: true,
        is_active: true,
    });

    const openCreateModal = (): void => {
        setEditingAccount(null);
        accountForm.setData({
            name: '',
            email: '',
            password: '',
            phone: '',
            tier: 'part',
            vital_organ: '',
            is_whitelisted: true,
            is_active: true,
        });
        accountForm.clearErrors();
        setIsFormModalOpen(true);
    };

    const openEditModal = (account: AccountItem): void => {
        setEditingAccount(account);
        accountForm.setData({
            name: account.name,
            email: account.email,
            password: '',
            phone: account.phone ?? '',
            tier: account.tier,
            vital_organ: account.vital_organ ?? '',
            is_whitelisted: account.is_whitelisted,
            is_active: account.is_active,
        });
        accountForm.clearErrors();
        setIsFormModalOpen(true);
    };

    const handleSubmitAccount = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();

        if (editingAccount) {
            accountForm.patch(route('accounts.update', editingAccount.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormModalOpen(false);
                    setEditingAccount(null);
                },
            });
        } else {
            accountForm.post(route('accounts.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormModalOpen(false);
                    accountForm.reset();
                },
            });
        }
    };

    const handleConfirmDelete = (): void => {
        if (!accountToDelete) {
            return;
        }
        setDeletingAccount(true);
        router.delete(route('accounts.destroy', accountToDelete.id), {
            preserveScroll: true,
            onFinish: () => {
                setDeletingAccount(false);
                setAccountToDelete(null);
            },
        });
    };

    const applyFilters = (overrides: Partial<AccountFilters>): void => {
        const next: AccountFilters = {
            tier: overrides.tier ?? filters?.tier ?? 'all',
            vital_organ: overrides.vital_organ ?? filters?.vital_organ ?? 'all',
            status: overrides.status ?? filters?.status ?? 'all',
            search: overrides.search !== undefined ? overrides.search : searchInput,
        };

        router.get(
            route('accounts.index'),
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

    const hasActiveFilters =
        filters?.tier !== 'all' ||
        filters?.vital_organ !== 'all' ||
        filters?.status !== 'all' ||
        (filters?.search ?? '') !== '';

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title={`Kelola Akun — ${cellName}`} />

            <div className="space-y-6">
                <PageHeader
                    title="Kelola Akun Anggota"
                    description="Atur akun anggota dan pengurus (Part & Vital), penugasan 5 Vital Organs, serta status whitelist dan keaktifan."
                    actions={
                        <div className="flex flex-wrap items-center gap-3">
                            <ViewModeToggle value={viewMode} onChange={setViewMode} />
                            <Button type="button" variant="default" onClick={openCreateModal}>
                                <UserPlus className="h-4 w-4" />
                                <span>Tambah Akun</span>
                            </Button>
                        </div>
                    }
                />

                {flashStatus && (
                    <div className="flex items-center justify-between rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857]">
                        <div className="flex items-center gap-2">
                            <CheckCircle2 className="h-4 w-4 shrink-0" />
                            <span className="font-medium">{flashStatus}</span>
                        </div>
                    </div>
                )}

                {/* Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardBanner>
                            <span>TOTAL AKUN</span>
                            <Users className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4 pb-4">
                            <div className="font-mono text-3xl font-bold text-[#0F172A]">
                                {summary.total}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">Akun terdaftar di sel</p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>VITAL</span>
                            <ShieldCheck className="h-3.5 w-3.5 text-[#4F46E5]" />
                        </CardBanner>
                        <CardContent className="pt-4 pb-4">
                            <div className="font-mono text-3xl font-bold text-[#0F172A]">
                                {summary.vital}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">Pengurus 5 Vital Organs</p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>PART</span>
                            <Users className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4 pb-4">
                            <div className="font-mono text-3xl font-bold text-[#0F172A]">
                                {summary.part}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">Anggota komsel bertier Part</p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>AKUN AKTIF</span>
                            <UserCheck className="h-3.5 w-3.5 text-[#047857]" />
                        </CardBanner>
                        <CardContent className="pt-4 pb-4">
                            <div className="font-mono text-3xl font-bold text-[#0F172A]">
                                {summary.active}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">Dapat mengakses aplikasi</p>
                        </CardContent>
                    </Card>
                </div>

                {/* Filter Bar */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Filter className="h-3.5 w-3.5 text-[#64748B]" />
                            <span>FILTER AKUN ANGGOTA</span>
                        </span>
                        <span>MENAMPILKAN {accounts.length} AKUN</span>
                    </CardBanner>

                    <CardContent className="pt-4 pb-4">
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div className="md:col-span-3">
                                <Label
                                    htmlFor="account-filter-tier"
                                    className="mb-1 block font-mono text-[11px] text-[#64748B]"
                                >
                                    TIER KEANGGOTAAN
                                </Label>
                                <select
                                    id="account-filter-tier"
                                    value={filters?.tier ?? 'all'}
                                    onChange={(e) => applyFilters({ tier: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Tier</option>
                                    {tierOptions.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="md:col-span-3">
                                <Label
                                    htmlFor="account-filter-organ"
                                    className="mb-1 block font-mono text-[11px] text-[#64748B]"
                                >
                                    VITAL ORGAN
                                </Label>
                                <select
                                    id="account-filter-organ"
                                    value={filters?.vital_organ ?? 'all'}
                                    onChange={(e) => applyFilters({ vital_organ: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Organ</option>
                                    {organOptions.map((org) => (
                                        <option key={org.value} value={org.value}>
                                            {org.emoji} {org.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="md:col-span-2">
                                <Label
                                    htmlFor="account-filter-status"
                                    className="mb-1 block font-mono text-[11px] text-[#64748B]"
                                >
                                    STATUS AKUN
                                </Label>
                                <select
                                    id="account-filter-status"
                                    value={filters?.status ?? 'all'}
                                    onChange={(e) => applyFilters({ status: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                    <option value="whitelisted">Whitelisted</option>
                                </select>
                            </div>

                            <div className="md:col-span-4">
                                <Label
                                    htmlFor="account-filter-search"
                                    className="mb-1 block font-mono text-[11px] text-[#64748B]"
                                >
                                    CARI NAMA / EMAIL / NO. HP
                                </Label>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        applyFilters({ search: searchInput });
                                    }}
                                    className="flex gap-2"
                                >
                                    <Input
                                        id="account-filter-search"
                                        type="text"
                                        value={searchInput}
                                        onChange={(e) => setSearchInput(e.target.value)}
                                        placeholder="Cari akun..."
                                        className="h-9 text-xs"
                                    />
                                    <Button type="submit" variant="outline" size="sm" className="h-9">
                                        <Search className="h-3.5 w-3.5" />
                                    </Button>
                                </form>
                            </div>
                        </div>

                        {hasActiveFilters && (
                            <div className="mt-3 flex justify-end border-t border-dashed border-[#E2E8F0] pt-3">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => {
                                        setSearchInput('');
                                        router.get(route('accounts.index'));
                                    }}
                                >
                                    Reset Semua Filter
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Accounts View: Cards or Table */}
                {accounts.length === 0 ? (
                    <EmptyState
                        title="Tidak Ada Akun yang Sesuai Filter"
                        description="Ubah filter pencarian atau klik tombol 'Tambah Akun' untuk mendaftarkan anggota baru."
                    />
                ) : viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {accounts.map((acc) => {
                            const isSelf = acc.id === currentUserId;

                            return (
                                <Card key={acc.id}>
                                    <CardBanner>
                                        <span className="truncate">{acc.email}</span>
                                        <span className="shrink-0">TERDAFTAR {acc.created_at_formatted}</span>
                                    </CardBanner>

                                    <CardContent className="space-y-3 pt-4 pb-4">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div className="min-w-0 space-y-0.5">
                                                <h3 className="truncate font-heading text-base font-bold text-[#0F172A]">
                                                    {acc.name} {isSelf && <span className="font-mono text-xs text-[#4F46E5]">(Anda)</span>}
                                                </h3>
                                                {acc.phone && (
                                                    <p className="font-mono text-xs text-[#64748B]">
                                                        {acc.phone}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <Badge variant={acc.is_active ? 'success' : 'warning'}>
                                                    {acc.is_active ? 'AKTIF' : 'NONAKTIF'}
                                                </Badge>
                                                {acc.is_whitelisted && (
                                                    <Badge variant="outline">WHITELISTED</Badge>
                                                )}
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <TierBadge tier={acc.tier} />
                                            {acc.vital_organ && (
                                                <OrganIcon organ={acc.vital_organ} showTeam />
                                            )}
                                        </div>
                                    </CardContent>

                                    <CardFooter>
                                        <div className="grid w-full grid-cols-2 gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="w-full justify-center"
                                                onClick={() => openEditModal(acc)}
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                                <span>Edit Akun</span>
                                            </Button>

                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="w-full justify-center border-[#FECDD3] text-[#E11D48] hover:bg-[#FFF1F2] hover:text-[#BE123C] disabled:border-[#E2E8F0] disabled:text-[#94A3B8]"
                                                disabled={isSelf}
                                                onClick={() => setAccountToDelete(acc)}
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                                <span>Hapus</span>
                                            </Button>
                                        </div>
                                    </CardFooter>
                                </Card>
                            );
                        })}
                    </div>
                ) : (
                    <Card className="overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E2E8F0] bg-[#F1F5F9] font-mono text-[11px] font-semibold text-[#475569] uppercase">
                                        <th className="px-4 py-3">Nama & Email</th>
                                        <th className="px-4 py-3">Tier & Vital Organ</th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#E2E8F0] bg-white">
                                    {accounts.map((acc) => {
                                        const isSelf = acc.id === currentUserId;

                                        return (
                                            <tr key={acc.id} className="transition-colors hover:bg-[#F8FAFC]">
                                                <td className="px-4 py-3.5 align-top">
                                                    <div className="font-semibold text-[#0F172A]">
                                                        {acc.name}{' '}
                                                        {isSelf && (
                                                            <span className="font-mono text-[11px] text-[#4F46E5]">
                                                                (Anda)
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className="mt-0.5 font-mono text-[11px] text-[#64748B]">
                                                        {acc.email}
                                                    </div>
                                                    {acc.phone && (
                                                        <div className="mt-0.5 font-mono text-[11px] text-[#64748B]">
                                                            {acc.phone}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3.5 align-top">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <TierBadge tier={acc.tier} />
                                                        {acc.vital_organ && (
                                                            <OrganIcon organ={acc.vital_organ} showTeam={false} />
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3.5 align-top">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <Badge variant={acc.is_active ? 'success' : 'warning'}>
                                                            {acc.is_active ? 'AKTIF' : 'NONAKTIF'}
                                                        </Badge>
                                                        {acc.is_whitelisted && (
                                                            <Badge variant="outline">WHITELISTED</Badge>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3.5 text-right align-top">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => openEditModal(acc)}
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" />
                                                            <span>Edit</span>
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            className="border-[#FECDD3] text-[#E11D48] hover:bg-[#FFF1F2] hover:text-[#BE123C] disabled:border-[#E2E8F0] disabled:text-[#94A3B8]"
                                                            disabled={isSelf}
                                                            onClick={() => setAccountToDelete(acc)}
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                            <span>Hapus</span>
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                )}

                {/* Create / Edit Account Modal */}
                <Dialog open={isFormModalOpen} onOpenChange={setIsFormModalOpen}>
                    <DialogContent className="border-[#E2E8F0] bg-white sm:max-w-lg">
                        <DialogHeader>
                            <DialogTitle className="font-heading text-lg font-bold text-[#0F172A]">
                                {editingAccount ? `Edit Akun: ${editingAccount.name}` : 'Tambah Akun Anggota Baru'}
                            </DialogTitle>
                            <DialogDescription className="text-xs text-[#64748B]">
                                {editingAccount
                                    ? 'Perbarui profil, tier keanggotaan, organ pelayanan, atau reset password akun.'
                                    : 'Daftarkan anggota baru ke dalam sel dan atur tier serta organ pelayanannya.'}
                            </DialogDescription>
                        </DialogHeader>

                        <form onSubmit={handleSubmitAccount} className="space-y-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="acc-name">Nama Lengkap</Label>
                                    <Input
                                        id="acc-name"
                                        type="text"
                                        required
                                        value={accountForm.data.name}
                                        onChange={(e) => accountForm.setData('name', e.target.value)}
                                        placeholder="Contoh: Daniel Pratama"
                                    />
                                    <InputError message={accountForm.errors.name} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="acc-phone">No. HP / WhatsApp (Opsional)</Label>
                                    <Input
                                        id="acc-phone"
                                        type="text"
                                        value={accountForm.data.phone}
                                        onChange={(e) => accountForm.setData('phone', e.target.value)}
                                        placeholder="0812-xxxx-xxxx"
                                    />
                                    <InputError message={accountForm.errors.phone} />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="acc-email">Alamat Email</Label>
                                    <Input
                                        id="acc-email"
                                        type="email"
                                        required
                                        value={accountForm.data.email}
                                        onChange={(e) => accountForm.setData('email', e.target.value)}
                                        placeholder="nama@fcrnd.local"
                                    />
                                    <InputError message={accountForm.errors.email} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="acc-password">
                                        {editingAccount ? 'Password Baru (Opsional)' : 'Password Awal'}
                                    </Label>
                                    <Input
                                        id="acc-password"
                                        type="password"
                                        required={!editingAccount}
                                        value={accountForm.data.password}
                                        onChange={(e) => accountForm.setData('password', e.target.value)}
                                        placeholder={editingAccount ? 'Kosongkan jika tetap' : 'Minimal 8 karakter'}
                                    />
                                    <InputError message={accountForm.errors.password} />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="acc-tier">Tier Keanggotaan</Label>
                                    <select
                                        id="acc-tier"
                                        value={accountForm.data.tier}
                                        onChange={(e) => {
                                            const nextTier = e.target.value as UserTierValue;
                                            accountForm.setData((prev) => ({
                                                ...prev,
                                                tier: nextTier,
                                                vital_organ:
                                                    nextTier === 'vital'
                                                        ? prev.vital_organ || (organOptions[0]?.value ?? 'brain')
                                                        : '',
                                            }));
                                        }}
                                        className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                    >
                                        {tierOptions.map((opt) => (
                                            <option key={opt.value} value={opt.value}>
                                                {opt.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={accountForm.errors.tier} />
                                </div>

                                {accountForm.data.tier === 'vital' && (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="acc-organ">Vital Organ</Label>
                                        <select
                                            id="acc-organ"
                                            value={accountForm.data.vital_organ}
                                            onChange={(e) =>
                                                accountForm.setData('vital_organ', e.target.value as VitalOrganValue)
                                            }
                                            className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-sm text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                        >
                                            {organOptions.map((org) => (
                                                <option key={org.value} value={org.value}>
                                                    {org.emoji} {org.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={accountForm.errors.vital_organ} />
                                    </div>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-3 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-3 sm:grid-cols-2">
                                <label className="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-[#1E293B]">
                                    <Checkbox
                                        checked={accountForm.data.is_whitelisted}
                                        onCheckedChange={(checked) =>
                                            accountForm.setData('is_whitelisted', checked === true)
                                        }
                                    />
                                    <span>Diizinkan Login (Whitelisted)</span>
                                </label>

                                <label className="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-[#1E293B]">
                                    <Checkbox
                                        checked={accountForm.data.is_active}
                                        onCheckedChange={(checked) =>
                                            accountForm.setData('is_active', checked === true)
                                        }
                                    />
                                    <span>Status Akun Aktif</span>
                                </label>
                                <InputError message={accountForm.errors.is_active} />
                            </div>

                            <DialogFooter className="pt-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setIsFormModalOpen(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={accountForm.processing}>
                                    <span>
                                        {accountForm.processing
                                            ? 'Menyimpan...'
                                            : editingAccount
                                              ? 'Simpan Perubahan'
                                              : 'Buat Akun'}
                                    </span>
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                {/* Delete Confirmation Modal */}
                <Dialog
                    open={accountToDelete !== null}
                    onOpenChange={(open) => !open && setAccountToDelete(null)}
                >
                    <DialogContent className="border-[#E2E8F0] bg-white sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle className="font-heading text-lg font-bold text-[#0F172A]">
                                Hapus Akun Anggota?
                            </DialogTitle>
                            <DialogDescription className="text-xs leading-relaxed text-[#64748B]">
                                Anda akan menghapus akun{' '}
                                <span className="font-semibold text-[#1E293B]">
                                    {accountToDelete?.name}
                                </span>{' '}
                                ({accountToDelete?.email}). Tindakan ini tidak dapat dibatalkan.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={deletingAccount}
                                onClick={() => setAccountToDelete(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={deletingAccount}
                                onClick={handleConfirmDelete}
                            >
                                <Trash2 className="h-4 w-4" />
                                <span>{deletingAccount ? 'Menghapus...' : 'Ya, Hapus Akun'}</span>
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </AuthenticatedLayout>
    );
}
