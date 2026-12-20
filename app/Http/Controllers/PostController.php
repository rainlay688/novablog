<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function create()
    {
        return $this->edit(new Post);
    }

    public function edit(Post $post)
    {
        return view('editor', ['post' => $post, 'categories' => Category::orderBy('name')->get(), 'tags' => Tag::orderBy('name')->get()]);
    }

    public function store(PostRequest $request)
    {
        return $this->update($request, $request->user()->posts()->make());
    }

    public function update(PostRequest $request, Post $post)
    {
        $old = $post->feature_image;
        $post->fill($request->safe()->except(['feature_image', 'tags']));
        if (! $post->exists) {
            $base = Str::limit(Str::slug($post->title), 220, '') ?: 'story';
            $post->slug = $base;
            for ($i = 2; Post::whereSlug($post->slug)->exists(); $i++) {
                $post->slug = $base.'-'.$i;
            }
        }
        $post->published_at = $post->status === 'published' ? ($post->published_at ?? now()) : null;
        if ($request->hasFile('feature_image')) {
            $post->feature_image = $request->file('feature_image')->store('covers', 'local');
            abort_unless($post->feature_image, 500);
        }
        DB::transaction(function () use ($post, $request) {
            $post->save();
            $post->tags()->sync($request->validated('tags', []));
        });
        if ($old !== $post->feature_image) {
            $this->removeCover($old);
        }

        return redirect()->route('story', $post->slug)->with('status', 'Article saved.');
    }

    public function destroy(Post $post)
    {
        $post->delete();
        $this->removeCover($post->feature_image);

        return redirect()->route('dashboard')->with('status', 'Article deleted.');
    }

    private function removeCover(?string $path): void
    {
        if ($path && str_starts_with($path, 'covers/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
