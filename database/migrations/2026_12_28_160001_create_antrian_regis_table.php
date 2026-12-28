<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('antrian_regis', function (Blueprint $table) {
            $table->increments('idantrian_regis');
            $table->string('kode_kontingen', 7)->nullable();
            $table->bigInteger('idinstitusi_asal')->nullable();
            $table->timestamp('created_at', 6)->nullable();
            $table->char('status', 1)->nullable()->comment("1: antri\n2: dipanggil\n3: sedang dilayani\n4: terlayani\n5: terlewat");
            $table->integer('dipanggil_oleh')->nullable();
            $table->smallInteger('panggilan_ke')->nullable();
            $table->integer('nomor_antrian')->nullable();

            $table->foreign('idinstitusi_asal')->references('idinstitusi_asal')->on('institusi_asal');
            $table->foreign('dipanggil_oleh')->references('idmeja_regis')->on('meja_regis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('antrian_regis');
    }
};
