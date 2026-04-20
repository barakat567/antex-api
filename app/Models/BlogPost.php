<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    protected $fillable = [
        'title_ar', 'title_en', 'slug', 'content_ar', 'content_en',
        'excerpt_ar', 'excerpt_en', 'category', 'image',
        'author_id', 'read_time', 'views', 'published', 'published_date',
    ];

    protected $casts = [
        'published_date' => 'date',
        'published' => 'boolean',
    ];

    public function author() { return $this->belongsTo(User::class, 'author_id'); }
}
