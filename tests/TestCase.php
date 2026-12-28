<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tes berjalan di database lokal developer (lihat `phpunit.xml`), jadi
     * pakai `DatabaseTransactions` — JANGAN `RefreshDatabase`, karena akan
     * menghapus seluruh tabel. Tes dihentikan bila host bukan mesin lokal.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $koneksi = $app['config']['database.default'];
        $host = $app['config']["database.connections.{$koneksi}.host"];

        if (! in_array($host, ['127.0.0.1', 'localhost'], true)) {
            throw new \RuntimeException('Tes dihentikan: host database bukan mesin lokal.');
        }

        return $app;
    }
}
