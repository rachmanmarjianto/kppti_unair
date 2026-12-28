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
        Schema::create('log_antrian_regis', function (Blueprint $table) {
            $table->increments('idlog_antrian_regis');
            $table->char('status', 1)->nullable();
            $table->timestamp('done_at', 6)->nullable();
            $table->integer('done_by')->nullable();
            $table->integer('idantrian_regis')->nullable();

            $table->foreign('done_by')->references('idmeja_regis')->on('meja_regis');
            $table->foreign('idantrian_regis')->references('idantrian_regis')->on('antrian_regis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_antrian_regis');
    }
};
