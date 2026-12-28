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
        Schema::create('meja_regis', function (Blueprint $table) {
            $table->increments('idmeja_regis');
            $table->char('nomor_meja', 2)->nullable();
            $table->integer('idpengguna')->nullable();

            $table->foreign('idpengguna')->references('idpengguna')->on('pengguna');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meja_regis');
    }
};
