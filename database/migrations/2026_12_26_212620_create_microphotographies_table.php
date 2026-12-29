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
        Schema::create('microphotographies', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('url')->nullable();
            $table->string('author');
            $table->unsignedSmallInteger('license');
            $table->text('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('microphotographies');
    }
};
