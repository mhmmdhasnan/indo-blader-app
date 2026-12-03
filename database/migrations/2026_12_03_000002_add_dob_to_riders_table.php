<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal lahir rider. Usia dihitung dari sini (Rider::age); kolom `age` lama tetap sebagai
     * cadangan untuk rider yang belum mengisi tanggal lahir. Sengaja tidak di-backfill dari registrasi:
     * importer kadang membuat tanggal lahir perkiraan (1 Januari) dari usia.
     */
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->date('dob')->nullable()->after('age');
        });
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn('dob');
        });
    }
};
