<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_error_is_linked_to_the_email_field(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'not-an-email',
            'password' => 'temporary-input',
        ])->assertSessionHasErrors('email');

        $this->withCookie(config('session.cookie'), session()->getId())->get('/login')->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('id="email-error"', false)
            ->assertDontSee('temporary-input');
    }

    public function test_password_errors_stay_in_the_correct_form(): void
    {
        $this->actingAs(User::factory()->create())->from('/profile')
            ->put('/password', ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->withCookie(config('session.cookie'), session()->getId())->get('/profile')->assertOk()
            ->assertSee('aria-describedby="update_password_current_password-error"', false)
            ->assertDontSee('id="password-error"', false);
    }

    public function test_editor_errors_and_escaped_text_survive_validation(): void
    {
        $this->actingAs(User::factory()->create())->from('/posts/create')
            ->post('/posts', ['body' => '</textarea><script>bad()</script>'])
            ->assertSessionHasErrors(['title', 'category_id', 'excerpt']);

        $this->withCookie(config('session.cookie'), session()->getId())->get('/posts/create')->assertOk()
            ->assertSee('aria-describedby="title-error"', false)
            ->assertSee('aria-describedby="category_id-error"', false)
            ->assertSee('aria-describedby="excerpt-error"', false)
            ->assertSee('</textarea><script>bad()</script>')
            ->assertDontSee('<script>bad()</script>', false);
    }

    public function test_comment_validation_targets_the_original_reply(): void
    {
        $post = Post::factory()->create();
        $root = $post->comments()->make(['content' => 'Discussion']);
        $root->user()->associate($post->user);
        $root->save();
        $url = route('story', $post->slug);

        $this->actingAs($post->user)->from($url)
            ->post(route('comment', $post), ['parent_id' => $root->id, 'content' => ' '])
            ->assertSessionHasErrors('content');

        $this->withCookie(config('session.cookie'), session()->getId())->get($url)->assertOk()
            ->assertSee('aria-describedby="reply-'.$root->id.'-error"', false)
            ->assertDontSee('aria-describedby="content-error"', false);
    }
}
