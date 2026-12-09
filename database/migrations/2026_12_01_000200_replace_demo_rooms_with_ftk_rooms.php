<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Ganti 12 ruangan contoh dengan ruangan asli FTK Undiksha (database/data/ruangan-ftk.php).
 * Ruangan lama diubah di tempat, jadi laporan, konfirmasi, XP, dan token QR-nya tetap utuh.
 * Ruangan asli yang belum ada dibuat baru. Database kosong tidak disentuh: seeder yang mengisinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        $data = require database_path('data/ruangan-ftk.php');
        $legacy = DB::table('rooms')->whereIn('code', array_keys($data['legacy']))->pluck('id', 'code');
        if ($legacy->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($data, $legacy) {
            $now = now();
            $buildingIds = [];
            foreach ($data['buildings'] as $code => $name) {
                $existing = DB::table('buildings')->where('code', $code)->first();
                if ($existing) {
                    DB::table('buildings')->where('id', $existing->id)->update(['name' => $name, 'updated_at' => $now]);
                    $buildingIds[$code] = $existing->id;
                } else {
                    $buildingIds[$code] = DB::table('buildings')->insertGetId(['code' => $code, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
                }
            }

            $rooms = collect($data['rooms'])->keyBy(fn ($r) => $r[1]);
            foreach ($data['legacy'] as $old => $new) {
                if (! isset($legacy[$old])) {
                    continue;
                }
                [$building, $code, $name, $floor] = $rooms[$new];
                DB::table('rooms')->where('id', $legacy[$old])->update([
                    'building_id' => $buildingIds[$building], 'code' => $code, 'name' => $name, 'floor' => $floor, 'updated_at' => $now,
                ]);
                // Catatan moderasi/audit data contoh menyebut kode lama.
                if (Schema::hasTable('reports')) {
                    DB::update('UPDATE reports SET audit_note = REPLACE(audit_note, ?, ?) WHERE room_id = ? AND audit_note IS NOT NULL', [$old, $code, $legacy[$old]]);
                } elseif (Schema::hasTable('quests')) {
                    DB::update('UPDATE quests SET moderation_note = REPLACE(moderation_note, ?, ?) WHERE room_id = ? AND moderation_note IS NOT NULL', [$old, $code, $legacy[$old]]);
                }
            }

            foreach ($rooms as $code => [$building, , $name, $floor]) {
                if (DB::table('rooms')->where('code', $code)->doesntExist()) {
                    DB::table('rooms')->insert([
                        'building_id' => $buildingIds[$building], 'code' => $code, 'name' => $name, 'floor' => $floor,
                        'qr_token' => Str::lower(Str::random(24)), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            // Deskripsi data contoh yang menyebut perpustakaan atau toilet, karena ruangannya kini lab dan ruang kuliah.
            $texts = [
                'Wi-Fi tidak terhubung di area baca' => 'Wi-Fi tidak terhubung di ruangan',
                'Kran wastafel bocor terus' => 'Wastafel di depan lab bocor terus',
                'Toilet tidak bisa disiram' => 'Keran air di depan lab macet',
                'Stopkontak meja baca mati' => 'Stopkontak meja mati',
            ];
            foreach ($texts as $from => $to) {
                if (Schema::hasTable('reports')) {
                    DB::table('reports')->whereIn('room_id', $legacy->values())->where('description', $from)->update(['description' => $to]);
                } elseif (Schema::hasTable('quests')) {
                    DB::table('quests')->whereIn('room_id', $legacy->values())->where('description', $from)->update(['description' => $to]);
                }
            }

            // Gedung contoh yang sekarang kosong (Gedung A, Perpustakaan) dihapus. Gedung buatan admin yang masih berisi ruangan dibiarkan.
            DB::table('buildings')->whereNotIn('code', array_keys($data['buildings']))
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('rooms')->whereColumn('rooms.building_id', 'buildings.id'))
                ->delete();
        });
    }

    public function down(): void
    {
        // Perubahan data satu arah: ruangan contoh tidak dikembalikan.
    }
};
