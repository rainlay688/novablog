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
        return $this->imageUrl(thumbnail: true);
    }

    public function cover(): string
    {
        return $this->imageUrl(thumbnail: false);
    }

    private function imageUrl(bool $thumbnail): string
    {
        $image = $this->feature_image;
        if (! $image) {
            return asset('cover.svg');
        }

        // Existing PortfolioSeeder rows retain their original URLs across deployments.
        if (preg_match('~\Ahttps://picsum\.photos/seed/novablog-portfolio-([1-4]?[0-9])/1400/900\z~', $image, $matches)) {
            return '/portfolio/'.$matches[1].($thumbnail ? '-card.jpg' : '.jpg');
        }

        if (! str_starts_with($image, 'https://picsum.photos/')) {
            return route('cover', $this);
        }

        if ($thumbnail && str_starts_with($image, 'https://picsum.photos/seed/')) {
            return preg_replace('~/[0-9]+/[0-9]+$~', '/640/400', $image);
        }

        return $image;
    }
}
