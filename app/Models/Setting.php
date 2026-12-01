<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const CACHE_KEY = 'settings';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted(): void
    {
        $forget = static fn () => Cache::forget(self::CACHE_KEY);

        static::saved($forget);
        static::deleted($forget);
    }

    public function registerMediaCollections(?Media $media = null): void
    {
        $this->addMediaCollection('logo')
            ->singleFile();

        $this->addMediaCollection('logoDark')
            ->singleFile();

        $this->addMediaCollection('fav')
            ->singleFile();

        $this->addMediaCollection('breadcrumb')
            ->singleFile();
    }
}
