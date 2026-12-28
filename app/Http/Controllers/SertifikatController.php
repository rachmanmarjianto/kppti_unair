<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SertifikatController extends Controller
{
    /**
     * Label tiap nilai `sertifikat.idjenis_sertifikat`, sesuai urutan tampil.
     *
     * @var array<int, string>
     */
    private const LABEL_JENIS = [
        2 => 'Sertifikat Peserta',
        1 => 'Sertifikat Narasumber',
    ];

    /**
     * Daftar sertifikat milik pengguna yang sedang login, dikelompokkan per
     * jenis. Jenis yang tidak dimiliki dan baris tanpa link tidak ditampilkan.
     */
    public function index(): View
    {
        $menu = 'sertifikat';
        $submenu = '';

        $sertifikatPerJenis = DB::table('sertifikat')
            ->where('idpengguna', session('userdata')['idpengguna'])
            ->whereNotNull('link_sertifikat')
            ->where('link_sertifikat', '<>', '')
            ->orderBy('idsertifikat')
            ->get()
            ->groupBy('idjenis_sertifikat');

        $kelompokSertifikat = collect(self::LABEL_JENIS)
            ->map(fn (string $label, int $jenis): array => [
                'label' => $label,
                'links' => $sertifikatPerJenis->get($jenis, collect())->pluck('link_sertifikat'),
            ])
            ->filter(fn (array $kelompok): bool => $kelompok['links']->isNotEmpty());

        return view('peserta.sertifikat', compact('menu', 'submenu', 'kelompokSertifikat'));
    }
}
