<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private function fields(): array
    {
        return ['title' => 'Wind and water', 'body' => '<script>alert(42)</script>', 'excerpt' => 'From the coast', 'category_id' => Category::factory()->create()->id, 'status' => 'draft'];
    }

    public function test_editor_and_private_draft_lifecycle(): void
    {
        $owner = User::factory()->create();
        $data = $this->fields();
        $this->post('/posts', $data)->assertRedirect('/login');
        $this->actingAs($owner)->get('/posts/create')->assertOk();
        $this->post('/posts', $data)->assertSessionHasNoErrors()->assertRedirect('/read/wind-and-water');
        $this->post('/posts', $data)->assertRedirect('/read/wind-and-water-2');
        $post = Post::first();
        $this->get('/read/wind-and-water')->assertOk()->assertSee('Private draft')->assertDontSee('<script>alert(42)', false);
        $this->get('/dashboard')->assertOk()->assertSee($post->title);
        $this->get("/posts/$post->id/edit")->assertOk();
        $this->actingAs(User::factory()->create())->get('/read/wind-and-water')->assertForbidden();
        $this->put("/posts/$post->id", $data)->assertForbidden();
        $this->delete("/posts/$post->id")->assertForbidden();
        $this->actingAs($owner)->put("/posts/$post->id", ['status' => 'published'] + $data)->assertRedirect();
        $this->assertTrue($post->refresh()->isPublic());
        $this->delete("/posts/$post->id")->assertRedirect('/dashboard');
        $this->assertModelMissing($post);
    }

    public function test_guests_and_search_filters(): void
    {
        $p = Post::factory()->create(['body' => 'winter journey']);
        $t = Tag::factory()->create();
        $p->tags()->attach($t);
        $d = Post::factory()->create(['user_id' => $p->user_id, 'status' => 'draft', 'title' => 'Secret story']);
        $this->get('/read/'.$d->slug)->assertForbidden();
        $this->get('/')->assertOk()->assertSee($p->title)->assertDontSee($d->title);
        $this->get('/authors/'.$p->user->username)->assertOk()->assertSee($p->title)->assertDontSee($d->title);
        $this->get('/?'.http_build_query(['q' => 'winter', 'tag' => $t->slug, 'category' => $p->category->slug, 'author' => $p->user->username, 'sort' => 'likes']))->assertOk()->assertSee($p->title);
        $this->get('/?q=missingtext')->assertDontSee($p->title);
        $this->get('/read/'.$p->slug)->assertOk();
        $this->assertEquals(1, $p->refresh()->views_count);
    }

    public function test_comment_threads_and_moderation(): void
    {
        $p = Post::factory()->create();
        $u = User::factory()->create();
        $url = "/posts/$p->id/comments";
        $this->post($url, ['content' => 'x'])->assertRedirect('/login');
        $this->actingAs($u)->post($url, ['content' => 'First'])->assertRedirect();
        $c = Comment::first();
        $this->post($url, ['content' => 'Reply here', 'parent_id' => $c->id])->assertRedirect();
        $this->get('/read/'.$p->slug)->assertOk()->assertSee('Reply here');
        $this->actingAs(User::factory()->create())->delete('/comments/'.$c->id)->assertForbidden();
        $this->actingAs($p->user)->delete('/comments/'.$c->id)->assertRedirect();
        $this->assertModelMissing($c);
        $this->actingAs($u)->delete('/comments/'.Comment::first()->id)->assertRedirect();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_engagement_and_database_constraints(): void
    {
        $p = Post::factory()->create();
        $u = User::factory()->create();
        foreach (['likes', 'bookmarks'] as $kind) {
            $url = "/posts/$p->id/$kind";
            $this->actingAs($u)->post($url)->assertRedirect();
            $this->post($url)->assertRedirect();
            $this->assertDatabaseCount($kind, 1);
            try {
                DB::table($kind)->insert(['user_id' => $u->id, 'post_id' => $p->id]);
                $this->fail('Duplicate accepted');
            } catch (UniqueConstraintViolationException) {
                $this->assertDatabaseCount($kind, 1);
            }
            $this->get('/dashboard')->assertOk();
            $this->delete($url)->assertRedirect();
            $this->assertDatabaseCount($kind, 0);
        }
    }

    public function test_image_validation_and_private_cover(): void
    {
        Storage::fake('local');
        $data = $this->fields();
        $this->actingAs(User::factory()->create())->post('/posts', $data + ['feature_image' => UploadedFile::fake()->create('bad.php', 3)])->assertSessionHasErrors('feature_image');
        $this->post('/posts', $data + ['feature_image' => UploadedFile::fake()->image('ok.jpg')])->assertSessionHasNoErrors();
        $p = Post::firstOrFail();
        $this->get(route('cover', $p))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('cover', $p))->assertForbidden();
    }

    public function test_filter_pagination_and_order(): void
    {
        $user = User::factory()->create();
        Post::factory()->count(10)->for($user)->create(['body' => 'orchard']);
        $p = Post::factory()->for($user)->create(['body' => 'orchard', 'views_count' => 450]);
        $this->get('/?q=orchard&sort=views')->assertOk()->assertSee($p->title)->assertSee('q=orchard&amp;sort=views&amp;page=2', false);
        $this->get('/?q=orchard&sort=views&page=2')->assertOk()->assertDontSee($p->title);
    }

    public function test_demo(): void
    {
        $this->seed();
        foreach (['posts' => 50, 'users' => 5, 'categories' => 8, 'tags' => 15, 'comments' => 100] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->get('/')->assertOk()->assertSee('Trending now');
        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }
}
