<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->string('part', 16)->default('part1')->after('title');
            $table->index(['part', 'sort']);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->timestamp('part3_finished_at')->nullable()->after('finished_at');
        });

        Schema::create('response_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained()->cascadeOnDelete();
            $table->string('answer_language', 2);
            $table->string('kind', 8); // file | link
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('title')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['response_id', 'answer_language']);
        });

        Schema::create('part_accesses', function (Blueprint $table) {
            $table->id();
            $table->string('part', 16);
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['part', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_accesses');
        Schema::dropIfExists('response_attachments');

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('part3_finished_at');
        });

        Schema::table('stages', function (Blueprint $table) {
            $table->dropIndex(['part', 'sort']);
            $table->dropColumn('part');
        });
    }
};
