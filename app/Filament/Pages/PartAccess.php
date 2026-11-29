<?php

namespace App\Filament\Pages;

use App\Enums\Part;
use App\Models\PartAccess as PartAccessModel;
use App\Support\PartAccessPeople;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
class PartAccess extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static ?string $navigationLabel = 'Part access';

    protected static ?string $title = 'Part access';

    protected static string|\UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 20;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $state = [];
        foreach (Part::cases() as $part) {
            $state[$part->value] = PartAccessModel::query()
                ->where('part', $part->value)
                ->pluck('email')
                ->map(fn ($email) => strtolower((string) $email))
                ->all();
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
        $options = PartAccessPeople::options();

        return $schema->components([
            Section::make('Who can see each part')
                ->description('Leave a part empty so everyone can see it. Pick people from the list to limit that part to only them (matched by Google login email).')
                ->schema([
                    Select::make('part1')
                        ->label('Part 1')
                        ->multiple()
                        ->searchable()
                        ->options($options)
                        ->helperText('Empty = all participants'),
                    Select::make('part2')
                        ->label('Part 2')
                        ->multiple()
                        ->searchable()
                        ->options($options)
                        ->helperText('Empty = all participants'),
                    Select::make('part3')
                        ->label('Part 3')
                        ->multiple()
                        ->searchable()
                        ->options($options)
                        ->helperText('Empty = all participants'),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $allowedEmails = array_keys(PartAccessPeople::all());

        foreach (Part::cases() as $part) {
            $emails = collect($state[$part->value] ?? [])
                ->map(fn ($email) => strtolower(trim((string) $email)))
                ->filter(fn ($email) => in_array($email, $allowedEmails, true))
                ->unique()
                ->values();

            PartAccessModel::query()->where('part', $part->value)->delete();

            foreach ($emails as $email) {
                PartAccessModel::create([
                    'part' => $part->value,
                    'email' => $email,
                ]);
            }

            PartAccessModel::clearCache($part);
        }

        Notification::make()
            ->title('Part access saved')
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
