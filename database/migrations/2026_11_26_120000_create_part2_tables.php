<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort')->default(0)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('part2_prompts', function (Blueprint $table) {
            $table->id();
            $table->text('body');
            $table->text('details')->nullable();
            $table->string('language', 2)->default('en');
            $table->unsignedInteger('sort')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('part2_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_participant_id')->constrained('participants')->restrictOnDelete();
            $table->foreignId('leader_staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('created_by_participant_id');
        });

        Schema::create('part2_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part2_group_id')->constrained('part2_groups')->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['part2_group_id', 'staff_member_id']);
        });

        Schema::create('part2_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part2_group_id')->constrained('part2_groups')->cascadeOnDelete();
            $table->foreignId('part2_prompt_id')->constrained('part2_prompts')->restrictOnDelete();
            $table->text('prompt_body_snapshot');
            $table->longText('body');
            $table->unsignedBigInteger('save_seq')->default(0);
            $table->timestamp('last_saved_at')->nullable();
            $table->timestamps();

            $table->unique(['part2_group_id', 'part2_prompt_id']);
            $table->index(['part2_prompt_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part2_responses');
        Schema::dropIfExists('part2_group_members');
        Schema::dropIfExists('part2_groups');
        Schema::dropIfExists('part2_prompts');
        Schema::dropIfExists('staff_members');
    }
};
