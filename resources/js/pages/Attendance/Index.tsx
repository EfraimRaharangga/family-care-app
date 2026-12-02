/**
 * Purpose: Attendance Analytics & Shepherd Radar Page (`/attendance`) for Vital members.
 * Domain Context: Defaults to the rolling last 3 months (90 days), filterable by dynamic Event Type
 *                 and timeframe. Renders KPI summary cards, Recharts stacked tier bar chart
 *                 (`#1E293B`, `#4F46E5`, `#94A3B8`), 4 Shepherd Radar cards (strictly excluding `Vital`
 *                 and enforcing the 14-day grace period on `Participant` Bottom 5), and a scrollable
 *                 TanStack Table attendance matrix.
 * Key Dependencies: @inertiajs/react, @tanstack/react-table, recharts, lucide-react
 */
import { Head, router } from '@inertiajs/react';
import { flexRender } from '@tanstack/react-table';
import {
    getCoreRowModel,
    type LegacyColumnDef,
    useLegacyTable,
} from '@tanstack/react-table/legacy';
import {
    AlertTriangle,
    Award,
    BarChart3,
    CalendarCheck,
    Filter,
    MessageCircle,
    Search,
    Sparkles,
    TrendingUp,
    UserPlus,
    Users,
} from 'lucide-react';
import * as React from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import { EmptyState } from '@/components/shared/EmptyState';
import { PageHeader } from '@/components/shared/PageHeader';
import { TierBadge } from '@/components/shared/TierBadge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBanner, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type {
    AttendanceAnalyticsFilters,
    AttendanceAnalyticsKpis,
    AttendanceChartPoint,
    AttendanceMatrixEventCol,
    AttendanceMatrixRow,
    AttendanceStatusValue,
    EventTypeItem,
    ShepherdRadarMemberStat,
} from '@/types';

export interface AttendanceIndexProps {
    cellName: string;
    kpis: AttendanceAnalyticsKpis;
    chartSeries: AttendanceChartPoint[];
    shepherdRadar: {
        part_top_5: ShepherdRadarMemberStat[];
        part_bottom_5: ShepherdRadarMemberStat[];
        participant_top_5: ShepherdRadarMemberStat[];
        participant_bottom_5: ShepherdRadarMemberStat[];
    };
    matrixEvents: AttendanceMatrixEventCol[];
    matrixRows: AttendanceMatrixRow[];
    eventTypes: EventTypeItem[];
    filters: AttendanceAnalyticsFilters;
}

