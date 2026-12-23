<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortfolioSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_portfolio_covers_and_cards_use_complete_same_origin_jpegs(): void
    {
        $this->seed(PortfolioSeeder::class);
        $posts = Post::orderBy('id')->get();
        $this->assertCount(50, $posts);

        foreach ($posts as $index => $post) {
            $this->assertSame("https://picsum.photos/seed/novablog-portfolio-{$index}/1400/900", $post->feature_image);
            $this->assertSame("/portfolio/{$index}.jpg", $post->cover());
            $this->assertSame("/portfolio/{$index}-card.jpg", $post->thumbnail());
            foreach ([$post->cover() => [1400, 900], $post->thumbnail() => [640, 400]] as $url => $dimensions) {
                $file = public_path(ltrim($url, '/'));
                $this->assertFileExists($file);
                $this->assertSame([...$dimensions, IMAGETYPE_JPEG], array_slice(getimagesize($file), 0, 3), $url);
                $this->assertSame("\xFF\xD9", file_get_contents($file, offset: -2), $url);
            }
        }

        $this->get('/')->assertOk()->assertSee('src="/portfolio/0-card.jpg"', false)->assertDontSee('picsum.photos');
        $this->get('/read/a-brass-band-on-the-last-train-north')->assertOk()
            ->assertSee('src="/portfolio/0.jpg"', false)->assertDontSee('picsum.photos');
    }

    public function test_replacement_uploads_continue_to_use_the_protected_cover_route(): void
    {
        $post = Post::factory()->create(['feature_image' => 'covers/upload.jpg']);
        $this->assertSame(route('cover', $post), $post->cover());
        $this->assertSame($post->cover(), $post->thumbnail());
        $post->feature_image = null;
        $this->assertSame(asset('cover.svg'), $post->cover());
    }

    public function test_portfolio_is_complete_and_has_no_demo_login(): void
    {
        $this->artisan('db:seed', ['--class' => 'PortfolioSeeder', '--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('categories', 8);
        $this->assertDatabaseCount('tags', 15);
        $this->assertDatabaseCount('posts', 50);
        $this->assertSame(50, Post::published()->has('likes')->has('tags', '=', 3)->count());
        $this->assertDatabaseCount('post_tag', 150);
        $this->assertDatabaseCount('comments', 100);
        $this->assertSame(50, Comment::whereNotNull('parent_id')->count());
        $this->assertDatabaseCount('likes', 123);
        $this->assertDatabaseCount('portfolio_seed_runs', 1);

        foreach (User::all() as $author) {
            $this->assertStringEndsWith('@portfolio.invalid', $author->email);
            $this->assertFalse(Hash::needsRehash($author->password));
            $this->assertFalse(Hash::check('password', $author->password));
        }

        $this->get('/demo-login')->assertNotFound();
        $this->post('/demo-login')->assertNotFound();
        $this->assertGuest();
    }

    public function test_existing_identities_taxonomy_and_draft_are_preserved(): void
    {
        $owner = User::factory()->create(['username' => 'lina-ortiz']);
        $other = User::factory()->create(['email' => 'lina-ortiz-2@portfolio.invalid']);
        $category = Category::factory()->create(['name' => 'Travel', 'slug' => 'my-travel']);
        $tag = Tag::factory()->create(['name' => 'My City', 'slug' => 'cities']);
        $draft = Post::factory()->for($owner)->for($category)->create([
            'slug' => 'a-brass-band-on-the-last-train-north', 'status' => 'draft',
        ]);
        $draft->tags()->attach($tag);
        $draft->likes()->attach($other);
        $draft->bookmarks()->attach($owner);
        $comment = Comment::factory()->for($owner)->for($draft)->create();
        $records = [$owner, $other, $category, $tag, $draft, $comment];
        foreach ($records as $record) {
            $record->refresh();
        }

        $this->seed(PortfolioSeeder::class);

        foreach ($records as $record) {
            $this->assertSame($record->getAttributes(), $record->fresh()->getAttributes());
        }
        $this->assertDatabaseCount('users', 7);
        $this->assertDatabaseCount('posts', 51);
        $this->assertDatabaseHas('users', ['username' => 'lina-ortiz-3']);
        $this->assertDatabaseHas('tags', ['name' => 'Cities', 'slug' => 'cities-2']);
        $this->assertDatabaseHas('posts', ['slug' => $draft->slug.'-2', 'category_id' => $category->id]);
        $this->assertSame(1, $owner->posts()->count());
        $this->assertSame(0, $other->posts()->count());
        $this->assertSame([$tag->id], $draft->tags()->modelKeys());
        $this->assertSame([$other->id], $draft->likes()->modelKeys());
        $this->assertSame([$owner->id], $draft->bookmarks()->modelKeys());
        $this->assertSame(1, $draft->comments()->count());
    }

    public function test_rerun_after_edits_does_not_change_any_rows(): void
    {
        $this->seed(PortfolioSeeder::class);
        User::firstOrFail()->update(['username' => 'changed-writer', 'email' => 'changed@example.org']);
        Post::query()->whereKey(Post::firstOrFail()->id)->update(['slug' => 'edited-story', 'status' => 'draft']);
        Comment::firstOrFail()->update(['content' => 'A later edit']);
        $before = $this->snapshot();

        $this->travel(2)->days();
        $this->seed(PortfolioSeeder::class);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_failure_rolls_back_the_claim_and_all_sample_data(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Uses a SQLite trigger to simulate a failed insert.');
        }

        DB::statement("CREATE TEMP TRIGGER reject_likes BEFORE INSERT ON likes BEGIN SELECT RAISE(ABORT, 'test interruption'); END");
        try {
            $this->seed(PortfolioSeeder::class);
            $this->fail('Expected the simulated failure.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('test interruption', $exception->getMessage());
        } finally {
            DB::statement('DROP TRIGGER reject_likes');
        }

        foreach (array_keys($this->snapshot()) as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $this->seed(PortfolioSeeder::class);
        $this->assertDatabaseCount('posts', 50);
    }

    /** @return array<string, string> */
    private function snapshot(): array
    {
        $rows = [];
        foreach (['users', 'posts', 'categories', 'tags', 'post_tag', 'comments', 'likes', 'bookmarks', 'portfolio_seed_runs'] as $table) {
            $rows[$table] = DB::table($table)->get()->toJson();
        }

        return $rows;
    }
}
