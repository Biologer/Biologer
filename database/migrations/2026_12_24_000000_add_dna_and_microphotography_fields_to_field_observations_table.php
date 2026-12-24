<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDnaAndMicrophotographyFieldsToFieldObservationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('field_observations', function (Blueprint $table) {
            $table->text('dna_sequence')->nullable()->after('time');
            $table->string('dna_link', 255)->nullable()->after('dna_sequence');
        });

        Schema::create('microphotography_photos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('path', 255);
            $table->string('url', 255)->nullable();
            $table->string('author', 255);
            $table->unsignedSmallInteger('license');
            $table->text('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('microphotography_photo', function (Blueprint $table) {
            $table->unsignedBigInteger('field_observation_id');
            $table->unsignedBigInteger('microphotography_photo_id');

            $table->primary(['field_observation_id', 'microphotography_photo_id']);

            $table->foreign('field_observation_id')
                  ->references('id')
                  ->on('field_observations')
                  ->onDelete('cascade');

            $table->foreign('microphotography_photo_id')
                  ->references('id')
                  ->on('microphotography_photos')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('microphotography_photo');
        Schema::dropIfExists('microphotography_photos');

        Schema::table('field_observations', function (Blueprint $table) {
            $table->dropColumn(['dna_sequence', 'dna_link']);
        });
    }
}
