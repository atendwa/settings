<?php

declare(strict_types=1);

arch('no debug leftovers')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

arch('failures are thrown on the failing condition')
    ->expect(['throw_unless', 'abort_unless'])
    ->not->toBeUsed();

arch('env() is only read in config files')->expect('env')->not->toBeUsedIn('Atendwa\Settings');

arch('strict types everywhere')->expect('Atendwa\Settings')->toUseStrictTypes();

foreach (['Attributes', 'Console', 'Enums', 'Events', 'Exceptions', 'Facades', 'Models'] as $name) {
    arch("{$name} works without Filament and Livewire")
        ->expect("Atendwa\\ActionWatch\\{$name}")
        ->not->toUse(['Filament', 'Livewire']);
}

arch('the package depends on nothing from an application')
    ->expect('Atendwa\Settings')
    ->not->toUse(['Atendwa\Support', 'Atendwa\Filakit', 'App']);
