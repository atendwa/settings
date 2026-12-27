<?php

declare(strict_types=1);

namespace Atendwa\Settings\Filament\Support;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Models\Setting;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use JsonException;

final class SettingField
{
    private const string NAME = 'value';

    public static function make(Setting $setting): Field
    {
        $field = $setting->is_encrypted ? self::secret($setting) : self::field($setting);

        return $field->label($setting->label())->helperText($setting->description);
    }

    /**
     * @throws JsonException
     */
    public static function state(Setting $setting): mixed
    {
        return match (true) {
            $setting->is_encrypted => null,
            self::isTags($setting) => $setting->data ?? [],
            $setting->type === SettingType::Array => json_encode($setting->data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            default => $setting->data,
        };
    }

    /**
     * @throws JsonException
     */
    public static function value(Setting $setting, mixed $state): mixed
    {
        return $setting->type === SettingType::Array && is_string($state)
            ? json_decode($state, associative: true, flags: JSON_THROW_ON_ERROR)
            : $state;
    }

    public static function isLeftEmpty(Setting $setting, mixed $state): bool
    {
        return $setting->is_encrypted && blank($state);
    }

    private static function field(Setting $setting): Field
    {
        return match ($setting->type) {
            SettingType::Array => self::isTags($setting) ? TagsInput::make(self::NAME) : self::json(),
            SettingType::Text => Textarea::make(self::NAME)->rows(6)->rules($setting->type->rules()),
            SettingType::Time => TimePicker::make(self::NAME)->seconds(false)->format('H:i'),
            SettingType::Integer, SettingType::Decimal => TextInput::make(self::NAME)->numeric()->rules($setting->type->rules()),
            SettingType::Color => ColorPicker::make(self::NAME)->rules($setting->type->rules()),
            SettingType::String => TextInput::make(self::NAME)->rules($setting->type->rules()),
            SettingType::Date => DatePicker::make(self::NAME)->format('Y-m-d'),
            SettingType::Boolean => Toggle::make(self::NAME),
        };
    }

    private static function secret(Setting $setting): TextInput
    {
        return TextInput::make(self::NAME)
            ->rules($setting->type === SettingType::Array ? self::jsonRules() : $setting->type->rules())
            ->placeholder('Leave empty to keep the current value')
            ->autocomplete('new-password')
            ->password();
    }

    private static function json(): Textarea
    {
        return Textarea::make(self::NAME)->rows(10)->extraInputAttributes(['style' => 'font-family: monospace'])->rules(self::jsonRules());
    }

    /**
     * @return list<string>
     */
    private static function jsonRules(): array
    {
        return ['json', 'regex:/^\s*[\[{]/'];
    }

    private static function isTags(Setting $setting): bool
    {
        $data = $setting->type === SettingType::Array && ! $setting->is_encrypted ? $setting->data ?? [] : null;

        return is_array($data) && array_is_list($data) && collect($data)->every(fn (mixed $item): bool => is_string($item));
    }
}
