<?php

declare(strict_types=1);

namespace Atendwa\Settings;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Exceptions\InvalidSettingKey;
use Atendwa\Settings\Exceptions\SettingNotFound;
use Atendwa\Settings\Models\Setting;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

final class Settings
{
    /**
     * @var array<string, array{type: string, value: string|null, encrypted_value: string|null}>|null
     */
    private ?array $rows = null;

    public function __construct(private readonly DatabaseManager $database, private readonly Container $container) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->rows()[$key] ?? null;

        return $row === null ? $default : rescue(fn (): mixed => $this->type($row['type'])->decode($row['value'], $row['encrypted_value'])) ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->rows());
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        return collect(array_keys($this->rows()))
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

        $setting = Setting::query()->firstWhere('key', $key);

        if ($setting instanceof Setting) {
            return $setting;
        }

        $setting = new Setting([
            'type' => $type ?? SettingType::of($value),
            'group' => Str::before($key, ':'),
            'name' => Str::after($key, ':'),
            'description' => $description,
            'is_encrypted' => $encrypted,
            'key' => $key,
        ]);

        return $setting->put($value);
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
        $this->forgetRows();

        $this->connection()->afterCommit(fn (): mixed => rescue(fn (): bool => $this->cache()->forget($this->cacheKey())));
    }

    public function forgetRows(): void
    {
        $this->rows = null;
    }

    /**
     * @throws SettingNotFound
     */
    private function find(string $key): Setting
    {
        $setting = Setting::query()->firstWhere('key', $key);

        return $setting instanceof Setting ? $setting : throw SettingNotFound::for($key);
    }

    /**
     * @return array<string, array{type: string, value: string|null, encrypted_value: string|null}>
     */
    private function rows(): array
    {
        return $this->rows ??= rescue($this->load(...)) ?? [];
    }

    /**
     * @return array<string, array{type: string, value: string|null, encrypted_value: string|null}>|null
     */
    private function load(): ?array
    {
        $seconds = config()->integer('settings.cache.seconds');

        if ($seconds < 1 || $this->connection()->transactionLevel() > 0) {
            return $this->fetch();
        }

        try {
            $cached = $this->cache()->get($this->cacheKey());
        } catch (Throwable) {
            return $this->fetch();
        }

        if (is_array($cached)) {
            /** @var array<string, array{type: string, value: string|null, encrypted_value: string|null}> $cached */
            return $cached;
        }

        $rows = $this->fetch();

        when($rows !== null, fn (): mixed => rescue(fn (): bool => $this->cache()->put($this->cacheKey(), $rows, $seconds)));

        return $rows;
    }

    /**
     * @return array<string, array{type: string, value: string|null, encrypted_value: string|null}>|null
     */
    private function fetch(): ?array
    {
        $connection = $this->connection();
        $table = $this->table();

        if (! $connection->getSchemaBuilder()->hasTable($table)) {
            return null;
        }

        $rows = [];

        foreach ($connection->table($table)->get() as $row) {
            $rows[$this->text($row->key) ?? ''] = [
                'type' => $this->text($row->type ?? null) ?? SettingType::String->value,
                'value' => $this->text($row->value),
                'encrypted_value' => $this->text($row->encrypted_value),
            ];
        }

        return $rows;
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    private function type(string $type): SettingType
    {
        return SettingType::tryFrom($type) ?? SettingType::String;
    }

    private function connection(): Connection
    {
        return $this->database->connection();
    }

    /**
     * @throws BindingResolutionException
     */
    private function cache(): Repository
    {
        $store = config('settings.cache.store');

        return $this->container->make(CacheManager::class)->store(is_string($store) ? $store : null);
    }

    private function cacheKey(): string
    {
        return implode(':', ['atendwa-settings', $this->connection()->getDatabaseName(), $this->table()]);
    }

    private function table(): string
    {
        return config()->string('settings.table');
    }
}
