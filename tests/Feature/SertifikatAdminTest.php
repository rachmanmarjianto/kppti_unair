<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

/**
 * Dijalankan per proses karena `routes/web.php` memuat rute role dengan
 * `include_once`, sehingga hanya termuat sekali dalam satu proses PHP.
 */
#[RunTestsInSeparateProcesses]
class SertifikatAdminTest extends TestCase
{
    use DatabaseTransactions;

    private const LINK_AWAL = 'https://drive.google.com/file/d/uji-awal/view';

    private const LINK_BARU = 'https://drive.google.com/file/d/uji-baru/view';

    public function test_halaman_hanya_menampilkan_sertifikat_sesuai_jenis(): void
    {
        $idNarasumber = $this->buatSertifikat($this->buatPengguna('Uji Narasumber'), 1);
        $idPeserta = $this->buatSertifikat($this->buatPengguna('Uji Peserta'), 2);
        $this->loginSebagai(1);

        $narasumber = $this->get(route('admin.sertifikat.narasumber'))->assertOk()
            ->assertSee('Uji Narasumber')->assertSee(self::LINK_AWAL);
        $peserta = $this->get(route('admin.sertifikat.peserta'))->assertOk()->assertSee('Uji Peserta');

        $idDiNarasumber = $narasumber->viewData('sertifikatList')->pluck('idsertifikat');
        $idDiPeserta = $peserta->viewData('sertifikatList')->pluck('idsertifikat');
        $this->assertTrue($idDiNarasumber->contains($idNarasumber));
        $this->assertFalse($idDiNarasumber->contains($idPeserta));
        $this->assertTrue($idDiPeserta->contains($idPeserta));
        $this->assertFalse($idDiPeserta->contains($idNarasumber));
    }

    public function test_sertifikat_pengguna_terhapus_tidak_ditampilkan(): void
    {
        $idsertifikat = $this->buatSertifikat($this->buatPengguna('Uji Terhapus', true), 1);
        $this->loginSebagai(1);

        $response = $this->get(route('admin.sertifikat.narasumber'))->assertOk();

        $this->assertFalse($response->viewData('sertifikatList')->pluck('idsertifikat')->contains($idsertifikat));
    }

    public function test_admin_dapat_mengubah_link_satu_sertifikat_saja(): void
    {
        $idpengguna = $this->buatPengguna('Uji Ganda');
        $idDiubah = $this->buatSertifikat($idpengguna, 2);
        $idLain = $this->buatSertifikat($idpengguna, 2);
        $this->loginSebagai(1);

        $this->postJson(route('admin.sertifikat.update'), [
            'idsertifikat' => $idDiubah,
            'link_sertifikat' => self::LINK_BARU,
        ])->assertOk()->assertJsonPath('data.link_sertifikat', self::LINK_BARU);

        $this->assertDatabaseHas('sertifikat', ['idsertifikat' => $idDiubah, 'link_sertifikat' => self::LINK_BARU]);
        $this->assertDatabaseHas('sertifikat', ['idsertifikat' => $idLain, 'link_sertifikat' => self::LINK_AWAL]);
    }

