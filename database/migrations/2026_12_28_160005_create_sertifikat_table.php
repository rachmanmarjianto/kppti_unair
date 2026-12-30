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
        Schema::create('sertifikat', function (Blueprint $table) {
            $table->bigIncrements('idsertifikat');
            $table->smallInteger('idjenis_sertifikat')->nullable()->comment("1: Narasumber;\n2: Peserta;\n3: Poster");
            $table->bigInteger('idpengguna')->nullable();
            $table->string('link_sertifikat', 500)->nullable();

            $table->foreign('idpengguna')->references('idpengguna')->on('pengguna');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sertifikat');
    }
};
