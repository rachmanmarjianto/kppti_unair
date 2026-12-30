<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

/**
 * Dijalankan per proses karena `routes/web.php` memuat rute role dengan
 * `include_once`, sehingga hanya termuat sekali dalam satu proses PHP.
 */
#[RunTestsInSeparateProcesses]
class SertifikatPesertaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sertifikat_ganda_ditampilkan_bernomor_dan_dipisah_per_jenis(): void
    {
        $idpengguna = $this->loginSebagai(2);
        $this->buatSertifikat($idpengguna, 3, 'https://contoh.test/poster');
        $this->buatSertifikat($idpengguna, 1, 'https://contoh.test/narasumber');
        $this->buatSertifikat($idpengguna, 2, 'https://contoh.test/peserta-a');
        $this->buatSertifikat($idpengguna, 2, 'https://contoh.test/peserta-b');

        $this->get(route('peserta.sertifikat'))->assertOk()->assertSeeInOrder([
            'Sertifikat Peserta',
            'https://contoh.test/peserta-a', 'sertifikat_1',
            'https://contoh.test/peserta-b', 'sertifikat_2',
            'Sertifikat Narasumber',
            'https://contoh.test/narasumber', 'Download Sertifikat',
            'Sertifikat Poster',
            'https://contoh.test/poster', 'Download Sertifikat',
        ]);
    }

    public function test_jenis_yang_tidak_dimiliki_tidak_ditampilkan(): void
    {
        $this->buatSertifikat($this->loginSebagai(2), 2, 'https://contoh.test/peserta');

        $this->get(route('peserta.sertifikat'))->assertOk()
            ->assertSee('Download Sertifikat')
            ->assertDontSee('sertifikat_1')
            ->assertDontSee('Sertifikat Narasumber')
            ->assertDontSee('Sertifikat Poster');
    }

    public function test_link_kosong_tidak_ditampilkan(): void
    {
        $idpengguna = $this->loginSebagai(2);
        $this->buatSertifikat($idpengguna, 2, 'https://contoh.test/peserta');
        foreach ([null, '', '   '] as $linkKosong) {
            $this->buatSertifikat($idpengguna, 2, $linkKosong);
            $this->buatSertifikat($idpengguna, 3, $linkKosong);
        }

        $this->get(route('peserta.sertifikat'))->assertOk()
            ->assertSee('https://contoh.test/peserta')
            ->assertSee('Download Sertifikat')
            ->assertDontSee('sertifikat_')
            ->assertDontSee('Sertifikat Poster');
    }

    public function test_sertifikat_orang_lain_tidak_ditampilkan(): void
    {
        $this->buatSertifikat($this->buatPengguna(), 2, 'https://contoh.test/milik-orang-lain');
        $this->buatSertifikat($this->loginSebagai(2), 2, null);

        $this->get(route('peserta.sertifikat'))->assertOk()
            ->assertDontSee('https://contoh.test/milik-orang-lain')
            ->assertSee('Sertifikat Anda belum tersedia');
    }

    public function test_selain_role_peserta_tidak_dapat_mengakses(): void
    {
        $this->loginSebagai(4);

        $this->get(route('peserta.sertifikat'))->assertRedirect(route('login'));
    }

    private function buatPengguna(): int
    {
        return DB::table('pengguna')->insertGetId([
            'nama' => 'Uji Sertifikat',
            'email' => uniqid('uji-', true).'@example.test',
            'password' => 'tidak-dipakai',
            'is_deleted' => false,
        ], 'idpengguna');
    }

    private function buatSertifikat(int $idpengguna, int $jenis, ?string $link): void
    {
        DB::table('sertifikat')->insert([
            'idpengguna' => $idpengguna,
            'idjenis_sertifikat' => $jenis,
            'link_sertifikat' => $link,
        ]);
    }

    private function loginSebagai(int $idrole): int
    {
        $idpengguna = $this->buatPengguna();
        Auth::loginUsingId($idpengguna);

        $this->withSession(['userdata' => [
            'idpengguna' => $idpengguna,
            'nama' => 'Uji Sertifikat',
            'idinstitusi_asal' => null,
            'idrole_aktif' => $idrole,
        ]]);

        return $idpengguna;
    }
}