    #[DataProvider('linkTidakValid')]
    public function test_link_tidak_valid_ditolak(string $link): void
    {
        $idsertifikat = $this->buatSertifikat($this->buatPengguna('Uji Validasi'), 1);
        $this->loginSebagai(1);

        $this->postJson(route('admin.sertifikat.update'), [
            'idsertifikat' => $idsertifikat,
            'link_sertifikat' => $link,
        ])->assertUnprocessable()->assertJsonValidationErrors('link_sertifikat');

        $this->assertDatabaseHas('sertifikat', ['idsertifikat' => $idsertifikat, 'link_sertifikat' => self::LINK_AWAL]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function linkTidakValid(): array
    {
        return [
            'kosong' => [''],
            'bukan url' => ['bukan-url'],
            'skema javascript' => ['javascript:alert(1)'],
            'lebih dari 500 karakter' => ['https://contoh.id/'.str_repeat('a', 500)],
        ];
    }

    public function test_sertifikat_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->loginSebagai(1);

        $this->postJson(route('admin.sertifikat.update'), [
            'idsertifikat' => 0,
            'link_sertifikat' => self::LINK_BARU,
        ])->assertNotFound()->assertJsonPath('message', 'Sertifikat tidak ditemukan.');
    }

    public function test_yang_belum_punya_sertifikat_tampil_paling_atas(): void
    {
        $idNarasumber = $this->buatNarasumber('5');
        $idDitolak = $this->buatNarasumber('6');
        $idPeserta = $this->buatPeserta();
        $this->loginSebagai(1);

        $narasumber = $this->get(route('admin.sertifikat.narasumber'))->assertOk()->assertSee('Belum ada')->viewData('sertifikatList');
        $peserta = $this->get(route('admin.sertifikat.peserta'))->assertOk()->viewData('sertifikatList');

        $this->assertTrue($narasumber->pluck('idpengguna')->contains($idNarasumber));
        $this->assertFalse($narasumber->pluck('idpengguna')->contains($idDitolak));
        $this->assertTrue($peserta->pluck('idpengguna')->contains($idPeserta));
        $this->assertNull($peserta->first()->link_sertifikat);
        $this->assertNotNull($peserta->last()->link_sertifikat);
    }

    public function test_submenu_poster_menampilkan_pemilik_dan_yang_belum_punya(): void
    {
        $idSubmit = $this->buatNarasumber('8');
        $this->buatFilePoster($idSubmit, true);
        $idTidakSubmit = $this->buatNarasumber('8');
        $idDiterima = $this->buatNarasumber('5');
        $idSertifikatPoster = $this->buatSertifikat($this->buatPengguna('Uji Poster'), 3);
        $idSertifikatPeserta = $this->buatSertifikat($this->buatPengguna('Uji Peserta'), 2);
        $this->loginSebagai(1);

        $daftar = $this->get(route('admin.sertifikat.poster'))->assertOk()
            ->assertSee('Sertifikat Poster')->viewData('sertifikatList');

        $this->assertTrue($daftar->pluck('idpengguna')->contains($idSubmit));
        $this->assertTrue($daftar->pluck('idpengguna')->contains($idTidakSubmit));
        $this->assertFalse($daftar->pluck('idpengguna')->contains($idDiterima));
        $this->assertTrue($daftar->pluck('idsertifikat')->contains($idSertifikatPoster));
        $this->assertFalse($daftar->pluck('idsertifikat')->contains($idSertifikatPeserta));
    }

    public function test_link_kosong_berstatus_belum_ada(): void
    {
        $this->loginSebagai(1);

        foreach ([null, '', '   '] as $linkKosong) {
            $nama = uniqid('Uji Link Kosong ');
            $idsertifikat = $this->buatSertifikat($this->buatPengguna($nama), 3);
            DB::table('sertifikat')->where('idsertifikat', $idsertifikat)->update(['link_sertifikat' => $linkKosong]);

            $html = $this->get(route('admin.sertifikat.poster'))->assertOk()->getContent();
            $baris = strstr(strstr($html, "<td>{$nama}</td>"), '</tr>', true);

            $this->assertStringContainsString('Belum ada', $baris);
            $this->assertStringNotContainsString('link-sertifikat', $baris);
        }
    }

    public function test_submenu_poster_membedakan_yang_submit_dan_tidak(): void
    {
        $idSubmit = $this->buatNarasumber('8');
        $idFile = $this->buatFilePoster($idSubmit, true);
        $idTidakSubmit = $this->buatNarasumber('8');
        $this->buatSertifikat($idTidakSubmit, 3);
        $idDihapus = $this->buatNarasumber('8');
        $this->buatFilePoster($idDihapus, false);
        $this->loginSebagai(1);

        $response = $this->get(route('admin.sertifikat.poster'))->assertOk()
            ->assertSee('Poster yang Disubmit')->assertSee('Tidak submit');
        $token = $response->viewData('tokenPoster');

        $response->assertSee(route('admin.narasumber.poster.unduh').'?token='.$token[$idSubmit], false);
        $this->assertFalse($token->has($idTidakSubmit));
        $this->assertFalse($token->has($idDihapus));

        Storage::fake('local')->put("poster/uji-{$idFile}.pdf", 'uji');
        $this->get(route('admin.narasumber.poster.unduh').'?token='.$token[$idSubmit])->assertOk()->assertDownload();
        $this->get(route('admin.sertifikat.peserta'))->assertOk()->assertDontSee('Poster yang Disubmit');
    }

    public function test_admin_dapat_menambah_link_dan_tidak_bisa_ganda(): void
    {
        $this->loginSebagai(1);
        $idPengirimPoster = $this->buatNarasumber('8');
        $this->buatFilePoster($idPengirimPoster, true);

        foreach ([1 => $this->buatNarasumber('5'), 2 => $this->buatPeserta(), 3 => $idPengirimPoster] as $jenis => $idpengguna) {
            $data = ['idpengguna' => $idpengguna, 'idjenis_sertifikat' => $jenis, 'link_sertifikat' => self::LINK_BARU];

            $idsertifikat = $this->postJson(route('admin.sertifikat.tambah'), $data)->assertOk()->json('data.idsertifikat');
            $this->assertDatabaseHas('sertifikat', $data + ['idsertifikat' => $idsertifikat]);

            $this->postJson(route('admin.sertifikat.tambah'), $data)->assertConflict();
            $this->assertSame(1, DB::table('sertifikat')->where('idpengguna', $idpengguna)->count());
        }
    }

    public function test_tidak_bisa_menambah_untuk_yang_tidak_berhak(): void
    {
        $idDitolak = $this->buatNarasumber('6');
        $this->loginSebagai(1);

        $this->postJson(route('admin.sertifikat.tambah'), [
            'idpengguna' => $idDitolak,
            'idjenis_sertifikat' => 1,
            'link_sertifikat' => self::LINK_BARU,
        ])->assertNotFound();
        $this->postJson(route('admin.sertifikat.tambah'), [
            'idpengguna' => $idDitolak,
            'idjenis_sertifikat' => 4,
            'link_sertifikat' => 'bukan-url',
        ])->assertJsonValidationErrors(['idjenis_sertifikat', 'link_sertifikat']);

        $this->assertDatabaseMissing('sertifikat', ['idpengguna' => $idDitolak]);
    }

    public function test_selain_admin_tidak_dapat_mengakses(): void
    {
        $idsertifikat = $this->buatSertifikat($this->buatPengguna('Uji Akses'), 1);

        $this->loginSebagai(2);
        $this->get(route('admin.sertifikat.narasumber'))->assertRedirect(route('login'));

        $this->loginSebagai(2);
        $this->post(route('admin.sertifikat.tambah'), [])->assertRedirect(route('login'));

        $this->loginSebagai(2);
        $this->post(route('admin.sertifikat.update'), [
            'idsertifikat' => $idsertifikat,
            'link_sertifikat' => self::LINK_BARU,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('sertifikat', ['idsertifikat' => $idsertifikat, 'link_sertifikat' => self::LINK_AWAL]);
    }

    private function buatPengguna(string $nama, bool $isDeleted = false): int
    {
        return DB::table('pengguna')->insertGetId([
            'nama' => $nama,
            'email' => uniqid('uji-', true).'@example.test',
            'password' => 'tidak-dipakai',
            'is_deleted' => $isDeleted,
        ], 'idpengguna');
    }

    private function buatNarasumber(string $statusAjuan): int
    {
        $idpengguna = $this->buatPengguna('Uji Narasumber Tanpa Sertifikat');
        DB::table('narasumber')->insert(['idpengguna' => $idpengguna, 'status_ajuan' => $statusAjuan]);

        return $idpengguna;
    }

    private function buatFilePoster(int $idpengguna, bool $aktif): int
    {
        $idposter = DB::table('poster')->insertGetId([
            'idnarasumber' => DB::table('narasumber')->where('idpengguna', $idpengguna)->value('idnarasumber'),
        ], 'idposter');
        $idfile = DB::table('file')->insertGetId(['idref' => $idposter, 'idref_tabel' => 2, 'status' => $aktif], 'idfile');
        DB::table('file')->where('idfile', $idfile)->update(['path_file' => "poster/uji-{$idfile}.pdf"]);

        return $idfile;
    }

    private function buatPeserta(): int
    {
        $idpengguna = $this->buatPengguna('Uji Peserta Tanpa Sertifikat');
        DB::table('peserta')->insert(['idpengguna' => $idpengguna, 'idjabatan' => DB::table('jabatan')->value('idjabatan')]);
        DB::table('role_pengguna')->insert(['idpengguna' => $idpengguna, 'idrole' => 2, 'status' => true]);

        return $idpengguna;
    }

    private function buatSertifikat(int $idpengguna, int $jenis): int
    {
        return DB::table('sertifikat')->insertGetId([
            'idpengguna' => $idpengguna,
            'idjenis_sertifikat' => $jenis,
            'link_sertifikat' => self::LINK_AWAL,
        ], 'idsertifikat');
    }

    private function loginSebagai(int $idrole): void
    {
        $idpengguna = $this->buatPengguna('Uji Login');
        Auth::loginUsingId($idpengguna);

        $this->withSession(['userdata' => [
            'idpengguna' => $idpengguna,
            'nama' => 'Uji Login',
            'idinstitusi_asal' => null,
            'idrole_aktif' => $idrole,
        ]]);
    }
}
