<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = config()->string('settings.table');

        if (Schema::hasTable($table)) {
            throw_if(
                ! Schema::hasColumns($table, ['group', 'name', 'key', 'value', 'encrypted_value', 'is_encrypted']),
                RuntimeException::class,
                "The table [{$table}] is already used for something else. Set SETTINGS_TABLE to another name.",
            );

            return;
        }

        Schema::create($table, function (Blueprint $blueprint): void {
            $blueprint->id();
            $blueprint->string('group')->index();
            $blueprint->string('key')->unique();
            $blueprint->string('name');
            $blueprint->string('type')->default('string');
            $blueprint->text('value')->nullable();
            $blueprint->text('encrypted_value')->nullable();
            $blueprint->boolean('is_encrypted')->default(false);
            $blueprint->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config()->string('settings.table'));
    }
};
