<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Akun Instagram event (tanpa "@"), mis. "milf.blading" — dipakai pengingat tag di tombol Share hasil final.
            $table->string('instagram', 64)->nullable()->after('logo');
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn('instagram'));
    }
};
