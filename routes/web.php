<?php

use App\Http\Controllers\EngagementController;
use App\Http\Controllers\IndexingController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/robots.txt', [IndexingController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [IndexingController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap-{page}.xml', [IndexingController::class, 'sitemap'])
    ->where('page', '[1-9][0-9]{0,4}')->name('sitemap.page');

Route::get('/', [JournalController::class, 'index'])->name('home');
Route::get('/authors/{writer:username}', [JournalController::class, 'index'])->name('author');
Route::get('/read/{post:slug}', [JournalController::class, 'show'])->can('view', 'post')->name('story');
Route::get('/covers/{post}', function (Post $post) {
    abort_unless(str_starts_with($post->feature_image ?? '', 'covers/'), 404);

    return Storage::disk('local')->response($post->feature_image, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
})->can('view', 'post')->name('cover');
Route::get('/avatars/{user}', function (User $user) {
    abort_unless($user->avatar, 404);

    return Storage::disk('local')->response($user->avatar, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300']);
})->name('avatar');
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [JournalController::class, 'dashboard'])->name('dashboard');
    Route::resource('posts', PostController::class)->except(['show'])->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middlewareFor(['edit', 'update'], 'can:update,post')->middlewareFor('destroy', 'can:delete,post');
    Route::match(['post', 'delete'], '/posts/{post}/{kind}', [EngagementController::class, 'react'])->whereIn('kind', ['likes', 'bookmarks'])->middleware('throttle:40,1,reactions')->name('react');
    Route::post('/posts/{post}/comments', [EngagementController::class, 'comment'])->middleware('throttle:8,1,discussion')->name('comment');
    Route::delete('/comments/{comment}', [EngagementController::class, 'destroy'])->can('delete', 'comment')->middleware('throttle:30,1,moderation')->name('remove');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
require __DIR__.'/auth.php';
