<?php

namespace App;

use App\Jobs\ProcessUploadedPhoto;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface as Image;

abstract class AbstractPhoto extends Model
{
    use HasFactory;

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'metadata' => 'collection',
        'license' => 'integer',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'metadata',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'url',
        'public_url',
    ];

    /**
     * Route name prefix used for accessing the photo.
     */
    abstract protected function routePrefix(): string;

    /**
     * Directory used for storing the photo.
     */
    abstract protected function storageDirectory(): string;

    /**
     * Scope the query to get only photos older than a day.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOlderThanDay($query)
    {
        return $query->where('updated_at', '<', Carbon::yesterday());
    }

    /**
     * Scope the query to get only public photos.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePublic($query)
    {
        return $query->where('license', '<=', ImageLicense::PARTIALLY_OPEN);
    }

    /**
     * Get translated license name.
     *
     * @return string
     */
    public function getLicenseNameAttribute()
    {
        return $this->license()->name();
    }

    /**
     * Get photo license instance.
     *
     * @return \App\ImageLicense
     */
    public function license()
    {
        return ImageLicense::findById($this->license);
    }

    /**
     * Accessor for url.
     *
     * @return string
     */
    public function getUrlAttribute()
    {
        return route($this->routePrefix().'.file', $this);
    }

    /**
     * Public URL for viewing on the site.
     *
     * @return string|null
     */
    public function getPublicUrlAttribute()
    {
        if (! $this->isVisibleToPublic()) {
            return;
        }

        return URL::signedRoute($this->routePrefix().'.public', [
            'photo' => $this,
            'v' => $this->updated_at->timestamp,
        ]);
    }

    /**
     * Check if we can show the photo in some form to the public.
     *
     * @return bool
     */
    public function isVisibleToPublic()
    {
        return ImageLicense::CLOSED !== $this->license;
    }

    /**
     * File path where the watermark should be stored.
     *
     * @return string
     */
    public function watermarkedPath()
    {
        return $this->finalPath('w'.$this->filename());
    }

    /**
     * Store photo and save path and url.
     *
     * @param  string  $path
     * @param  array  $data
     * @param  array  $crop
     * @return self
     */
    public static function store($path, array $data, $crop = [])
    {
        $data['path'] = $path;

        return static::create($data)->moveToFinalPath(true)->queueProcessing($crop, $path);
    }

    /**
     * Crop the image.
     *
     * @param  int  $width
     * @param  int  $height
     * @param  int  $x
     * @param  int  $y
     * @return void
     */
    public function crop($width, $height, $x, $y)
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->decode($this->getContent());
        $image->crop($width, $height, $x, $y);
        $this->putContent((string) $image->encode());
        $this->touch();
    }

    /**
     * Watermark the photo.
     *
     * @param  Image|null  $image
     * @return bool
     */
    public function watermark(Image $image = null)
    {
        return app(Watermark::class)->applyTo($this, $image);
    }

    /**
     * Check if watermarked image exists.
     *
     * @return bool
     */
    public function alreadyWatermarked()
    {
        return static::filesystem()->exists($this->watermarkedPath());
    }

    /**
     * Store the watermarked photo.
     *
     * @param  string|resource  $content
     * @return bool
     */
    public function putWatermarkedContent($content)
    {
        return static::filesystem()->put($this->watermarkedPath(), $content);
    }

    /**
     * Get the content of the image file.
     *
     * @return string
     */
    public function getContent()
    {
        return static::filesystem()->get($this->path);
    }

    /**
     * Get read stream.
     *
     * @return resource
     */
    public function getReadStream()
    {
        return static::filesystem()->readStream($this->path);
    }

    /**
     * Put the content into the image file.
     *
     * @param  string  $content
     * @return bool
     */
    public function putContent($content)
    {
        return static::filesystem()->put($this->path, $content);
    }

    /**
     * Move file to final path.
     *
     * @return $this
     */
    public function moveToFinalPath($keepUpload = false)
    {
        static::filesystem()->put(
            $path = $this->finalPath(),
            Storage::disk('public')->readStream($this->path)
        );

        if (! $keepUpload) {
            Storage::disk('public')->delete($this->path);
        }

        return tap($this)->update([
            'path' => $path,
        ]);
    }

    /**
     * Get final path of the image.
     *
     * @param  string|null  $filename
     * @return string
     */
    public function finalPath($filename = null)
    {
        return $this->storageDirectory()
            .'/'.$this->id
            .'/'.($filename ?? $this->filename());
    }

    /**
     * Get base file name.
     *
     * @return string
     */
    protected function filename()
    {
        return basename($this->path);
    }

    /**
     * Queue the resize of the photo.
     *
     * @param  array  $crop
     * @return $this
     */
    public function queueProcessing($crop, $localPublicPath = null)
    {
        ProcessUploadedPhoto::dispatch($this, $crop, $localPublicPath);

        return $this;
    }

    /**
     * Check if photo needs to be watermarked.
     *
     * @return bool
     */
    public function needsToBeWatermarked()
    {
        return ImageLicense::PARTIALLY_OPEN === $this->license;
    }

    /**
     * Get absolute path to the file.
     *
     * @return string
     */
    public function absolutePath()
    {
        return static::filesystem()->path($this->path);
    }

    /**
     * Remove related file.
     *
     * @return void
     */
    public function removeFiles()
    {
        static::filesystem()->delete($this->path);
        static::filesystem()->delete($this->watermarkedPath());
    }

    /**
     * Get filesystem used for storing the photos.
     *
     * @return \Illuminate\Contracts\Filesystem\Filesystem
     */
    public static function filesystem()
    {
        return Storage::disk(config('biologer.photos_disk'));
    }

    /**
     * Map to array containing information for gallery.
     *
     * @return array
     */
    public function forGallery()
    {
        return [
            'url' => $this->public_url,
            'caption' => "&copy; {$this->author} ({$this->license_name})",
        ];
    }

    /**
     * The "booting" method of the model.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::deleted(function ($model) {
            $model->removeFiles();
        });
    }
}
