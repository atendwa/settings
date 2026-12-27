<?php

declare(strict_types=1);

use Atendwa\Settings\Filament\Pages\SettingsPage;
use Atendwa\Settings\SettingsPlugin;
use Atendwa\Settings\Tests\Fixtures\OfficeCluster;
use Atendwa\Settings\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('has a place without any setting', function (): void {
    expect(SettingsPage::getActiveNavigationIcon())->toBe('heroicon-o-cog-6-tooth')
        ->and(SettingsPage::getNavigationIcon())->toBe('heroicon-o-cog-6-tooth')
        ->and(SettingsPage::getNavigationLabel())->toBe('Settings')
        ->and(SettingsPage::shouldRegisterNavigation())->toBeTrue()
        ->and(SettingsPage::getNavigationParentItem())->toBeNull()
        ->and(SettingsPage::getNavigationGroup())->toBeNull()
        ->and(SettingsPage::getNavigationSort())->toBeNull()
        ->and(SettingsPage::getSlug())->toBe('settings')
        ->and(SettingsPage::getCluster())->toBeNull();
});

it('takes its place from the config', function (): void {
    config()->set('settings.page', [
        'cluster' => OfficeCluster::class,
        'parent_item' => 'Settings',
        'navigation' => false,
        'group' => 'System',
        'label' => 'Speed',
        'slug' => 'speed',
        'sort' => 5,
    ]);

    expect(SettingsPage::getCluster())->toBe(OfficeCluster::class)
        ->and(SettingsPage::getNavigationParentItem())->toBe('Settings')
        ->and(SettingsPage::shouldRegisterNavigation())->toBeFalse()
        ->and(SettingsPage::getNavigationGroup())->toBe('System')
        ->and(SettingsPage::getNavigationLabel())->toBe('Speed')
        ->and(SettingsPage::getNavigationSort())->toBe(5)
        ->and(SettingsPage::getSlug())->toBe('speed');
});

it('takes its place from the plugin before the config, for its own panel only', function (): void {
    config()->set('settings.page.group', 'Config');

    Filament::setCurrentPanel('admin');
    expect(SettingsPage::getNavigationGroup())->toBe('Config')->and(SettingsPage::getCluster())->toBeNull();

    Filament::setCurrentPanel('placed');
    expect(SettingsPage::getActiveNavigationIcon())->toBe('heroicon-s-bolt')
        ->and(SettingsPage::getNavigationIcon())->toBe('heroicon-o-bolt')
        ->and(SettingsPage::getCluster())->toBe(OfficeCluster::class)
        ->and(SettingsPage::getNavigationGroup())->toBe('System')
        ->and(SettingsPage::getNavigationLabel())->toBe('Speed')
        ->and(SettingsPage::getNavigationSort())->toBe(5);
});

it('serves each panel its own address, from any panel', function (): void {
    Gate::define('manageSettings', fn (): bool => true);
    actingAs(User::query()->create(['name' => 'Ann']));

    foreach (['admin', 'placed'] as $current) {
        Filament::setCurrentPanel($current);

        expect(SettingsPage::getUrl(panel: 'admin'))->toEndWith('/admin/settings')
            ->and(SettingsPage::getUrl(panel: 'placed'))->toEndWith('/placed/office/speed');
    }

    get('/placed/office/speed')->assertOk()->assertSee('Speed');
    get('/placed/settings')->assertNotFound();
});

it('can go below another item, or stay out of the navigation', function (): void {
    $plugin = SettingsPlugin::make()->navigationParentItem('Settings')->registerNavigation(false);

    expect($plugin->placement('parent_item'))->toBe('Settings')->and($plugin->placement('navigation'))->toBeFalse();
});
