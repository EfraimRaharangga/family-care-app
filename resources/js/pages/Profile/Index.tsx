/**
 * Purpose: Authenticated User Profile Page (`/profile`) for FC R&D members & servants.
 * Domain Context: Displays:
 *                 1. History Maker Vision & Mission (with hover/tap Tooltip on "menjangkau"
 *                    explaining Pemuridan & Penerimaan).
 *                 2. Account & Role Metadata (`TierBadge`, `OrganIcon`, status, contact).
 *                 3. Tailored Job Description exclusively for Tier 3 (`Vital`) servants.
 *                 4. Change Password form (`PUT /settings/password`) & Quick Links.
 * Key Dependencies: @inertiajs/react, @/layouts/AuthenticatedLayout, @/components/ui/tooltip
 */
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Briefcase,
    CalendarDays,
    CheckCircle2,
    Compass,
    KeyRound,
    Mail,
    MessageSquareText,
    Phone,
    ShieldCheck,
    Sparkles,
    UserCircle,
    Users,
} from 'lucide-react';
import * as React from 'react';

import InputError from '@/components/input-error';
import { OrganIcon } from '@/components/shared/OrganIcon';
import { PageHeader } from '@/components/shared/PageHeader';
import { TierBadge } from '@/components/shared/TierBadge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBanner,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type { UserProfileData, VitalOrganJobDescription } from '@/types';

export interface ProfilePageProps {
    cellName: string;
    profile: UserProfileData;
    vitalJobDescription: VitalOrganJobDescription | null;
    flashStatus?: string | null;
}

const HISTORY_MAKER_MISSIONS: Array<{ title: string; description: string }> = [
    {
        title: 'Rumah Penerimaan yang Hangat',
        description:
            'Menyambut setiap jiwa baru dan anggota komsel tanpa penghakiman agar setiap orang merasakan kasih keluarga Allah.',
    },
    {
        title: 'Pemuridan yang Bertumbuh',
        description:
            'Membangun kedewasaan rohani melalui firman Tuhan, sharing yang jujur, serta saling menguatkan dalam doa.',
    },
    {
        title: 'Pelayanan yang Mengutus Generasi',
        description:
            'Memperlengkapi setiap anggota dari Part menjadi Vital untuk berdampak nyata di gereja, kampus, dan dunia kerja.',
    },
];

/**
 * User Profile page adhering strictly to `docs/DESIGN_SYSTEM.md`.
 */
