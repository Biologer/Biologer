<?php

namespace App\Jobs;

use App\AbstractPhoto;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface as Image;

class ProcessUploadedPhoto implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var \App\AbstractPhoto
     */
    public $photo;

    /**
     * @var array|null
     */
    public $crop;

    /**
     * @var string|null
     */
    public $localPublicPath = null;

    /**
     * Create a new job instance.
     *
     * @param  \App\AbstractPhoto  $photo
     * @param  array  $crop
     * @return void
     */
    public function __construct(AbstractPhoto $photo, $crop = [], $localPublicPath = null)
    {
        $this->photo = $photo;
        $this->crop = $crop;
        $this->localPublicPath = $localPublicPath;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->decodePath($path = $this->workingPath());

        $shouldResize = $this->shouldResize($image);
        $shouldOrientate = $image->exif('Orientation') > 1;

        $image = $image->orient();

        if ($this->crop) {
            $image = $image->crop(
                $this->crop['width'],
                $this->crop['height'],
                $this->crop['x'],
                $this->crop['y']
            );
        }

        if ($shouldResize) {
            $image = $this->resize($image);
        }

        if ($this->crop || $shouldResize || $shouldOrientate) {
            $this->photo->putContent((string) $image->encode());
        }

        if ($this->photo->needsToBeWatermarked()) {
            $this->photo->watermark($image);
        }

        // Cleanup. We don't need leftover files.
        unset($image);
        @unlink($path);
    }

    /**
     * Get path to the image to work with.
     *
     * @return string
     */
    protected function workingPath()
    {
        // We need to open image from path in order to have access to EXIF
        // so if we haven't passed a path to the file we already have locally
        // we copy it to a temporary file in the local filesystem.
        return $this->localPublicPath
            ? Storage::disk('public')->path($this->localPublicPath)
            : $this->copyToTemporaryPath();
    }

    /**
     * Copy photo to temporary path that we can use to manipulate it.
     *
     * @return string
     */
    protected function copyToTemporaryPath()
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'BiologerPhoto');

        $source = $this->photo->getReadStream();
        $destination = fopen($tempPath, 'wb+');

        stream_copy_to_stream($source, $destination);

        fclose($source);
        fclose($destination);

        return $tempPath;
    }

    /**
     * Check if image should be resized.
     *
     * @param  Image  $image
     * @return bool
     */
    protected function shouldResize(Image $image)
    {
        return $this->isLandscape($image)
            ? $image->width() > $this->size()
            : $image->height() > $this->size();
    }

    /**
     * Check if image is landscape oriented.
     *
     * @param  Image  $image
     * @return bool
     */
    protected function isLandscape(Image $image)
    {
        return $image->width() > $image->height();
    }

    /**
     * Get max size of greater image dimension.
     *
     * @return int
     */
    protected function size()
    {
        return config('biologer.photo_resize_dimension');
    }

    /**
     * Check if image should be resized.
     *
     * @param  Image  $image
     * @return Image
     */
    protected function resize(Image $image)
    {
        [$width, $height] = $this->getResizeDimensions($image);

        return $image->scaleDown($width, $height);
    }

    /**
     * Get dimensions to which the image should be resized to.
     *
     * @param  Image  $image
     * @return array
     */
    protected function getResizeDimensions(Image $image)
    {
        $width = $height = null;

        if ($this->isLandscape($image)) {
            $width = $this->size();
        } else {
            $height = $this->size();
        }

        return [$width, $height];
    }
}
