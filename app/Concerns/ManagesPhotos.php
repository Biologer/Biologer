<?php

namespace App\Concerns;

use App\UploadedPhoto;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

trait ManagesPhotos
{
    /**
     * Add photos to the specified relationship.
     */
    protected function addRelatedPhotos(BelongsToMany $relation, $photos, $defaultLicense)
    {
        $model = $relation->getRelated();

        return $relation->saveMany(
            Collection::wrap($photos)
                ->filter(function ($photo) {
                    return UploadedPhoto::exists($photo['path']);
                })
                ->map(function ($photo) use ($model, $defaultLicense) {
                    return $model::store(
                        UploadedPhoto::relativePath($photo['path']),
                        [
                            'author' => $this->observation->observer,
                            'license' => empty($photo['license'])
                                ? $defaultLicense
                                : $photo['license'],
                        ],
                        Arr::get($photo, 'crop', [])
                    );
                })
        );
    }

    /**
     * Remove unused photos, update existing photos and add new ones.
     */
    protected function syncRelatedPhotos(
        BelongsToMany $relation,
        $photos,
        $defaultLicense
    ): array {
        $photos = Collection::wrap($photos);

        $result = [
            'cropped' => [],
            'added' => [],
            'removed' => [],
        ];

        $current = $relation->get();

        // Removing.
        $current->whereNotIn('id', $photos->pluck('id'))
            ->each(function ($photo) use (&$result) {
                $result['removed'][] = $photo;

                $photo->delete();
            });

        // Updating existing photos.
        $old = $current->pluck('id')
            ->intersect($photos->pluck('id'));

        $current->whereIn('id', $old)
            ->each(function ($photo) use (
                $photos,
                &$result,
                $defaultLicense
            ) {
                $updatedPhoto = $photos->where('id', $photo->id)
                    ->first();

                if (
                    array_key_exists('license', $updatedPhoto)
                    && $updatedPhoto['license'] != $photo->license
                ) {
                    $photo->update([
                        'license' => $updatedPhoto['license']
                            ?? $defaultLicense,
                    ]);
                }

                $crop = Arr::get($updatedPhoto, 'crop');

                if ($crop) {
                    $result['cropped'][] = $photo;

                    $photo->queueProcessing($crop);
                }
            });

        // Adding new photos.
        $new = $photos->filter(function ($photo) {
            return empty(Arr::get($photo, 'id'));
        });

        $result['added'] = $this->addRelatedPhotos(
            $relation,
            $new,
            $defaultLicense
        )->all();

        return $result;
    }
}
