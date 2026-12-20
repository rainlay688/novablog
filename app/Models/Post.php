<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'excerpt', 'body', 'category_id', 'status', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'likes');
    }

    public function bookmarks()
    {
        return $this->belongsToMany(User::class, 'bookmarks');
    }

    public function scopePublished(Builder $q)
    {
        return $q->where('status', 'published')->where('published_at', '<=', now());
    }

    public function scopeCards(Builder $q)
    {
        return $q->with(['category:id,name,slug', 'user:id,name,username,avatar'])->withCount(['likes', 'comments']);
    }

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->published_at?->lte(now());
    }

    public function minutes(): int
    {
        return max(1, ceil(str_word_count($this->body) / 220));
    }

    public function thumbnail(): string
    {
        $cover = $this->cover();
        if (str_starts_with($cover, 'https://picsum.photos/seed/')) {
            return preg_replace('~/[0-9]+/[0-9]+$~', '/640/400', $cover);
        }

        return $cover;
    }

    public function cover(): string
    {
        return $this->feature_image ? (str_starts_with($this->feature_image, 'https://picsum.photos/') ? $this->feature_image : route('cover', $this)) : asset('cover.svg');
    }
}
