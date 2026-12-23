<?php

namespace App\Http\Controllers;

use App\Http\CanonicalUrl;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __construct(private readonly CanonicalUrl $urls) {}

    public function index(Request $request, ?User $writer = null): View
    {
        $f = $request->validate(['q' => 'nullable|string|max:150', 'category' => 'nullable|string|max:255', 'author' => 'nullable|string|max:255', 'tag' => 'nullable|string|max:255', 'sort' => 'nullable|in:latest,oldest,views,likes']);
        $query = Post::published()->cards();
        if ($writer) {
            $query->whereBelongsTo($writer);
        }
        $term = $f['q'] ?? null;
        if (filled($term)) {
            $query->where(fn ($q) => $q->whereLike('title', "%$term%")->orWhereLike('body', "%$term%"));
        }
        foreach (['category' => 'category', 'tag' => 'tags', 'author' => 'user'] as $key => $relation) {
            $value = $f[$key] ?? null;
            if (filled($value)) {
                $query->whereRelation($relation, $key === 'author' ? 'username' : 'slug', $value);
            }
        }
        match ($f['sort'] ?? 'latest') {
            'oldest' => $query->oldest('published_at'),
            'views' => $query->orderByDesc('views_count'),
            'likes' => $query->orderByDesc('likes_count'),
            default => $query->latest('published_at')
        };
        $posts = $query->orderByDesc('id')->paginate(9)->withQueryString();
        $categories = Category::withCount(['posts' => fn ($q) => $q->published()])->orderByDesc('posts_count')->get();
        $home = ! $writer && ! array_filter($f, fn ($v) => filled($v)) && $posts->onFirstPage();
        $featured = $home ? Post::published()->cards()->orderByDesc('views_count')->first() : null;
        $trending = $home ? Post::published()->cards()->orderByDesc('likes_count')->orderByDesc('comments_count')->limit(3)->get() : null;

        $canonical = null;
        if ($home) {
            $canonical = $this->urls->route('home');
        } elseif ($posts->onFirstPage() && $posts->isNotEmpty()) {
            $filters = array_filter($f, fn ($value) => filled($value));
            if (! $writer && array_keys($filters) === ['category']) {
                $canonical = $this->urls->category($posts->first()->category->slug);
            } elseif ($writer && ! $filters) {
                $canonical = $this->urls->route('author', ['writer' => $writer->username]);
            }
        }

        return view('journal', compact('posts', 'categories', 'writer', 'featured', 'trending', 'canonical') + ['tags' => Tag::orderBy('name')->get(['name', 'slug']), 'authors' => $writer ? [] : User::whereHas('posts', fn ($q) => $q->published())->orderBy('name')->get(['name', 'username'])]);
    }

    public function show(Request $request, Post $post): View
    {
        $post->load(['user', 'category', 'tags'])->loadCount('likes');
        if ($post->isPublic() && ! $request->isMethod('head')) {
            Post::whereKey($post)->toBase()->increment('views_count');
            $post->views_count++;
        }
        $comments = $post->comments()->whereNull('parent_id')->with(['user', 'replies.user'])->latest()->paginate(15);
        foreach ($comments as $comment) {
            $comment->setRelation('post', $post);
            foreach ($comment->replies as $reply) {
                $reply->setRelation('post', $post);
            }
        }
        $related = Post::published()->cards()->where('category_id', $post->category_id)->whereKeyNot($post->id)->latest('published_at')->limit(3)->get();

        $canonical = $post->isPublic() ? $this->urls->story($post->slug) : null;

        return view('story', compact('post', 'comments', 'related', 'canonical'));
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $stats = $user->posts()->selectRaw("count(*) as total, count(case when status='published' then 1 end) as published, coalesce(sum(views_count),0) as views")->first();
        $metrics = ['Posts' => $stats->total, 'Published' => $stats->published, 'Drafts' => $stats->total - $stats->published, 'Views' => $stats->views, 'Likes' => DB::table('likes')->whereIn('post_id', $user->posts()->select('id'))->count(), 'Comments' => DB::table('comments')->whereIn('post_id', $user->posts()->select('id'))->count()];

        return view('dashboard', ['metrics' => $metrics, 'posts' => $user->posts()->select(['id', 'title', 'slug', 'status'])->latest('updated_at')->orderByDesc('id')->paginate(10)->withQueryString(), 'saved' => $user->bookmarks()->published()->cards()->latest('published_at')->orderByDesc('posts.id')->paginate(6, ['*'], 'saved')->withQueryString()]);
    }
}
