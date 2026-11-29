<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->string('title_en')->nullable()->after('title');
            $table->string('title_he')->nullable()->after('title_en');
        });

        foreach (DB::table('stages')->orderBy('id')->cursor() as $row) {
            DB::table('stages')->where('id', $row->id)->update([
                'title_en' => $row->title,
                'title_he' => null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->dropColumn(['title_en', 'title_he']);
        });
    }
};
