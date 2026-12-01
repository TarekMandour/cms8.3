<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = ['id', 'created_at', 'updated_at'];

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
