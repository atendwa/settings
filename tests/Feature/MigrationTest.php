<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use function Pest\Laravel\artisan;

it('takes over the settings of version 1', function (): void {
    artisan('migrate:rollback', ['--step' => 1]);
    Schema::dropIfExists('settings');
    Schema::create('settings', function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
        $table->string('group');
        $table->string('name');
        $table->string('type')->default('string');
        $table->text('value')->nullable();
        $table->text('encrypted_value')->nullable();
        $table->boolean('is_encrypted')->default(false);
        $table->timestamps();
    });

    foreach (['bool' => '1', 'boolean' => '0', 'int' => '7', 'numeric' => '2.5', 'float' => '3', 'array' => '["a"]', 'string' => 'Canteen'] as $type => $value) {
        DB::table('settings')->insert(['key' => "old:{$type}", 'group' => 'old', 'name' => $type, 'type' => $type, 'value' => $value]);
    }

    DB::table('migrations')->delete();
    if (! DB::table('users')->exists()) {
        Schema::drop('users');
    }
    pending('migrate')->assertSuccessful()->run();

    expect(setting('old:bool'))->toBeTrue()
        ->and(setting('old:boolean'))->toBeFalse()
        ->and(setting('old:int'))->toBe(7)
        ->and(setting('old:numeric'))->toBe(2.5)
        ->and(setting('old:float'))->toBe(3.0)
        ->and(setting('old:array'))->toBe(['a'])
        ->and(setting('old:string'))->toBe('Canteen');
});

it('does not touch a settings table that belongs to something else', function (): void {
    artisan('migrate:reset');
    Schema::create('settings', function (Blueprint $table): void {
        $table->string('option');
    });

    expect(fn () => artisan('migrate'))->toThrow(RuntimeException::class, 'SETTINGS_TABLE')
        ->and(Schema::getColumnListing('settings'))->toBe(['option']);

    config()->set('settings.table', 'app_settings');
    pending('migrate')->assertSuccessful()->run();

    expect(Schema::hasTable('app_settings'))->toBeTrue();
});
