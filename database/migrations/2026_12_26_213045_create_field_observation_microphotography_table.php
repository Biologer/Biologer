<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(
            'field_observation_microphotography',
            function (Blueprint $table) {
                $table->foreignId('field_observation_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->foreignId('microphotography_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->primary([
                    'field_observation_id',
                    'microphotography_id',
                ], 'field_obs_microphotography_pk');
            }
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('field_observation_microphotography');
    }
};
