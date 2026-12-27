<?php

declare(strict_types=1);

namespace Atendwa\Settings\Filament\Actions;

use Atendwa\Settings\Filament\Pages\SettingsPage;
use Atendwa\Settings\Filament\Support\SettingField;
use Atendwa\Settings\Models\Setting;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;

final class ChangeSettingAction
{
    public static function make(): Action
    {
        return Action::make('change')
            ->schema(fn (Setting $record): array => [SettingField::make($record)])
            ->fillForm(fn (Setting $record): array => ['value' => SettingField::state($record)])
            ->modalHeading(fn (Setting $record): string => $record->label())
            ->successNotificationTitle('Saved')
            ->icon('heroicon-o-pencil-square')
            ->authorize(SettingsPage::canAccess(...))
            ->modalSubmitActionLabel('Save')
            ->modalWidth(Width::Large)
            ->iconButton()
            ->action(function (Setting $record, Action $action, array $data): void {
                $value = $data['value'] ?? null;

                when(SettingField::isLeftEmpty($record, $value), fn () => $action->cancel());

                $record->put(SettingField::value($record, $value));
            });
    }
}
