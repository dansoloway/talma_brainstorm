<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->text('body_en')->nullable()->after('body');
            $table->text('body_he')->nullable()->after('body_en');
            $table->text('details_en')->nullable()->after('details');
            $table->text('details_he')->nullable()->after('details_en');
        });

        Schema::table('part2_prompts', function (Blueprint $table) {
            $table->text('body_en')->nullable()->after('body');
            $table->text('body_he')->nullable()->after('body_en');
            $table->text('details_en')->nullable()->after('details');
            $table->text('details_he')->nullable()->after('details_en');
        });

        Schema::table('part2_responses', function (Blueprint $table) {
            $table->longText('body_en')->nullable()->after('body');
            $table->longText('body_he')->nullable()->after('body_en');
            $table->unsignedBigInteger('save_seq_en')->default(0)->after('save_seq');
            $table->unsignedBigInteger('save_seq_he')->default(0)->after('save_seq_en');
        });

        foreach (DB::table('prompts')->orderBy('id')->cursor() as $row) {
            $en = $row->language === 'he' ? null : $row->body;
            $he = $row->language === 'he' ? $row->body : null;
            $den = $row->language === 'he' ? null : $row->details;
            $dhe = $row->language === 'he' ? $row->details : null;

            DB::table('prompts')->where('id', $row->id)->update([
                'body_en' => $en,
                'body_he' => $he,
                'details_en' => $den,
                'details_he' => $dhe,
            ]);
        }

        foreach (DB::table('part2_prompts')->orderBy('id')->cursor() as $row) {
            $en = $row->language === 'he' ? null : $row->body;
            $he = $row->language === 'he' ? $row->body : null;
            $den = $row->language === 'he' ? null : $row->details;
            $dhe = $row->language === 'he' ? $row->details : null;

            DB::table('part2_prompts')->where('id', $row->id)->update([
                'body_en' => $en,
                'body_he' => $he,
                'details_en' => $den,
                'details_he' => $dhe,
            ]);
        }

        foreach (DB::table('part2_responses')->orderBy('id')->cursor() as $row) {
            DB::table('part2_responses')->where('id', $row->id)->update([
                'body_en' => $row->body,
                'body_he' => '',
                'save_seq_en' => $row->save_seq,
                'save_seq_he' => 0,
            ]);
        }

        // Legacy answers list → {en, he} map.
        foreach (DB::table('responses')->orderBy('id')->cursor() as $row) {
            $answers = json_decode($row->answers ?? 'null', true);
            $seqs = json_decode($row->answer_save_seqs ?? 'null', true);

            if (is_array($answers) && array_is_list($answers)) {
                $map = [
                    'en' => (string) ($answers[0] ?? $row->body ?? ''),
                    'he' => (string) ($answers[1] ?? ''),
                ];
            } elseif (is_array($answers) && (isset($answers['en']) || isset($answers['he']))) {
                $map = [
                    'en' => (string) ($answers['en'] ?? ''),
                    'he' => (string) ($answers['he'] ?? ''),
                ];
            } else {
                $map = [
                    'en' => (string) ($row->body ?? ''),
                    'he' => '',
                ];
            }

            if (is_array($seqs) && array_is_list($seqs)) {
                $seqMap = [
                    'en' => (int) ($seqs[0] ?? $row->save_seq ?? 0),
                    'he' => (int) ($seqs[1] ?? 0),
                ];
            } elseif (is_array($seqs) && (isset($seqs['en']) || isset($seqs['he']))) {
                $seqMap = [
                    'en' => (int) ($seqs['en'] ?? 0),
                    'he' => (int) ($seqs['he'] ?? 0),
                ];
            } else {
                $seqMap = [
                    'en' => (int) ($row->save_seq ?? 0),
                    'he' => 0,
                ];
            }

            $parts = array_values(array_filter(
                [$map['en'], $map['he']],
                static fn (string $t) => trim($t) !== '',
            ));

            DB::table('responses')->where('id', $row->id)->update([
                'answers' => json_encode($map, JSON_UNESCAPED_UNICODE),
                'answer_save_seqs' => json_encode($seqMap),
                'body' => implode("\n\n---\n\n", $parts),
                'save_seq' => max($seqMap['en'], $seqMap['he']),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('part2_responses', function (Blueprint $table) {
            $table->dropColumn(['body_en', 'body_he', 'save_seq_en', 'save_seq_he']);
        });

        Schema::table('part2_prompts', function (Blueprint $table) {
            $table->dropColumn(['body_en', 'body_he', 'details_en', 'details_he']);
        });

        Schema::table('prompts', function (Blueprint $table) {
            $table->dropColumn(['body_en', 'body_he', 'details_en', 'details_he']);
        });
    }
};
