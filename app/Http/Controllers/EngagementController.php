<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EngagementController extends Controller
{
    public function react(Request $request, Post $post, string $kind): RedirectResponse
    {
        abort_unless($post->isPublic(), 404);
        $relation = $kind === 'likes' ? $post->likes() : $post->bookmarks();
        if ($request->isMethod('delete')) {
            $relation->detach($request->user()->id);
        } else {
            try {
                DB::transaction(fn () => $relation->syncWithoutDetaching([$request->user()->id]));
            } catch (UniqueConstraintViolationException $exception) {
                if (! $relation->whereKey($request->user()->id)->exists()) {
                    throw $exception;
                }
            }
        }

        return redirect()->route('story', [$post->slug, 'page' => $request->integer('page', 1)])->withFragment('reactions');
    }

    public function comment(CommentRequest $request, Post $post): RedirectResponse
    {
        abort_unless($post->isPublic(), 404);
        $comment = $post->comments()->make($request->validated());
        $comment->user()->associate($request->user());
        $comment->save();

        return redirect()->route('story', [$post->slug, 'page' => $request->integer('page', 1)])->withFragment('discussion')->with('status', 'Comment added.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $post = $comment->post;
        $comment->delete();
        if (! $post->isPublic()) {
            return redirect()->route('dashboard')->with('status', 'Comment removed.');
        }

        return redirect()->route('story', [$comment->post->slug, 'page' => request()->integer('page', 1)])->withFragment('discussion')->with('status', 'Comment removed.');
    }
}
