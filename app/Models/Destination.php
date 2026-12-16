<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    protected $guarded = ['id'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('display_order')->orderBy('id');
    }

    public function getBannerUrlAttribute(): string
    {
        return $this->banner_image
            ? asset('storage/'.$this->banner_image)
            : asset('images/banner-'.$this->slug.'.svg');
    }
}
