<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SertifikatAdminController extends Controller
{
    /**
     * Nilai `sertifikat.idjenis_sertifikat`.
     */
    private const JENIS_NARASUMBER = 1;

    private const JENIS_PESERTA = 2;

    /**
     * Submenu "Narasumber" — daftar sertifikat narasumber.
     */
    public function narasumberIndex(): View
    {
        return $this->tampilDaftar(self::JENIS_NARASUMBER, 'narasumber', 'Narasumber');
    }

    /**
     * Submenu "Peserta" — daftar sertifikat peserta.
     */
    public function pesertaIndex(): View
    {
        return $this->tampilDaftar(self::JENIS_PESERTA, 'peserta', 'Peserta');
    }

    /**
     * Tambah sertifikat untuk peserta/narasumber yang belum memilikinya.
     * Baris pengguna dikunci agar dua admin yang menyimpan bersamaan tidak
     * menghasilkan sertifikat ganda.
     */
    public function tambah(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idpengguna' => ['required', 'integer'],
            'idjenis_sertifikat' => ['required', 'integer', Rule::in([self::JENIS_NARASUMBER, self::JENIS_PESERTA])],
            'link_sertifikat' => $this->aturanLink(),
        ], $this->pesanValidasiLink());

        $idpengguna = (int) $validated['idpengguna'];
        $jenisSertifikat = (int) $validated['idjenis_sertifikat'];

        try {
            return DB::transaction(function () use ($idpengguna, $jenisSertifikat, $validated): JsonResponse {
                $pengguna = DB::table('pengguna')
                    ->where('idpengguna', $idpengguna)
                    ->where('is_deleted', false)
                    ->lockForUpdate()
                    ->first();

                if (! $pengguna || ! $this->idPenggunaBerhak($jenisSertifikat)->contains($idpengguna)) {
                    return $this->jsonResponse(404, 'Penerima sertifikat tidak ditemukan.');
                }

                $sudahAda = DB::table('sertifikat')
                    ->where('idpengguna', $idpengguna)
                    ->where('idjenis_sertifikat', $jenisSertifikat)
                    ->exists();

                if ($sudahAda) {
                    return $this->jsonResponse(409, 'Sertifikat untuk orang ini sudah ada. Muat ulang halaman untuk melihat data terbaru.');
                }

                $idsertifikat = DB::table('sertifikat')->insertGetId([
                    'idpengguna' => $idpengguna,
                    'idjenis_sertifikat' => $jenisSertifikat,
                    'link_sertifikat' => $validated['link_sertifikat'],
                ], 'idsertifikat');

                return $this->jsonResponse(200, 'Link sertifikat berhasil ditambahkan.', [
                    'idsertifikat' => $idsertifikat,
                    'link_sertifikat' => $validated['link_sertifikat'],
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->jsonResponse(500, 'Gagal menyimpan link sertifikat. Silakan coba lagi.');
        }
    }

    /**
     * Ubah tautan satu sertifikat. Dipakai bersama oleh kedua submenu.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idsertifikat' => ['required', 'integer'],
            'link_sertifikat' => $this->aturanLink(),
        ], $this->pesanValidasiLink());

        try {
            $sertifikat = DB::table('sertifikat')
                ->where('idsertifikat', $validated['idsertifikat'])
                ->first();

            if (! $sertifikat) {
                return $this->jsonResponse(404, 'Sertifikat tidak ditemukan.');
            }

            DB::table('sertifikat')
                ->where('idsertifikat', $sertifikat->idsertifikat)
                ->update(['link_sertifikat' => $validated['link_sertifikat']]);
        } catch (\Throwable $e) {
            report($e);

            return $this->jsonResponse(500, 'Gagal menyimpan link sertifikat. Silakan coba lagi.');
        }

        return $this->jsonResponse(200, 'Link sertifikat berhasil diperbarui.', [
            'idsertifikat' => $sertifikat->idsertifikat,
            'link_sertifikat' => $validated['link_sertifikat'],
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function aturanLink(): array
    {
        return ['required', 'string', 'max:500', 'url:http,https'];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasiLink(): array
    {
        return [
            'link_sertifikat.required' => 'Link sertifikat wajib diisi.',
            'link_sertifikat.max' => 'Link sertifikat maksimal 500 karakter.',
            'link_sertifikat.url' => 'Link sertifikat harus berupa URL yang diawali http:// atau https://.',
        ];
    }

    /**
     * idpengguna yang seharusnya memiliki sertifikat jenis ini: narasumber
     * yang ajuannya diterima, atau seluruh peserta aktif.
     *
     * @return Collection<int, int>
     */
    private function idPenggunaBerhak(int $jenisSertifikat): Collection
    {
        return $jenisSertifikat === self::JENIS_NARASUMBER
            ? $this->idPenggunaNarasumberDiterima()
            : $this->pesertaAktifQuery()->pluck('p.idpengguna');
    }

    /**
     * Render daftar satu jenis sertifikat: satu baris per sertifikat (seorang
     * pengguna bisa memiliki lebih dari satu), ditambah satu baris untuk
     * setiap orang yang berhak tetapi belum punya. Yang belum punya link
     * ditampilkan paling atas.
     */
    private function tampilDaftar(int $jenisSertifikat, string $submenu, string $labelJenis): View
    {
        $menu = 'sertifikat';

        $sertifikatList = DB::table('sertifikat as s')
            ->join('pengguna as p', 'p.idpengguna', '=', 's.idpengguna')
            ->leftJoin('institusi_asal as i', 'i.idinstitusi_asal', '=', 'p.idinstitusi_asal')
            ->where('s.idjenis_sertifikat', $jenisSertifikat)
            ->where('p.is_deleted', false)
            ->select('s.idsertifikat', 's.link_sertifikat', 'p.idpengguna', 'p.nama', 'i.nama_institusi')
            ->orderBy('p.nama')
            ->orderBy('s.idsertifikat')
            ->get();

        $idBelumPunya = $this->idPenggunaBerhak($jenisSertifikat)->diff($sertifikatList->pluck('idpengguna'));

        $belumPunyaList = DB::table('pengguna as p')
            ->leftJoin('institusi_asal as i', 'i.idinstitusi_asal', '=', 'p.idinstitusi_asal')
            ->whereIn('p.idpengguna', $idBelumPunya)
            ->where('p.is_deleted', false)
            ->select('p.idpengguna', 'p.nama', 'i.nama_institusi')
            ->selectRaw('null as idsertifikat, null as link_sertifikat')
            ->orderBy('p.nama')
            ->get();

        [$tanpaLink, $denganLink] = $belumPunyaList->concat($sertifikatList)
            ->partition(fn (object $baris): bool => blank($baris->link_sertifikat));

        $sertifikatList = $tanpaLink->concat($denganLink);
        $jumlahTanpaLink = $tanpaLink->count();

        return view('admin.sertifikat', compact('menu', 'submenu', 'labelJenis', 'jenisSertifikat', 'sertifikatList', 'jumlahTanpaLink'));
    }
}
