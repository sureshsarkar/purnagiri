<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    protected $guarded = ['id'];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    public function getUrlAttribute(): string
    {
        return str_starts_with($this->image, 'images/') ? asset($this->image) : asset('storage/'.$this->image);
    }
}
