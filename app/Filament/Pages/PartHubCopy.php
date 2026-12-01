<?php

namespace App\Filament\Pages;

use App\Enums\Part;
use App\Models\PartSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class PartHubCopy extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?string $navigationLabel = 'Part descriptions';

    protected static ?string $title = 'Part descriptions';

    protected static string|\UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 10;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $state = [];

        foreach (Part::cases() as $part) {
            $setting = PartSetting::forPart($part);
            $state[$part->value] = [
                'title_en' => $setting->title_en,
                'title_he' => $setting->title_he,
                'description_en' => $setting->description_en,
                'description_he' => $setting->description_he,
            ];
        }

        $this->form->fill($state);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->operation('edit')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Part 1')
                ->description('Shown on the participant hub card when Part 1 is available.')
                ->schema($this->partFields('part1')),
            Section::make('Part 2')
                ->description('Shown on the participant hub card when Part 2 is available.')
                ->schema($this->partFields('part2')),
            Section::make('Part 3')
                ->description('Shown on the participant hub card when Part 3 is available.')
                ->schema($this->partFields('part3')),
        ]);
    }

    /** @return array<int, TextInput|Textarea> */
    private function partFields(string $part): array
    {
        return [
            TextInput::make("{$part}.title_en")
                ->label('Title (English)')
                ->required()
                ->maxLength(120),
            TextInput::make("{$part}.title_he")
                ->label('Title (Hebrew)')
                ->required()
                ->maxLength(120)
                ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'he']),
            Textarea::make("{$part}.description_en")
                ->label('Description (English)')
                ->required()
                ->rows(3)
                ->columnSpanFull(),
            Textarea::make("{$part}.description_he")
                ->label('Description (Hebrew)')
                ->required()
                ->rows(3)
                ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'he'])
                ->columnSpanFull(),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (Part::cases() as $part) {
            $row = $state[$part->value] ?? [];

            PartSetting::query()->updateOrCreate(
                ['part' => $part->value],
                [
                    'title_en' => trim((string) ($row['title_en'] ?? '')),
                    'title_he' => trim((string) ($row['title_he'] ?? '')),
                    'description_en' => trim((string) ($row['description_en'] ?? '')),
                    'description_he' => trim((string) ($row['description_he'] ?? '')),
                ],
            );
        }

        Notification::make()
            ->title('Part descriptions saved')
            ->success()
            ->send();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFormContentComponent(),
        ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Save')
                        ->submit('save')
                        ->keyBindings(['mod+s']),
                ]),
            ]);
    }
}