export default function ProfileIndex({
    cellName = 'Family Care',
    profile,
    vitalJobDescription,
    flashStatus,
}: ProfilePageProps): React.ReactElement {
    const [reachTooltipOpen, setReachTooltipOpen] = React.useState<boolean>(false);

    const passwordInputRef = React.useRef<HTMLInputElement>(null);
    const currentPasswordInputRef = React.useRef<HTMLInputElement>(null);

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const handleUpdatePassword = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();

        passwordForm.put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
            onError: (errors) => {
                if (errors.password) {
                    passwordForm.reset('password', 'password_confirmation');
                    passwordInputRef.current?.focus();
                }

                if (errors.current_password) {
                    passwordForm.reset('current_password');
                    currentPasswordInputRef.current?.focus();
                }
            },
        });
    };

    const canManageAccounts =
        profile.vital_organ === 'brain' || profile.vital_organ === 'nervous_system';

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title={`Profil Saya — ${cellName}`} />

            <div className="space-y-6">
                <PageHeader
                    title="Profil & Panggilan Pelayanan"
                    description="Kenali visi History Maker, detail akun Anda, tanggung jawab pelayanan, serta pengaturan keamanan password."
                />

                {flashStatus && (
                    <div className="flex items-center justify-between rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857]">
                        <div className="flex items-center gap-2">
                            <CheckCircle2 className="h-4 w-4 shrink-0" />
                            <span className="font-medium">{flashStatus}</span>
                        </div>
                    </div>
                )}

                {/* ========================================================================= */}
                {/* 1. VISION & MISSION OF HISTORY MAKER                                      */}
                {/* ========================================================================= */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Compass className="h-3.5 w-3.5 text-[#4F46E5]" />
                            <span>VISI & MISI HISTORY MAKER</span>
                        </span>
                        <span>{cellName}</span>
                    </CardBanner>

                    <CardContent className="space-y-5 pt-5 pb-5">
                        {/* Vision Banner with Interactive Hover/Tap Tooltip on "menjangkau" */}
                        <div className="rounded-lg border border-[#C7D2FE] bg-[#EEF2FF]/60 p-5">
                            <p className="font-mono text-[11px] font-semibold tracking-wider text-[#4338CA] uppercase">
                                Visi Komunitas
                            </p>
                            <h2 className="mt-1.5 font-heading text-xl font-bold tracking-tight text-[#0F172A] sm:text-2xl">
                                &ldquo;Menjadi rumah yang{' '}
                                <TooltipProvider delayDuration={150}>
                                    <Tooltip
                                        open={reachTooltipOpen}
                                        onOpenChange={setReachTooltipOpen}
                                    >
                                        <TooltipTrigger asChild>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setReachTooltipOpen((prev) => !prev)
                                                }
                                                className="inline-flex cursor-help items-center rounded border-b-2 border-dashed border-[#4F46E5] px-1 text-[#4338CA] transition-colors hover:bg-[#E0E7FF]/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#4F46E5]"
                                            >
                                                menjangkau
                                            </button>
                                        </TooltipTrigger>
                                        <TooltipContent
                                            side="bottom"
                                            align="center"
                                            className="max-w-sm border border-[#C7D2FE] bg-white p-3.5 text-left text-[#1E293B] shadow-md"
                                        >
                                            <div className="space-y-2.5 text-xs">
                                                <p className="font-mono text-[10px] font-semibold tracking-wider text-[#4338CA] uppercase">
                                                    Makna &ldquo;Menjangkau&rdquo;
                                                </p>
                                                <div>
                                                    <p className="font-semibold text-[#0F172A]">
                                                        1. Pemuridan (Discipleship)
                                                    </p>
                                                    <p className="mt-0.5 leading-relaxed text-[#475569]">
                                                        Menolong setiap jiwa bertumbuh dalam pengenalan akan Kristus, firman Tuhan, dan karakter murid yang dewasa.
                                                    </p>
                                                </div>
                                                <div className="border-t border-dashed border-[#E2E8F0] pt-2">
                                                    <p className="font-semibold text-[#0F172A]">
                                                        2. Penerimaan (Acceptance)
                                                    </p>
                                                    <p className="mt-0.5 leading-relaxed text-[#475569]">
                                                        Menyambut setiap orang apa adanya dengan kasih Kristus sehingga komsel menjadi rumah yang aman dan hangat.
                                                    </p>
                                                </div>
                                            </div>
                                        </TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>{' '}
                                generasi.&rdquo;
                            </h2>
                            <p className="mt-2 font-mono text-[11px] text-[#475569]">
                                Arahkan kursor (atau ketuk) kata &ldquo;menjangkau&rdquo; untuk melihat penjelasan Pemuridan &amp; Penerimaan.
                            </p>
                        </div>

                        {/* Mission Points */}
                        <div>
                            <p className="mb-3 font-mono text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                                Misi Pelayanan
                            </p>
                            <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                                {HISTORY_MAKER_MISSIONS.map((mission, index) => (
                                    <div
                                        key={mission.title}
                                        className="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-4"
                                    >
                                        <span className="font-mono text-[11px] font-semibold text-[#4F46E5]">
                                            0{index + 1}
                                        </span>
                                        <h3 className="mt-1 font-heading text-sm font-bold text-[#0F172A]">
                                            {mission.title}
                                        </h3>
                                        <p className="mt-1 text-xs leading-relaxed text-[#475569]">
                                            {mission.description}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* ========================================================================= */}
                {/* 2. ACCOUNT METADATA & QUICK LINKS                                         */}
                {/* ========================================================================= */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Account & Role Metadata */}
                    <Card className="lg:col-span-2">
                        <CardBanner>
                            <span className="inline-flex items-center gap-1.5">
                                <UserCircle className="h-3.5 w-3.5 text-[#64748B]" />
                                <span>INFORMASI AKUN & PERAN</span>
                            </span>
                            <span>TERDAFTAR {profile.created_at_formatted}</span>
                        </CardBanner>

                        <CardContent className="space-y-4 pt-5 pb-5">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 className="font-heading text-xl font-bold text-[#0F172A]">
                                        {profile.name}
                                    </h2>
                                    <div className="mt-2 flex flex-wrap items-center gap-2">
                                        <TierBadge tier={profile.tier} />
                                        {profile.vital_organ && (
                                            <OrganIcon organ={profile.vital_organ} showTeam />
                                        )}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-1.5">
                                    <Badge variant={profile.is_active ? 'success' : 'warning'}>
                                        {profile.is_active ? 'AKTIF' : 'NONAKTIF'}
                                    </Badge>
                                    {profile.is_whitelisted && (
                                        <Badge variant="outline">WHITELISTED</Badge>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 border-t border-dashed border-[#E2E8F0] pt-4 sm:grid-cols-2">
                                <div className="flex items-center gap-2.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5">
                                    <Mail className="h-4 w-4 shrink-0 text-[#64748B]" />
                                    <div className="min-w-0">
                                        <p className="font-mono text-[10px] text-[#64748B] uppercase">
                                            Email
                                        </p>
                                        <p className="truncate font-mono text-xs font-medium text-[#1E293B]">
                                            {profile.email}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-center gap-2.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5">
                                    <Phone className="h-4 w-4 shrink-0 text-[#64748B]" />
                                    <div className="min-w-0">
                                        <p className="font-mono text-[10px] text-[#64748B] uppercase">
                                            No. HP / WhatsApp
                                        </p>
                                        <p className="truncate font-mono text-xs font-medium text-[#1E293B]">
                                            {profile.phone || 'Belum dicantumkan'}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Quick Links */}
                    <Card>
                        <CardBanner>
                            <span className="inline-flex items-center gap-1.5">
                                <Sparkles className="h-3.5 w-3.5 text-[#4F46E5]" />
                                <span>AKSES CEPAT</span>
                            </span>
                            <span>NAVIGASI</span>
                        </CardBanner>

                        <CardContent className="space-y-2 pt-4 pb-4">
                            <Link
                                href="/dashboard"
                                className="flex items-center justify-between rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs font-medium text-[#1E293B] transition-colors hover:border-[#CBD5E1] hover:bg-white"
                            >
                                <span className="inline-flex items-center gap-2 font-mono">
                                    <BarChart3 className="h-3.5 w-3.5 text-[#4F46E5]" />
                                    Dashboard Overview
                                </span>
                                <ArrowRight className="h-3.5 w-3.5 text-[#64748B]" />
                            </Link>

                            <Link
                                href="/feedback-data"
                                className="flex items-center justify-between rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs font-medium text-[#1E293B] transition-colors hover:border-[#CBD5E1] hover:bg-white"
                            >
                                <span className="inline-flex items-center gap-2 font-mono">
                                    <MessageSquareText className="h-3.5 w-3.5 text-[#64748B]" />
                                    Feedback Data
                                </span>
                                <ArrowRight className="h-3.5 w-3.5 text-[#64748B]" />
                            </Link>

                            <Link
                                href="/events"
                                className="flex items-center justify-between rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs font-medium text-[#1E293B] transition-colors hover:border-[#CBD5E1] hover:bg-white"
                            >
                                <span className="inline-flex items-center gap-2 font-mono">
                                    <CalendarDays className="h-3.5 w-3.5 text-[#64748B]" />
                                    Event List
                                </span>
                                <ArrowRight className="h-3.5 w-3.5 text-[#64748B]" />
                            </Link>

                            {canManageAccounts && (
                                <Link
                                    href="/accounts"
                                    className="flex items-center justify-between rounded-md border border-[#C7D2FE] bg-[#EEF2FF]/60 px-3 py-2 text-xs font-medium text-[#4338CA] transition-colors hover:bg-[#EEF2FF]"
                                >
                                    <span className="inline-flex items-center gap-2 font-mono">
                                        <Users className="h-3.5 w-3.5 text-[#4F46E5]" />
                                        Kelola Akun
                                    </span>
                                    <ArrowRight className="h-3.5 w-3.5 text-[#4F46E5]" />
                                </Link>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* ========================================================================= */}
                {/* 3. JOB DESCRIPTION (KHUSUS UNTUK VITAL) & CHANGE PASSWORD                 */}
                {/* ========================================================================= */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {/* Job Description (Vital Only) */}
                    {vitalJobDescription ? (
                        <Card>
                            <CardBanner>
                                <span className="inline-flex items-center gap-1.5">
                                    <Briefcase className="h-3.5 w-3.5 text-[#4F46E5]" />
                                    <span>JOB DESCRIPTION · KHUSUS VITAL</span>
                                </span>
                                <span>TIER 3 SERVANT</span>
                            </CardBanner>

                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">{vitalJobDescription.title}</CardTitle>
                                <CardDescription className="text-xs leading-relaxed">
                                    {vitalJobDescription.mandate}
                                </CardDescription>
                            </CardHeader>

                            <CardContent className="space-y-4 pt-2 pb-5">
                                <div>
                                    <p className="mb-2 font-mono text-[11px] font-semibold text-[#64748B] uppercase">
                                        Tanggung Jawab Utama
                                    </p>
                                    <ul className="space-y-2">
                                        {vitalJobDescription.responsibilities.map((item) => (
                                            <li
                                                key={item}
                                                className="flex items-start gap-2 text-xs leading-relaxed text-[#1E293B]"
                                            >
                                                <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#4F46E5]" />
                                                <span>{item}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <div className="border-t border-dashed border-[#E2E8F0] pt-3">
                                    <p className="mb-2 font-mono text-[10px] font-semibold text-[#64748B] uppercase">
                                        Hak Akses Sistem
                                    </p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {vitalJobDescription.permissions.map((perm) => (
                                            <Badge key={perm} variant="outline" className="font-mono text-[10px]">
                                                {perm}
                                            </Badge>
                                        ))}
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    ) : (
                        <Card>
                            <CardBanner>
                                <span className="inline-flex items-center gap-1.5">
                                    <ShieldCheck className="h-3.5 w-3.5 text-[#64748B]" />
                                    <span>PERAN ANGGOTA · PART</span>
                                </span>
                                <span>TIER 2 MEMBER</span>
                            </CardBanner>

                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">Anggota Komunitas (Part)</CardTitle>
                                <CardDescription className="text-xs leading-relaxed">
                                    Job description khusus organ pelayanan hanya ditampilkan bagi pelayan bertier Vital.
                                </CardDescription>
                            </CardHeader>

                            <CardContent className="pt-2 pb-5">
                                <p className="text-xs leading-relaxed text-[#475569]">
                                    Sebagai anggota bertier <span className="font-semibold text-[#1E293B]">Part</span>, Anda dipanggil untuk bertumbuh bersama dalam persekutuan mingguan, saling mendoakan, dan memberi masukan yang membangun bagi kemajuan sel.
                                </p>
                            </CardContent>
                        </Card>
                    )}

                    {/* Change Password Card */}
                    <Card>
                        <CardBanner>
                            <span className="inline-flex items-center gap-1.5">
                                <KeyRound className="h-3.5 w-3.5 text-[#64748B]" />
                                <span>KEAMANAN AKUN · UBAH PASSWORD</span>
                            </span>
                            <span>PRIVASI</span>
                        </CardBanner>

                        <CardHeader className="pb-2">
                            <CardTitle className="text-base">Ubah Password</CardTitle>
                            <CardDescription className="text-xs">
                                Gunakan password yang kuat dan unik untuk menjaga keamanan akun Anda.
                            </CardDescription>
                        </CardHeader>

                        <CardContent className="pt-2 pb-5">
                            <form onSubmit={handleUpdatePassword} className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="current_password">Password Saat Ini</Label>
                                    <Input
                                        id="current_password"
                                        ref={currentPasswordInputRef}
                                        type="password"
                                        autoComplete="current-password"
                                        value={passwordForm.data.current_password}
                                        onChange={(e) =>
                                            passwordForm.setData('current_password', e.target.value)
                                        }
                                        placeholder="Masukkan password saat ini"
                                    />
                                    <InputError message={passwordForm.errors.current_password} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="password">Password Baru</Label>
                                    <Input
                                        id="password"
                                        ref={passwordInputRef}
                                        type="password"
                                        autoComplete="new-password"
                                        value={passwordForm.data.password}
                                        onChange={(e) =>
                                            passwordForm.setData('password', e.target.value)
                                        }
                                        placeholder="Minimal 8 karakter"
                                    />
                                    <InputError message={passwordForm.errors.password} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="password_confirmation">Konfirmasi Password Baru</Label>
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        autoComplete="new-password"
                                        value={passwordForm.data.password_confirmation}
                                        onChange={(e) =>
                                            passwordForm.setData(
                                                'password_confirmation',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Ulangi password baru"
                                    />
                                    <InputError message={passwordForm.errors.password_confirmation} />
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-dashed border-[#E2E8F0] pt-4">
                                    <Button type="submit" disabled={passwordForm.processing}>
                                        <KeyRound className="h-4 w-4" />
                                        <span>
                                            {passwordForm.processing
                                                ? 'Menyimpan...'
                                                : 'Simpan Password Baru'}
                                        </span>
                                    </Button>

                                    {passwordForm.recentlySuccessful && (
                                        <span className="inline-flex items-center gap-1.5 font-mono text-xs font-medium text-[#047857]">
                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                            Password berhasil diperbarui
                                        </span>
                                    )}
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
