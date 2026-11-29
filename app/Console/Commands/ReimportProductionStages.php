<?php

namespace App\Console\Commands;

use App\Enums\Part;
use App\Models\Prompt;
use App\Models\Response;
use App\Models\Stage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReimportProductionStages extends Command
{
    protected $signature = 'stages:reimport-production
        {--path=database/data/production-stages.json : Path to the stages JSON file}
        {--wipe : Delete existing Part 1 stages (and their prompts) before import}
        {--force : Required with --wipe when responses exist}';

    protected $description = 'Wipe stale Part 1 stages and reimport bilingual titles from the export JSON';

    public function handle(): int
    {
        $path = base_path($this->option('path'));
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $stages = $payload['stages'] ?? null;
        if (! is_array($stages) || $stages === []) {
            $this->error('No stages found in JSON.');

            return self::FAILURE;
        }

        $part1 = Stage::query()->forPart(Part::Part1);
        $stageIds = (clone $part1)->pluck('id');
        $responseCount = Response::query()->whereIn('stage_id', $stageIds)->count();
        $promptCount = Prompt::query()->whereIn('stage_id', $stageIds)->count();

        if ($this->option('wipe')) {
            if ($responseCount > 0 && ! $this->option('force')) {
                $this->error("Refusing to wipe: {$responseCount} response(s) exist. Pass --force to override.");

                return self::FAILURE;
            }

            DB::transaction(function () use ($stageIds) {
                if ($stageIds->isNotEmpty()) {
                    Response::query()->whereIn('stage_id', $stageIds)->delete();
                    Prompt::query()->whereIn('stage_id', $stageIds)->delete();
                    Stage::query()->whereIn('id', $stageIds)->delete();
                }
            });

            $this->info("Wiped Part 1 stages ({$stageIds->count()}), prompts ({$promptCount}), responses ({$responseCount}).");
        }

        DB::transaction(function () use ($stages) {
            foreach ($stages as $row) {
                Stage::create([
                    'part' => $row['part'] ?? Part::Part1->value,
                    'sort' => (int) ($row['sort'] ?? 0),
                    'title_en' => trim((string) ($row['title_en'] ?? '')),
                    'title_he' => trim((string) ($row['title_he'] ?? '')),
                ]);
            }
        });

        $this->info('Imported '.count($stages).' bilingual stages.');
        foreach (Stage::query()->forPart(Part::Part1)->ordered()->get() as $stage) {
            $this->line("  {$stage->sort}. EN={$stage->title_en} | HE={$stage->title_he}");
        }

        return self::SUCCESS;
    }
}
