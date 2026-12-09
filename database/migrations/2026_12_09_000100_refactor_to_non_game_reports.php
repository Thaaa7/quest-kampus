<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('xp_transactions');

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->index();
            }
            if (Schema::hasColumn('users', 'xp')) {
                $table->dropColumn('xp');
            }
        });

        Schema::table('certificates', function (Blueprint $table) {
            if (Schema::hasColumn('certificates', 'xp_at_issue')) {
                $table->dropColumn('xp_at_issue');
            }
        });

        if (Schema::hasTable('certificates')) {
            DB::table('certificates')->where('serial', 'like', 'KQ-%')->get()->each(function ($cert) {
                DB::table('certificates')->where('id', $cert->id)->update([
                    'serial' => preg_replace('/^KQ-/', 'LFK-', $cert->serial),
                ]);
            });
        }

        if (! Schema::hasTable('reports')) {
            Schema::create('reports', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('room_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 20);
                $table->string('description', 200);
                $table->string('photo_before');
                $table->string('photo_after')->nullable();
                $table->string('photo_rejection')->nullable();
                // menunggu, sedang_dikerjakan, selesai, ditolak
                $table->string('status', 20)->default('menunggu')->index();
                $table->boolean('is_urgent')->default(false);
                $table->timestamp('urgent_at')->nullable();
                $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->string('technician_note', 500)->nullable();
                $table->string('flagged_reason')->nullable();
                $table->timestamp('flagged_at')->nullable();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->string('reject_reason')->nullable();
                $table->foreignId('audited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('audited_at')->nullable();
                $table->text('audit_note')->nullable();
                $table->timestamps();

                $table->index(['room_id', 'category', 'status']);
            });
        }

        if (! Schema::hasTable('report_confirmations')) {
            Schema::create('report_confirmations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['report_id', 'user_id']);
            });
        }

        if (Schema::hasTable('quests')) {
            $statusMap = [
                'active' => 'menunggu',
                'in_progress' => 'sedang_dikerjakan',
                'resolved' => 'selesai',
                'rejected' => 'ditolak',
            ];

            DB::table('quests')->orderBy('id')->get()->each(function ($q) use ($statusMap) {
                $status = $statusMap[$q->status] ?? 'menunggu';
                $number = $q->number ? preg_replace('/^KQ-/', 'LP-', $q->number) : null;

                DB::table('reports')->insert([
                    'id' => $q->id,
                    'number' => $number,
                    'room_id' => $q->room_id,
                    'reporter_id' => $q->reporter_id,
                    'category' => $q->category,
                    'description' => $q->description,
                    'photo_before' => $q->photo_before,
                    'photo_after' => $q->photo_after,
                    'photo_rejection' => null,
                    'status' => $status,
                    'is_urgent' => (bool) $q->is_raid_boss,
                    'urgent_at' => $q->raid_boss_at,
                    'technician_id' => $q->technician_id,
                    'started_at' => $q->started_at,
                    'resolved_at' => $q->resolved_at,
                    'technician_note' => $q->technician_note,
                    'flagged_reason' => $q->flagged_reason,
                    'flagged_at' => $q->flagged_at,
                    'rejected_by' => $status === 'ditolak' ? $q->moderator_id : null,
                    'rejected_at' => $status === 'ditolak' ? $q->moderated_at : null,
                    'reject_reason' => $q->reject_reason,
                    'audited_by' => $q->moderator_id,
                    'audited_at' => $q->moderated_at,
                    'audit_note' => $q->moderation_note,
                    'created_at' => $q->created_at,
                    'updated_at' => $q->updated_at,
                ]);
            });

            if (Schema::hasTable('quest_confirmations')) {
                DB::table('quest_confirmations')->orderBy('id')->get()->each(function ($c) {
                    DB::table('report_confirmations')->insert([
                        'id' => $c->id,
                        'report_id' => $c->quest_id,
                        'user_id' => $c->user_id,
                        'created_at' => $c->created_at,
                        'updated_at' => $c->updated_at,
                    ]);
                });
            }
        }

        Schema::dropIfExists('quest_confirmations');
        Schema::dropIfExists('quests');
    }

    public function down(): void
    {
        Schema::dropIfExists('report_confirmations');
        Schema::dropIfExists('reports');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
