<?php

declare(strict_types=1);

namespace Atendwa\Settings\Console\Commands;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use JsonException;

final class SetSettingCommand extends Command
{
    protected $signature = 'settings:set {key : The group and name, such as mail:from} {value? : Leave it out to be asked}';

    protected $description = 'Change the value of a setting';

    /**
     * @throws JsonException
     */
    public function handle(): int
    {
        $key = $this->argument('key');
        $key = is_string($key) ? $key : '';
        $setting = Settings::query()->firstWhere('key', $key);

        if (! $setting instanceof Setting) {
            $this->components->error("There is no setting [{$key}].");

            return self::FAILURE;
        }

        $value = $this->argument('value') ?? ($setting->is_encrypted ? $this->secret('Value') : $this->ask('Value'));

        try {
            $setting->put($this->parse($setting->type, $value));
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Changed [{$key}].");

        return self::SUCCESS;
    }

    private function parse(SettingType $type, mixed $value): mixed
    {
        return match (true) {
            ! is_string($value) => null,
            $type === SettingType::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
            $type === SettingType::Array => json_decode($value, associative: true) ?? $value,
            default => $value,
        };
    }
}
