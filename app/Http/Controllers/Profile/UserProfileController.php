<?php

declare(strict_types=1);

/**
 * Purpose: Powers the authenticated User Profile page (`/profile`) for FC R&D members & servants.
 * Domain Context: Provides account/role metadata, History Maker Vision & Mission context,
 *                 and tailored Vital Organ job descriptions exclusively for Tier 3 (`Vital`) servants.
 * Key Dependencies: `App\Enums\UserTier`, `App\Enums\VitalOrgan`, `App\Models\Cell`.
 */

namespace App\Http\Controllers\Profile;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Http\Controllers\Controller;
use App\Models\Cell;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserProfileController extends Controller
{
    /**
     * Tailored Indonesian job description responsibilities for each of the 5 Vital Organs.
     *
     * @return array{title: string, mandate: string, responsibilities: list<string>}
     */
    private function buildOrganJobDescription(VitalOrgan $organ): array
    {
        return match ($organ) {
            VitalOrgan::Brain => [
                'title' => 'Brain & Heart — Cell Leader',
                'mandate' => 'Memimpin arah visi komsel, pengajaran firman, pengawasan doa & pastoral, serta menjaga kesehatan seluruh organ pelayanan.',
                'responsibilities' => [
                    'Menjaga budaya keluarga rohani yang hangat, aman, dan berpusat pada Kristus.',
                    'Meninjau hasil evaluasi feedback anggota dan memimpin tindak lanjut permohonan Prayer & Care.',
                    'Mengawasi pengelolaan acara, keuangan sel, serta manajemen akun pengurus bersama Nervous System.',
                ],
            ],
            VitalOrgan::Lungs => [
                'title' => 'Lungs — Sie Event',
                'mandate' => 'Mengatur ritme, alur, dan ketepatan waktu acara komsel (90-minute run sheet) agar setiap pertemuan berjalan hidup dan tertib.',
                'responsibilities' => [
                    'Menyiapkan jadwal sesi acara, susunan run-sheet 90 menit, dan pembagian roster pelayan.',
                    'Menerbitkan dan membagikan 4-digit PIN acara agar anggota dapat mengisi feedback anonim.',
                    'Berkoordinasi dengan Brain dan Hands & Feet untuk kelancaran setiap gathering.',
                ],
            ],
            VitalOrgan::HandsAndFeet => [
                'title' => 'Hands & Feet — Sie Hospitality',
                'mandate' => 'Menyambut setiap jiwa baru dengan hangat, memantau kehadiran, dan menjangkau anggota yang membutuhkan perhatian.',
                'responsibilities' => [
                    'Menjadi wajah pertama yang menyambut peserta baru (Participant) agar merasa diterima seperti di rumah.',
                    'Mencatat kehadiran pertemuan dan menyapa anggota yang berhalangan hadir.',
                    'Menindaklanjuti kebutuhan sapaan personal dan dukungan doa anggota secara penuh kasih.',
                ],
            ],
            VitalOrgan::VascularSystem => [
                'title' => 'Vascular System — Treasurer / Bendahara',
                'mandate' => 'Mengelola aliran kas sel secara transparan, akuntabel, dan tertib audit untuk mendukung kebutuhan komsel & diakonia.',
                'responsibilities' => [
                    'Mencatat pemasukan dan pengeluaran dana sel (Kas Rutin, Dana Diakonia & Kado, Dana Acara Khusus).',
                    'Memastikan setiap transaksi pengeluaran dilengkapi dokumentasi bukti nota yang jelas.',
                    'Menyajikan laporan saldo kas secara transparan kepada Brain dan seluruh anggota Part.',
                ],
            ],
            VitalOrgan::NervousSystem => [
                'title' => 'Nervous System — Sie IT',
                'mandate' => 'Mengelola sistem data, analitik feedback anonim, serta menjaga keamanan privasi dan infrastruktur digital komsel.',
                'responsibilities' => [
                    'Menjaga kanal feedback 100% anonim agar anggota bebas menyampaikan masukan dengan rasa aman.',
                    'Mengolah tren kepuasan sesi acara dan menyajikan data analitik untuk evaluasi pengurus.',
                    'Mengelola akun akses pengurus & anggota bersama Brain melalui halaman Kelola Akun.',
                ],
            ],
        };
    }

    /**
     * Render the authenticated User Profile page.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $cell = $user->cell_id
            ? Cell::query()->find($user->cell_id)
            : Cell::query()->where('slug', 'fc-rnd')->first();

        $isVital = $user->tier === UserTier::Vital && $user->vital_organ !== null;
        $organJob = $isVital ? $this->buildOrganJobDescription($user->vital_organ) : null;

        return Inertia::render('Profile/Index', [
            'cellName' => $cell?->name ?? 'FC R&D',
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'tier' => $user->tier->value,
                'tier_label' => $user->tier->label(),
                'vital_organ' => $user->vital_organ?->value,
                'vital_organ_label' => $user->vital_organ?->label(),
                'is_whitelisted' => (bool) $user->is_whitelisted,
                'is_active' => (bool) $user->is_active,
                'created_at_formatted' => $user->created_at?->format('d M Y') ?? '-',
            ],
            'vitalJobDescription' => $organJob !== null ? [
                'title' => $organJob['title'],
                'mandate' => $organJob['mandate'],
                'responsibilities' => $organJob['responsibilities'],
                'permissions' => $user->vital_organ->permissions(),
            ] : null,
            'flashStatus' => $request->session()->get('status'),
        ]);
    }
}
