<?php

declare(strict_types=1);

namespace Atendwa\Settings\Filament\Pages;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Filament\Actions\ChangeSettingAction;
use Atendwa\Settings\Filament\Concerns\HasSettingsNavigation;
use Atendwa\Settings\Models\Setting;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Override;

final class SettingsPage extends Page implements HasTable
{
    use HasSettingsNavigation;
    use InteractsWithTable;

    protected static ?string $title = 'Settings';

    #[Override]
    public static function canAccess(): bool
    {
        return Gate::allows('manageSettings');
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Settings::query())
            ->defaultSort('name')
            ->defaultGroup(Group::make('group')
                ->getTitleFromRecordUsing(fn (Setting $record): string => Str::headline($record->group))
                ->titlePrefixedWithLabel(false)
                ->collapsible())
            ->groupingSettingsHidden()
            ->emptyStateHeading('There are no settings yet')
            ->recordActions([ChangeSettingAction::make()])
            ->recordAction('change')
            ->columns([
                TextColumn::make('name')->label('Setting')->searchable(['name', 'key', 'description'])->sortable()->wrap()
                    ->formatStateUsing(fn (Setting $record): string => $record->label())
                    ->description(fn (Setting $record): ?string => $record->description),
                TextColumn::make('current')->label('Value')->state(fn (Setting $record): string => $record->display())
                    ->badge(fn (Setting $record): bool => $record->type === SettingType::Boolean)
                    ->color(fn (?string $state): ?string => $state === 'On' ? 'success' : null)
                    ->limit(80),
                TextColumn::make('key')->copyable()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Changed')->since()->sortable(),
            ]);
    }
}
