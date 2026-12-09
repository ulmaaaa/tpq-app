<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman_wali', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->cascadeOnDelete();
            $table->foreignId('wali_murid_id')->constrained('wali_murid')->restrictOnDelete();
            $table->timestamp('dikirim_pada')->useCurrent();
            $table->timestamps();

            $table->unique(['pengumuman_id', 'wali_murid_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_wali');
    }
};
