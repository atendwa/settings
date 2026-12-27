<?php

declare(strict_types=1);

namespace Atendwa\Settings\Console\Commands;

use Atendwa\Settings\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use JsonException;

final class ShowSettingsCommand extends Command
{
    protected $signature = 'settings:show {group? : Only the settings of this group}';

    protected $description = 'Show the settings, without the values of encrypted ones';

    /**
     * @throws JsonException
     */
    public function handle(): int
    {
        $group = $this->argument('group');

        $settings = Setting::query()
            ->when($group, fn (Builder $query): Builder => $query->where('group', $group))
            ->orderBy('key')
            ->get();

        if ($settings->isEmpty()) {
            $this->components->info('There are no settings here.');

            return self::SUCCESS;
        }

        $this->table(
            ['Key', 'Type', 'Value'],
            $settings->map(fn (Setting $setting): array => [$setting->key, $setting->type->value, $setting->display() ?? 'Not set'])->all(),
        );

        return self::SUCCESS;
    }
}
