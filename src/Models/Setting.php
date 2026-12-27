<?php

declare(strict_types=1);

namespace Atendwa\Settings\Models;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Events\SettingCreated;
use Atendwa\Settings\Events\SettingUpdated;
use Atendwa\Settings\Settings;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use Override;

/**
 * @property int $id
 * @property string $group
 * @property string $name
 * @property string $key
 * @property SettingType $type
 * @property string|null $value
 * @property string|null $encrypted_value
 * @property bool $is_encrypted
 * @property string|null $description
 * @property Carbon|null $updated_at
 * @property-read mixed $data
 */
final class Setting extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['value', 'encrypted_value'];

    protected $dispatchesEvents = [
        'created' => SettingCreated::class,
        'updated' => SettingUpdated::class,
    ];

    #[Override]
    public function getTable(): string
    {
        return config()->string('settings.table');
    }

    /**
     * @throws JsonException
     * @throws ValidationException
     */
    public function put(mixed $value): self
    {
        Validator::make(['value' => $value], ['value' => ['nullable', ...$this->type->rules()]])->validate();

        $encoded = $this->type->encode($value);

        $this->encrypted_value = $this->is_encrypted && $encoded !== null ? Crypt::encryptString($encoded) : null;
        $this->value = $this->is_encrypted ? null : $encoded;
        $this->save();

        return $this;
    }

    public function label(): string
    {
        return Str::ucfirst(Str::replace(['_', '-', '.'], ' ', $this->name));
    }

    public function display(): ?string
    {
        if ($this->value === null && $this->encrypted_value === null) {
            return null;
        }

        return match (true) {
            $this->is_encrypted => 'Hidden',
            $this->type === SettingType::Boolean => $this->data ? 'On' : 'Off',
            default => $this->value,
        };
    }

    #[Override]
    protected static function booted(): void
    {
        self::saved(fn (Setting $setting) => app(Settings::class)->flush());
        self::deleted(fn (Setting $setting) => app(Settings::class)->flush());
    }

    /**
     * @return Attribute<mixed, never>
     */
    protected function data(): Attribute
    {
        return Attribute::get(fn (): mixed => $this->type->decode($this->value, $this->encrypted_value))->withoutObjectCaching();
    }

    #[Override]
    protected function casts(): array
    {
        return ['is_encrypted' => 'boolean', 'type' => SettingType::class];
    }
}
