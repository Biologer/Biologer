<?php

namespace App\Http\Controllers;

use App\AbstractPhoto;
use App\ImageLicense;
use App\Microphotography;
use App\Photo;

class PhotosController extends Controller
{
    public function file(Photo $photo)
    {
        return $this->originalResponse($photo);
    }

    public function public(Photo $photo)
    {
        return $this->publicResponse($photo);
    }

    public function microphotographyFile(Microphotography $photo)
    {
        return $this->originalResponse($photo);
    }

    public function microphotographyPublic(Microphotography $photo)
    {
        return $this->publicResponse($photo);
    }

    /**
     * Return the original photo to an authorized user.
     */
    protected function originalResponse(AbstractPhoto $photo)
    {
        $this->authorize('viewOriginal', $photo);

        return $photo::filesystem()->response(
            $photo->finalPath()
        );
    }

    /**
     * Return the publicly available version of the photo.
     */
    protected function publicResponse(AbstractPhoto $photo)
    {
        abort_unless($photo->isVisibleToPublic(), 404);

        $path = ImageLicense::PARTIALLY_OPEN === $photo->license
            ? $photo->watermarkedPath()
            : $photo->finalPath();

        return $photo::filesystem()->response($path);
    }
}