export default function AttendanceIndex({
    cellName = 'FC',
    kpis,
    chartSeries = [],
    shepherdRadar,
    matrixEvents = [],
    matrixRows = [],
    eventTypes = [],
    filters,
}: AttendanceIndexProps): React.ReactElement {
    const [matrixSearch, setMatrixSearch] = React.useState<string>('');

    const applyFilters = (overrides: Partial<AttendanceAnalyticsFilters>): void => {
        const next: AttendanceAnalyticsFilters = {
            period: overrides.period ?? filters?.period ?? '90d',
            event_type_id: overrides.event_type_id ?? filters?.event_type_id ?? 'all',
        };

        router.get(
            route('attendance.index'),
            {
                period: next.period,
                event_type_id: next.event_type_id === 'all' ? undefined : next.event_type_id,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const filteredMatrixRows = React.useMemo(() => {
        const q = matrixSearch.trim().toLowerCase();
        if (q === '') {
            return matrixRows;
        }
        return matrixRows.filter(
            (r) =>
                r.name.toLowerCase().includes(q) ||
                r.tier_label.toLowerCase().includes(q),
        );
    }, [matrixRows, matrixSearch]);

    const renderStatusPill = (status: AttendanceStatusValue | null | undefined): React.ReactElement => {
        if (status === 'present') {
            return (
                <span className="inline-flex rounded border border-[#A7F3D0] bg-[#ECFDF5] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#047857]">
                    Hadir
                </span>
            );
        }
        if (status === 'excused') {
            return (
                <span className="inline-flex rounded border border-[#FDE68A] bg-[#FFFBEB] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#B45309]">
                    Izin
                </span>
            );
        }
        if (status === 'absent') {
            return (
                <span className="inline-flex rounded border border-[#FECDD3] bg-[#FFF1F2] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#E11D48]">
                    Absen
                </span>
            );
        }
        return <span className="font-mono text-xs text-[#94A3B8]">-</span>;
    };

    const matrixColumns = React.useMemo<LegacyColumnDef<AttendanceMatrixRow>[]>(() => {
        const baseCols: LegacyColumnDef<AttendanceMatrixRow>[] = [
            {
                id: 'member',
                header: 'Anggota',
                cell: ({ row }) => (
                    <div className="flex min-w-44 items-center justify-between gap-2">
                        <span className="font-medium text-[#0F172A]">{row.original.name}</span>
                        <TierBadge tier={row.original.tier} className="px-1.5 py-0 text-[10px]" />
                    </div>
                ),
            },
        ];

        const eventCols: LegacyColumnDef<AttendanceMatrixRow>[] = matrixEvents.map((ev) => ({
            id: `event-${ev.id}`,
            header: () => (
                <div className="min-w-20 text-center">
                    <div className="font-mono text-[10px] text-[#475569]">{ev.date_short}</div>
                    <div className="truncate font-sans text-[11px] font-medium text-[#0F172A]" title={ev.title}>
                        {ev.short_title}
                    </div>
                </div>
            ),
            cell: ({ row }) => (
                <div className="text-center">
                    {renderStatusPill(row.original.statuses[String(ev.id)])}
                </div>
            ),
        }));

        const rateCol: LegacyColumnDef<AttendanceMatrixRow> = {
            id: 'rate',
            header: () => <div className="text-right">Kehadiran</div>,
            cell: ({ row }) => (
                <div className="text-right font-mono text-xs font-semibold text-[#0F172A]">
                    {row.original.eligible_count > 0
                        ? `${row.original.attendance_rate.toFixed(0)}% (${row.original.present_count}/${row.original.eligible_count})`
                        : '-'}
                </div>
            ),
        };

        return [...baseCols, ...eventCols, rateCol];
    }, [matrixEvents]);

    const table = useLegacyTable({
        data: filteredMatrixRows,
        columns: matrixColumns,
        getCoreRowModel: getCoreRowModel(),
    });

    const renderRadarListCard = (
        title: string,
        badgeLabel: string,
        icon: React.ReactNode,
        items: ShepherdRadarMemberStat[],
        emptyText: string,
        showWhatsappButton: boolean,
        footerNote?: string,
    ): React.ReactElement => (
        <Card className="flex flex-col justify-between">
            <div>
                <CardBanner>
                    <span className="inline-flex items-center gap-1.5 font-semibold text-[#1E293B]">
                        {icon}
                        <span>{title}</span>
                    </span>
                    <Badge variant={showWhatsappButton ? 'warning' : 'indigo'}>{badgeLabel}</Badge>
                </CardBanner>
                <CardContent className="pt-4">
                    {items.length === 0 ? (
                        <p className="py-4 text-center text-xs text-[#64748B]">{emptyText}</p>
                    ) : (
                        <div className="divide-y divide-[#F1F5F9]">
                            {items.map((item, idx) => (
                                <div key={item.user_id} className="flex items-center justify-between gap-3 py-2.5">
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            <span className="font-mono text-xs text-[#94A3B8]">
                                                #{idx + 1}
                                            </span>
                                            <span className="truncate text-sm font-medium text-[#0F172A]">
                                                {item.name}
                                            </span>
                                        </div>
                                        <p className="mt-0.5 pl-6 font-mono text-[11px] text-[#64748B]">
                                            {item.present_count}/{item.eligible_count} hadir ({item.attendance_rate.toFixed(0)}%)
                                        </p>
                                    </div>

                                    {showWhatsappButton && (
                                        item.whatsapp_url ? (
                                            <a
                                                href={item.whatsapp_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <Button type="button" variant="outline" size="sm" className="h-8 px-2.5 text-xs">
                                                    <MessageCircle className="h-3.5 w-3.5 text-[#047857]" />
                                                    <span>Sapa WA</span>
                                                </Button>
                                            </a>
                                        ) : (
                                            <span className="font-mono text-[10px] text-[#94A3B8]">
                                                No WA
                                            </span>
                                        )
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </div>
            {footerNote && (
                <div className="border-t border-dashed border-[#E2E8F0] px-4 py-2.5 font-mono text-[10px] text-[#64748B]">
                    {footerNote}
                </div>
            )}
        </Card>
    );

    return (
        <AuthenticatedLayout cellName={cellName}>
            <Head title="Analitik Kehadiran & Shepherd Radar" />

            <div className="space-y-8">
                <PageHeader
                    title="Analitik Kehadiran & Shepherd Radar"
                    description="Pantau tren kehadiran anggota 3 bulan terakhir dan temukan anggota Part serta Participant yang perlu disapa atau diundang bertumbuh."
                />

                {/* Filter Bar */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Filter className="h-3.5 w-3.5 text-[#64748B]" />
                            <span>FILTER PERIODE &amp; JENIS ACARA</span>
                        </span>
                        <span className="font-mono text-[11px] text-[#64748B]">
                            DEFAULT: 90 HARI TERAKHIR
                        </span>
                    </CardBanner>
                    <CardContent className="pt-4 pb-4">
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:max-w-xl">
                            <div>
                                <Label htmlFor="radar-period" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    RENTANG WAKTU
                                </Label>
                                <select
                                    id="radar-period"
                                    value={filters?.period ?? '90d'}
                                    onChange={(e) => applyFilters({ period: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="30d">30 Hari Terakhir</option>
                                    <option value="90d">3 Bulan Terakhir (90 Hari)</option>
                                    <option value="180d">6 Bulan Terakhir (180 Hari)</option>
                                    <option value="all">Semua Riwayat</option>
                                </select>
                            </div>

                            <div>
                                <Label htmlFor="radar-event-type" className="mb-1 block font-mono text-[11px] text-[#64748B]">
                                    JENIS ACARA
                                </Label>
                                <select
                                    id="radar-event-type"
                                    value={filters?.event_type_id ?? 'all'}
                                    onChange={(e) => applyFilters({ event_type_id: e.target.value })}
                                    className="flex h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1 text-xs text-[#1E293B] focus:border-[#4F46E5] focus:outline-none"
                                >
                                    <option value="all">Semua Jenis Acara</option>
                                    {eventTypes.map((t) => (
                                        <option key={t.id} value={String(t.id)}>
                                            {t.name} {!t.is_active ? '(Nonaktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* 1. KPI Summary Cards */}
                <section className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Card>
                        <CardBanner>
                            <span>TOTAL ACARA TERLAKSANA</span>
                            <CalendarCheck className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-3xl font-bold text-[#0F172A]">
                                {kpis?.total_events_held ?? 0}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">
                                Acara selesai / tercatat absensi dalam periode ini
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>RATA-RATA KEHADIRAN</span>
                            <TrendingUp className="h-3.5 w-3.5 text-[#4F46E5]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-3xl font-bold text-[#4338CA]">
                                {(kpis?.average_attendance_rate ?? 0).toFixed(1)}%
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">
                                Dihitung dari tanggal bergabung tiap anggota
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardBanner>
                            <span>RATA-RATA PARTICIPANT / SESI</span>
                            <UserPlus className="h-3.5 w-3.5 text-[#64748B]" />
                        </CardBanner>
                        <CardContent className="pt-4">
                            <div className="font-heading text-3xl font-bold text-[#0F172A]">
                                {(kpis?.average_newcomers_per_session ?? 0).toFixed(1)}
                            </div>
                            <p className="mt-1 text-xs text-[#64748B]">
                                Rata-rata tamu &amp; anggota baru hadir per acara
                            </p>
                        </CardContent>
                    </Card>
                </section>

                {/* 2. Recharts Attendance Tier Breakdown */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <BarChart3 className="h-3.5 w-3.5 text-[#4F46E5]" />
                            <span>TREN KEHADIRAN PER TIER (VITAL · PART · PARTICIPANT)</span>
                        </span>
                        <span className="font-mono text-[11px] text-[#64748B]">
                            {chartSeries.length} SESI
                        </span>
                    </CardBanner>
                    <CardContent className="pt-5">
                        {chartSeries.length === 0 ? (
                            <EmptyState
                                tag="BELUM ADA DATA"
                                title="Belum ada data kehadiran pada periode ini"
                                description="Catat absensi pada acara yang berlangsung atau selesai untuk melihat tren."
                            />
                        ) : (
                            <div className="h-72 w-full">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart data={chartSeries} margin={{ top: 10, right: 16, left: -12, bottom: 0 }}>
                                        <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" vertical={false} />
                                        <XAxis
                                            dataKey="event_date"
                                            tick={{ fill: '#64748B', fontSize: 11 }}
                                            axisLine={{ stroke: '#E2E8F0' }}
                                            tickLine={false}
                                        />
                                        <YAxis
                                            allowDecimals={false}
                                            tick={{ fill: '#64748B', fontSize: 11 }}
                                            axisLine={false}
                                            tickLine={false}
                                        />
                                        <Tooltip
                                            contentStyle={{
                                                backgroundColor: '#FFFFFF',
                                                borderColor: '#E2E8F0',
                                                borderRadius: '8px',
                                                fontSize: '12px',
                                            }}
                                        />
                                        <Legend wrapperStyle={{ fontSize: '12px' }} />
                                        <Bar dataKey="vital" name="Vital" stackId="a" fill="#1E293B" radius={[0, 0, 0, 0]} />
                                        <Bar dataKey="part" name="Part" stackId="a" fill="#4F46E5" radius={[0, 0, 0, 0]} />
                                        <Bar dataKey="participant" name="Participant" stackId="a" fill="#94A3B8" radius={[4, 4, 0, 0]} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* 3. Shepherd Radar — 4 Highlight Cards (Strictly Excluding Vital) */}
                <section className="space-y-4">
                    <div>
                        <h2 className="font-heading text-lg font-semibold text-[#0F172A]">
                            Shepherd Radar (Part &amp; Participant)
                        </h2>
                        <p className="text-xs text-[#64748B]">
                            Pelayan inti (Vital) dikecualikan agar tim penggembalaan fokus pada konsistensi Part dan penjangkauan Participant.
                        </p>
                    </div>

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {renderRadarListCard(
                            'Part — Top 5 Paling Rajin',
                            'TIER 2 · KONSISTEN',
                            <Award className="h-3.5 w-3.5 text-[#4F46E5]" />,
                            shepherdRadar?.part_top_5 ?? [],
                            'Belum ada data kehadiran anggota Part.',
                            false,
                        )}

                        {renderRadarListCard(
                            'Part — Bottom 5 Paling Jarang Hadir',
                            'PERLU DISAPA',
                            <AlertTriangle className="h-3.5 w-3.5 text-[#B45309]" />,
                            shepherdRadar?.part_bottom_5 ?? [],
                            'Belum ada anggota Part yang perlu tindak lanjut.',
                            true,
                        )}

                        {renderRadarListCard(
                            'Participant — Top 5 Paling Rajin',
                            'KANDIDAT PART',
                            <Sparkles className="h-3.5 w-3.5 text-[#4F46E5]" />,
                            shepherdRadar?.participant_top_5 ?? [],
                            'Belum ada data kehadiran Participant.',
                            false,
                            'Tamu yang konsisten hadir siap diajak bertumbuh ke tier Part.',
                        )}

                        {renderRadarListCard(
                            'Participant — Bottom 5 Paling Jarang Hadir',
                            'FOLLOW-UP (> 14 HARI)',
                            <AlertTriangle className="h-3.5 w-3.5 text-[#B45309]" />,
                            shepherdRadar?.participant_bottom_5 ?? [],
                            'Tidak ada Participant di atas 14 hari yang jarang hadir.',
                            true,
                            'Tamu baru yang bergabung < 14 hari terakhir otomatis dikecualikan (grace period).',
                        )}
                    </div>
                </section>

                {/* 4. Full Attendance Matrix Table */}
                <Card>
                    <CardBanner>
                        <span className="inline-flex items-center gap-1.5">
                            <Users className="h-3.5 w-3.5 text-[#64748B]" />
                            <span>MATRIKS KEHADIRAN LENGKAP ({filteredMatrixRows.length} ANGGOTA)</span>
                        </span>
                        <div className="relative w-56">
                            <Search className="pointer-events-none absolute top-2 left-2.5 h-3.5 w-3.5 text-[#94A3B8]" />
                            <Input
                                value={matrixSearch}
                                onChange={(e) => setMatrixSearch(e.target.value)}
                                placeholder="Filter nama di matriks..."
                                className="h-7 bg-white pl-8 text-xs"
                            />
                        </div>
                    </CardBanner>

                    {matrixEvents.length === 0 ? (
                        <CardContent className="py-8 text-center text-sm text-[#64748B]">
                            Belum ada acara dengan data absensi pada rentang waktu yang dipilih.
                        </CardContent>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-sm">
                                <thead className="border-b border-[#E2E8F0] bg-[#F1F5F9]">
                                    {table.getHeaderGroups().map((headerGroup) => (
                                        <tr key={headerGroup.id}>
                                            {headerGroup.headers.map((header) => (
                                                <th
                                                    key={header.id}
                                                    className="px-4 py-2.5 font-mono text-[11px] font-medium text-[#64748B] whitespace-nowrap"
                                                >
                                                    {header.isPlaceholder
                                                        ? null
                                                        : flexRender(
                                                              header.column.columnDef.header,
                                                              header.getContext(),
                                                          )}
                                                </th>
                                            ))}
                                        </tr>
                                    ))}
                                </thead>
                                <tbody className="divide-y divide-[#F1F5F9] bg-white">
                                    {table.getRowModel().rows.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#F8FAFC]">
                                            {row.getVisibleCells().map((cell) => (
                                                <td key={cell.id} className="px-4 py-2.5 whitespace-nowrap">
                                                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
