<?php

declare(strict_types=1);

namespace Atendwa\Settings;

use Atendwa\Settings\Concerns\ReadsTypedValues;
use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Exceptions\InvalidSettingKey;
use Atendwa\Settings\Exceptions\SettingNotFound;
use Atendwa\Settings\Models\Setting;
use Atendwa\Settings\Support\SettingRows;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final readonly class Settings
{
    use ReadsTypedValues;

    public function __construct(private SettingRows $rows) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->rows->all()[$key] ?? null;

        return $row === null ? $default : rescue(
            fn (): mixed => (SettingType::tryFrom($row['type']) ?? SettingType::String)->decode($row['value'], $row['encrypted_value'])
        ) ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->rows->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        return collect(array_keys($this->rows->all()))
            ->filter(fn (string $key): bool => str_starts_with($key, $group . ':'))
            ->mapWithKeys(fn (string $key): array => [Str::after($key, ':') => $this->get($key)])
            ->all();
    }

    /**
     * @throws JsonException
     * @throws SettingNotFound
     * @throws ValidationException
     */
    public function set(string $key, mixed $value): Setting
    {
        return $this->find($key)->put($value);
    }

    /**
     * @throws InvalidSettingKey
     * @throws JsonException
     * @throws ValidationException
     */
    public function define(string $key, mixed $value = null, ?SettingType $type = null, ?string $description = null, bool $encrypted = false): Setting
    {
        throw_if(preg_match('/^[^:\s]+:[^:\s]+$/', $key) !== 1, InvalidSettingKey::for($key));

        $type ??= $value === null ? null : SettingType::of($value);
        $setting = $this->query()->firstWhere('key', $key);

        if ($setting instanceof Setting) {
            return $setting->follow($type, $description);
        }

        $setting = $this->query()->newModelInstance();

        $setting->forceFill([
            'type' => $type ?? SettingType::String,
            'group' => Str::before($key, ':'),
            'name' => Str::after($key, ':'),
            'description' => $description,
            'is_encrypted' => $encrypted,
            'key' => $key,
        ]);

        return $setting->put($value);
    }

    /**
     * @param  array<string, mixed>  $values
     *
     * @throws InvalidSettingKey
     * @throws JsonException
     * @throws ValidationException
     */
    public function defineGroup(string $group, array $values, bool $encrypted = false): void
    {
        foreach ($values as $name => $value) {
            $this->define("{$group}:{$name}", $value, encrypted: $encrypted);
        }
    }

    /**
     * @throws SettingNotFound
     */
    public function delete(string $key): void
    {
        $this->find($key)->delete();
    }

    public function flush(): void
    {
        $this->rows->forgetEverywhere();
    }

    /**
     * @return Builder<Setting>
     */
    public function query(): Builder
    {
        $model = config('settings.model');

        return is_string($model) && is_subclass_of($model, Setting::class) ? $model::query() : Setting::query();
    }

    /**
     * @throws SettingNotFound
     */
    private function find(string $key): Setting
    {
        $setting = $this->query()->firstWhere('key', $key);

        return $setting instanceof Setting ? $setting : throw SettingNotFound::for($key);
    }
}
