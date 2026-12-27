<?php

declare(strict_types=1);

namespace Atendwa\Settings\Support;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Settings;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

/**
 * @phpstan-type Row array{type: string, value: string|null, encrypted_value: string|null}
 */
final class SettingRows
{
    /**
     * @var array<string, Row>|null
     */
    private ?array $rows = null;

    public function __construct(private readonly DatabaseManager $database, private readonly Container $container) {}

    /**
     * @return array<string, Row>
     */
    public function all(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $rows = rescue($this->load(...)) ?? [];

        if ($this->canUseModels()) {
            $this->rows = $rows;
        }

        return $rows;
    }

    public function forget(): void
    {
        $this->rows = null;
    }

    public function forgetEverywhere(): void
    {
        $this->forget();

        $this->database->connection()->afterCommit(fn (): mixed => rescue(fn (): bool => $this->cache()->forget($this->cacheKey())));
    }

    /**
     * @return array<string, Row>|null
     */
    private function load(): ?array
    {
        $seconds = config()->integer('settings.cache.seconds');

        return $seconds < 1 || ! $this->canUseModels() || $this->database->connection()->transactionLevel() > 0
            ? $this->fetch()
            : $this->cached() ?? $this->store($seconds);
    }

    /**
     * @return array<string, Row>|null
     */
    private function cached(): ?array
    {
        $rows = rescue(fn (): mixed => $this->cache()->get($this->cacheKey()), report: false);

        /** @var array<string, Row>|null $rows */
        return $rows;
    }

    /**
     * @return array<string, Row>|null
     */
    private function store(int $seconds): ?array
    {
        $rows = $this->fetch();

        when($rows !== null, fn (): mixed => rescue(fn (): bool => $this->cache()->put($this->cacheKey(), $rows, $seconds)));

        return $rows;
    }

    /**
     * @return array<string, Row>|null
     */
    private function fetch(): ?array
    {
        if (! $this->database->connection()->getSchemaBuilder()->hasTable($this->table())) {
            return null;
        }

        $rows = [];

        foreach ($this->query()->get() as $row) {
            $rows[$this->text($row->key) ?? ''] = [
                'type' => $this->text($row->type ?? null) ?? SettingType::String->value,
                'value' => $this->text($row->value),
                'encrypted_value' => $this->text($row->encrypted_value),
            ];
        }

        return $rows;
    }

    private function query(): Builder
    {
        return $this->canUseModels()
            ? $this->container->make(Settings::class)->query()->toBase()
            : $this->database->connection()->table($this->table());
    }

    private function canUseModels(): bool
    {
        return Model::getConnectionResolver() === $this->database;
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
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
        return implode(':', ['atendwa-settings', $this->database->connection()->getDatabaseName(), $this->table()]);
    }

    private function table(): string
    {
        return config()->string('settings.table');
    }
}
