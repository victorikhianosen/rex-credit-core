<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone_code');
                $table->string('currency');
                $table->string('currency_name');
                $table->string('nationality');
                $table->string('code');
                $table->string('codex');
                $table->string('flag');
                $table->string('latitude');
                $table->string('longitude');
                $table->unsignedBigInteger('continent_id');
                $table->timestamps();
            });
        } else {
            $this->addMissingColumns('countries', [
                'name' => fn (Blueprint $table) => $table->string('name')->nullable(),
                'phone_code' => fn (Blueprint $table) => $table->string('phone_code')->nullable(),
                'currency' => fn (Blueprint $table) => $table->string('currency')->nullable(),
                'currency_name' => fn (Blueprint $table) => $table->string('currency_name')->nullable(),
                'nationality' => fn (Blueprint $table) => $table->string('nationality')->nullable(),
                'code' => fn (Blueprint $table) => $table->string('code')->nullable(),
                'codex' => fn (Blueprint $table) => $table->string('codex')->nullable(),
                'flag' => fn (Blueprint $table) => $table->string('flag')->nullable(),
                'latitude' => fn (Blueprint $table) => $table->string('latitude')->nullable(),
                'longitude' => fn (Blueprint $table) => $table->string('longitude')->nullable(),
                'continent_id' => fn (Blueprint $table) => $table->unsignedBigInteger('continent_id')->nullable(),
                'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
                'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
            ]);
        }

        if (!Schema::hasTable('states')) {
            Schema::create('states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('country_id');
                $table->string('country_code');
                $table->string('country_name');
                $table->string('name');
                $table->string('latitude');
                $table->string('longitude');
                $table->timestamps();
            });
        } else {
            $this->addMissingColumns('states', [
                'country_id' => fn (Blueprint $table) => $table->unsignedBigInteger('country_id')->nullable(),
                'country_code' => fn (Blueprint $table) => $table->string('country_code')->nullable(),
                'country_name' => fn (Blueprint $table) => $table->string('country_name')->nullable(),
                'name' => fn (Blueprint $table) => $table->string('name')->nullable(),
                'latitude' => fn (Blueprint $table) => $table->string('latitude')->nullable(),
                'longitude' => fn (Blueprint $table) => $table->string('longitude')->nullable(),
                'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
                'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
            ]);
        }
    }

    /**
     * Add any columns from $columns that are missing from $table, without touching existing ones.
     */
    private function addMissingColumns(string $table, array $columns): void
    {
        $missing = array_filter(
            array_keys($columns),
            fn (string $column) => !Schema::hasColumn($table, $column)
        );

        if (empty($missing)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $missing) {
            foreach ($missing as $column) {
                $columns[$column]($blueprint);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};
