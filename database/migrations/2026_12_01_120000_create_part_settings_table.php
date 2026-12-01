<?php

use App\Enums\Part;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_settings', function (Blueprint $table) {
            $table->id();
            $table->string('part')->unique();
            $table->string('title_en')->nullable();
            $table->string('title_he')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_he')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('part_settings')->insert([
            [
                'part' => Part::Part1->value,
                'title_en' => 'Individual prompts',
                'title_he' => 'שאלות אישיות',
                'description_en' => 'Choose prompts and write on your own across three stages.',
                'description_he' => 'בחרו שאלות וכתבו לבד בשלושה שלבים.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'part' => Part::Part2->value,
                'title_en' => 'Group writing',
                'title_he' => 'כתיבה קבוצתית',
                'description_en' => 'Pick a group leader and members, then answer three shared prompts together.',
                'description_he' => 'בחרו מוביל קבוצה וחברים, ואז ענו יחד על שלוש שאלות משותפות.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'part' => Part::Part3->value,
                'title_en' => 'More individual prompts',
                'title_he' => 'עוד שאלות אישיות',
                'description_en' => 'Choose prompts and write on your own — same flow as Part 1.',
                'description_he' => 'בחרו שאלות וכתבו לבד — אותו תהליך כמו בחלק 1.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('part_settings');
    }
};
