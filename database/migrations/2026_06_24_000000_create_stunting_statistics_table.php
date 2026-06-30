<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stunting_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('nama_puskesmas');
            $table->string('kecamatan');
            $table->unsignedSmallInteger('tahun');

            $table->unsignedInteger('balita')->default(0);

            // BB/U
            $table->unsignedInteger('bbu_sk')->default(0);
            $table->unsignedInteger('bbu_k')->default(0);
            $table->unsignedInteger('bbu_n')->default(0);
            $table->unsignedInteger('bbu_rl')->default(0);

            // TB/U
            $table->unsignedInteger('tbu_sp')->default(0);
            $table->unsignedInteger('tbu_p')->default(0);
            $table->unsignedInteger('tbu_n')->default(0);
            $table->unsignedInteger('tbu_t')->default(0);

            // BB/TB
            $table->unsignedInteger('bbtb_gb')->default(0);
            $table->unsignedInteger('bbtb_gk')->default(0);
            $table->unsignedInteger('bbtb_n')->default(0);
            $table->unsignedInteger('bbtb_gl')->default(0);
            $table->unsignedInteger('bbtb_ob')->default(0);

            $table->unsignedInteger('stunting')->default(0);
            $table->unsignedInteger('wasting')->default(0);
            $table->unsignedInteger('underweight')->default(0);
            $table->decimal('prevalence', 5, 2)->default(0);

            $table->timestamps();

            $table->unique(['nama_puskesmas', 'tahun']);
            $table->index('tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stunting_statistics');
    }
};
