<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('floor_plans')) {
            Schema::create('floor_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('building_id')->constrained()->cascadeOnDelete();
                $table->tinyInteger('floor')->nullable();
                $table->string('image_path');
                $table->string('label', 100)->nullable();
                $table->timestamps();

                $table->index(['building_id', 'floor']);
            });
        }

        Schema::table('rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('rooms', 'qr_pin_x')) {
                $table->decimal('qr_pin_x', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('rooms', 'qr_pin_y')) {
                $table->decimal('qr_pin_y', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('rooms', 'qr_location_note')) {
                $table->string('qr_location_note', 150)->nullable();
            }
            if (! Schema::hasColumn('rooms', 'qr_needs_reprint')) {
                $table->boolean('qr_needs_reprint')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $cols = array_filter(['qr_pin_x', 'qr_pin_y', 'qr_location_note', 'qr_needs_reprint'], fn ($c) => Schema::hasColumn('rooms', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('floor_plans');
    }
};
