<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Sebagian kode ruangan FTK tidak memuat lantai (FTK.H.01, FTK ILKOM.A.02). Lantai dikosongkan, bukan ditebak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('floor')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('floor')->default(1)->nullable(false)->change();
        });
    }
};
