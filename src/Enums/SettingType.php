<?php

declare(strict_types=1);

namespace Atendwa\Settings\Enums;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use JsonException;

enum SettingType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Array = 'array';
    case Date = 'date';
    case Time = 'time';
    case Color = 'color';

    private const int LONGEST_STRING = 255;

    public static function of(mixed $value): self
    {
        return match (true) {
            is_string($value) && (Str::length($value) > self::LONGEST_STRING || str_contains($value, "\n")) => self::Text,
            is_array($value) => self::Array,
            is_bool($value) => self::Boolean,
            is_float($value) => self::Decimal,
            is_int($value) => self::Integer,
            default => self::String,
        };
    }

    /**
     * @return list<string>
     */
    public function rules(): array
    {
        return match ($this) {
            self::String => ['string', 'max:' . self::LONGEST_STRING],
            self::Text => ['string', 'max:8000'],
            self::Integer => ['integer'],
            self::Decimal => ['numeric'],
            self::Boolean => ['boolean'],
            self::Array => ['array'],
            self::Date => ['date_format:Y-m-d'],
            self::Time => ['date_format:H:i'],
            self::Color => ['hex_color'],
        };
    }

    /**
     * @throws JsonException
     */
    public function encode(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            $this === self::Array => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $this === self::Boolean => (bool) $value ? '1' : '0',
            default => is_scalar($value) ? (string) $value : null,
        };
    }

    /**
     * @throws JsonException
     */
    public function decode(?string $value, ?string $encryptedValue = null): mixed
    {
        $value = $encryptedValue === null ? $value : Crypt::decryptString($encryptedValue);

        return $value === null ? null : match ($this) {
            self::Array => json_decode($value, associative: true, flags: JSON_THROW_ON_ERROR),
            self::Boolean => (bool) $value,
            self::Decimal => (float) $value,
            self::Integer => (int) $value,
            default => $value,
        };
    }
}
