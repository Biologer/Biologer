<?php

namespace Tests\Feature\Api;

use App\FieldObservation;
use App\ImageLicense;
use App\Jobs\ProcessUploadedPhoto;
use App\Microphotography;
use App\ObservationType;
use App\Photo;
use App\User;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FieldObservationDnaAndMicrophotographyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->seed('ObservationTypesTableSeeder');
    }

    /**
     * Valid observation data.
     *
     * @param  array  $overrides
     * @return array
     */
    protected function validParams($overrides = [])
    {
        return array_merge([
            'taxon_id' => null,
            'year' => '2017',
            'month' => '7',
            'day' => '15',
            'latitude' => '45.251667',
            'longitude' => '19.836944',
            'accuracy' => '100',
            'elevation' => '80',
            'observer' => 'John Doe',
        ], $overrides);
    }

    private function createAuthenticatedUser($data = [])
    {
        $user = User::factory()->create($data);

        Passport::actingAs($user, [], 'api');

        $this->assertAuthenticatedAs($user, 'api');

        return $user;
    }

    #[Test]
    public function dna_sequence_and_link_can_be_saved_with_observation(): void
    {
        $this->createAuthenticatedUser();

        $this->postJson('/api/field-observations', $this->validParams([
            'observation_types_ids' => [ObservationType::where('slug', 'dna')->first()->id],
            'dna_sequence' => 'ATCGATCGATCG',
            'dna_link' => 'https://www.ncbi.nlm.nih.gov/nuccore/123456',
        ]))->assertCreated();

        $fieldObservation = FieldObservation::latest()->first();

        $this->assertEquals('ATCGATCGATCG', $fieldObservation->dna_sequence);
        $this->assertEquals('https://www.ncbi.nlm.nih.gov/nuccore/123456', $fieldObservation->dna_link);
    }

    #[Test]
    public function dna_link_must_be_a_valid_url(): void
    {
        $this->createAuthenticatedUser();

        $this->postJson('/api/field-observations', $this->validParams([
            'dna_link' => 'not-a-link',
        ]))->assertJsonValidationErrors('dna_link');
    }

    #[Test]
    public function microphotography_is_required_when_microphotography_type_is_selected(): void
    {
        $this->createAuthenticatedUser();

        $this->postJson('/api/field-observations', $this->validParams([
            'observation_types_ids' => [ObservationType::where('slug', 'microphotography')->first()->id],
        ]))->assertJsonValidationErrors('microphotographies');
    }

    #[Test]
    public function microphotography_can_be_saved_with_observation(): void
    {
        config(['biologer.photo_resize_dimension' => null]);

        Storage::fake('public');

        $user = $this->createAuthenticatedUser([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
        File::image('test-image.jpg')->storeAs("uploads/{$user->id}", 'test-image.jpg', 'public');

        $photosCount = Photo::count();
        $microphotographiesCount = Microphotography::count();

        $this->postJson('/api/field-observations', $this->validParams([
            'observer' => 'John Doe',
            'observation_types_ids' => [ObservationType::where('slug', 'microphotography')->first()->id],
            'microphotographies' => [
                [
                    'path' => 'test-image.jpg',
                ],
            ],
        ]))->assertCreated();

        $this->assertEquals($photosCount, Photo::count());
        $this->assertEquals($microphotographiesCount + 1, Microphotography::count());

        $photo = Microphotography::latest()->first();
        $fieldObservation = FieldObservation::latest()->first();

        $this->assertEquals("microphotographies/{$photo->id}/test-image.jpg", $photo->path);
        $this->assertEquals('John Doe', $photo->author);
        $this->assertTrue($fieldObservation->microphotographies->contains($photo));
        $this->assertNotEmpty($photo->url);
    }

    #[Test]
    public function microphotography_can_be_queued_to_be_processed(): void
    {
        config(['biologer.photo_resize_dimension' => 800]);

        Storage::fake('public');

        $user = $this->createAuthenticatedUser();
        File::image('test-image.jpg', 400, 400)->storeAs("uploads/{$user->id}", 'test-image.jpg', 'public');

        $this->postJson('/api/field-observations', $this->validParams([
            'observer' => 'John Doe',
            'observation_types_ids' => [ObservationType::where('slug', 'microphotography')->first()->id],
            'microphotographies' => [
                [
                    'path' => 'test-image.jpg',
                    'crop' => ['width' => 100, 'height' => 100, 'x' => 100, 'y' => 100],
                ],
            ],
        ]))->assertCreated();

        $photo = Microphotography::latest()->first();

        Queue::assertPushed(ProcessUploadedPhoto::class, function ($job) use ($photo) {
            return $job->photo->is($photo);
        });
    }

    #[Test]
    public function microphotography_photo_is_not_required_when_type_is_not_selected(): void
    {
        $this->createAuthenticatedUser();

        $this->postJson('/api/field-observations', $this->validParams([
            'observation_types_ids' => [ObservationType::where('slug', 'observed')->first()->id],
        ]))->assertCreated();
    }

    #[Test]
    public function microphotography_can_be_saved_separately_from_regular_observation_photos(): void
    {
        config(['biologer.photo_resize_dimension' => null]);

        Storage::fake('public');

        $user = $this->createAuthenticatedUser();
        File::image('test-image.jpg')->storeAs("uploads/{$user->id}", 'test-image.jpg', 'public');

        $this->postJson('/api/field-observations', $this->validParams([
            'observer' => 'John Doe',
            'observation_types_ids' => [ObservationType::where('slug', 'microphotography')->first()->id],
            'microphotographies' => [
                [
                    'path' => 'test-image.jpg',
                    'license' => ImageLicense::CC_BY_SA,
                ],
            ],
        ]))->assertCreated();

        $fieldObservation = FieldObservation::latest()->first();

        $this->assertCount(0, $fieldObservation->observation->photos);
        $this->assertCount(1, $fieldObservation->microphotographies);
    }
}
