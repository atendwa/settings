<?php

declare(strict_types=1);

namespace Atendwa\Settings\Attributes;

use Atendwa\Settings\Settings;
use Attribute;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Setting implements ContextualAttribute
{
    public function __construct(public string $key, public mixed $default = null) {}

    /**
     * @throws BindingResolutionException
     */
    public static function resolve(self $attribute, Container $container): mixed
    {
        return $container->make(Settings::class)->get($attribute->key, $attribute->default);
    }
}
