<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TYPES = ['bool' => 'boolean', 'float' => 'decimal', 'int' => 'integer', 'numeric' => 'decimal'];

    public function up(): void
    {
        $table = config()->string('settings.table');

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            when(! Schema::hasColumn($table, 'type'), fn () => $blueprint->string('type')->default('string'));
            when(! Schema::hasColumn($table, 'description'), fn () => $blueprint->string('description')->nullable());
        });

        foreach (self::TYPES as $old => $new) {
            DB::table($table)->where('type', $old)->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        Schema::dropColumns(config()->string('settings.table'), ['description']);
    }
};
