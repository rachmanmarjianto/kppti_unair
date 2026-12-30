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
        3 => 'Sertifikat Poster',
    ];

    /**
     * Daftar sertifikat milik pengguna yang sedang login, dikelompokkan per
     * jenis. Jenis yang tidak dimiliki dan baris yang linknya kosong
     * (null, string kosong, atau hanya spasi) tidak ditampilkan.
     */
    public function index(): View
    {
        $menu = 'sertifikat';
        $submenu = '';

        $sertifikatPerJenis = DB::table('sertifikat')
            ->where('idpengguna', session('userdata')['idpengguna'])
            ->orderBy('idsertifikat')
            ->get()
            ->filter(fn (object $sertifikat): bool => filled($sertifikat->link_sertifikat))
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
