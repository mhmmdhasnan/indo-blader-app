<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rider bisa punya lebih dari satu kategori. `category` (enum) tetap menjadi kategori utama
     * (dipakai filter lama & peringkat); `categories` menyimpan semua pilihan rider.
     */
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->json('categories')->nullable()->after('category');
        });

        DB::statement("UPDATE riders SET categories = JSON_ARRAY(category) WHERE categories IS NULL");
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn('categories');
        });
    }
};
