<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $existing = [];

        if (Schema::hasTable('part_accesses') && Schema::hasColumn('part_accesses', 'participant_id')) {
            $existing = DB::table('part_accesses')
                ->join('participants', 'participants.id', '=', 'part_accesses.participant_id')
                ->whereNotNull('participants.email')
                ->where('participants.email', '!=', '')
                ->get(['part_accesses.part', 'participants.email'])
                ->map(fn ($row) => [
                    'part' => $row->part,
                    'email' => strtolower(trim($row->email)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->unique(fn ($row) => $row['part'].'|'.$row['email'])
                ->values()
                ->all();
        }

        Schema::dropIfExists('part_accesses');

        Schema::create('part_accesses', function (Blueprint $table) {
            $table->id();
            $table->string('part', 16);
            $table->string('email');
            $table->timestamps();
            $table->unique(['part', 'email']);
        });

        if ($existing !== []) {
            DB::table('part_accesses')->insert($existing);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('part_accesses');

        Schema::create('part_accesses', function (Blueprint $table) {
            $table->id();
            $table->string('part', 16);
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['part', 'participant_id']);
        });
    }
};
