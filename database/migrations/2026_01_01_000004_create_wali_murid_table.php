<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wali_murid', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('hubungan', ['ayah', 'ibu', 'wali']);
            $table->string('no_wa', 20);
            $table->text('alamat')->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wali_murid');
    }
};
