<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JournalReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_does_not_change_edit_date(): void
    {
        $article = Post::factory()->create(['updated_at' => now()->subDay()]);
        $edited = $article->updated_at;
        $this->get(route('story', $article->slug))->assertOk();
        $this->assertTrue($article->refresh()->updated_at->equalTo($edited));
        $this->assertEquals(1, $article->views_count);
    }

    public function test_separate_engagement_limits_and_escaped_comments(): void
    {
        $post = Post::factory()->create();
        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('react', [$post, 'likes']))->assertRedirect();
        }
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('comment', $post), ['content' => '<em>Example</em>'])->assertRedirect();
        }
        $this->post(route('comment', $post), ['content' => 'Ninth'])->assertTooManyRequests();
        $this->get(route('story', $post->slug))->assertSee('<em>Example</em>')->assertDontSee('<em>Example</em>', false);
        $this->assertDatabaseCount('likes', 1);
    }

    public function test_draft_and_scheduled_posts_are_private_even_when_bookmarked(): void
    {
        $reader = User::factory()->create();
        foreach ([['status' => 'draft'], ['published_at' => now()->addDay()]] as $state) {
            $article = Post::factory()->create($state);
            $article->bookmarks()->attach($reader);
            $this->actingAs($reader)->get(route('dashboard'))->assertDontSee($article->title);
            $this->get(route('posts.edit', $article))->assertForbidden();
            $this->get(route('story', $article->slug))->assertForbidden();
            $this->post(route('comment', $article), ['content' => 'testing'])->assertForbidden();
            foreach (['likes', 'bookmarks'] as $kind) {
                $this->post(route('react', [$article, $kind]))->assertNotFound();
            }
        }
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_replies_must_target_a_root_in_the_same_article(): void
    {
        $root = Comment::factory()->create();
        $reply = Comment::factory()->create(['post_id' => $root->post_id, 'parent_id' => $root->id]);
        $this->actingAs($root->user);
        foreach ([[Post::factory()->create(), $root], [$root->post, $reply]] as [$post,$parent]) {
            $this->post(route('comment', $post), ['parent_id' => $parent->id, 'content' => 'Invalid'])->assertSessionHasErrors('parent_id');
        }
        $this->assertDatabaseCount('comments', 2);
    }

    public function test_guest_actions_require_sign_in(): void
    {
        $article = Post::factory()->create();
        foreach (['likes', 'bookmarks'] as $kind) {
            $this->post(route('react', [$article, $kind]))->assertRedirect(route('login'));
            $this->delete(route('react', [$article, $kind]))->assertRedirect(route('login'));
        }
        $this->get(route('posts.edit', $article))->assertRedirect(route('login'));
    }

    public function test_avatar_replacement_and_account_cleanup(): void
    {
        Storage::fake('local');
        $writer = User::factory()->create();
        $this->actingAs($writer);
        $fields = $writer->only(['name', 'email', 'username']);
        $this->patch('/profile', $fields + ['avatar' => UploadedFile::fake()->create('invalid.txt')])->assertSessionHasErrors('avatar');
        $this->patch('/profile', $fields + ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $previous = $writer->refresh()->avatar;
        $this->get(route('avatar', $writer))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->patch('/profile', $fields + ['avatar' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($previous);
        $avatar = $writer->refresh()->avatar;
        $cover = UploadedFile::fake()->image('cover.jpg')->store('covers', 'local');
        Post::factory()->for($writer)->create(['feature_image' => $cover]);
        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        Storage::disk('local')->assertMissing([$cover, $avatar]);
    }
}
