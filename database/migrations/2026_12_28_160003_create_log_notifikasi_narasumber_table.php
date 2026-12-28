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
        Schema::create('log_notifikasi_narasumber', function (Blueprint $table) {
            $table->increments('idlog_notifikasi_narasumber');
            $table->integer('idnarasumber')->nullable();
            $table->text('pesan_1')->nullable();
            $table->text('pesan_2')->nullable();
            $table->text('pesan_3')->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->timestamp('created_at', 6)->nullable();
            $table->integer('created_by')->nullable();

            $table->foreign('idnarasumber')->references('idnarasumber')->on('narasumber');
            $table->foreign('created_by')->references('idpengguna')->on('pengguna');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_notifikasi_narasumber');
    }
};
