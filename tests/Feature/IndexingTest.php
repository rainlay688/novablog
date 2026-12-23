<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;
use Tests\TestCase;

class IndexingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://journal.example/']);
        $this->travelTo('2026-05-20 12:00:00');
    }

    private function xml(string $path = '/sitemap.xml'): SimpleXMLElement
    {
        $response = $this->get('http://proxy.example'.$path)->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $document = simplexml_load_string($response->getContent(), SimpleXMLElement::class, LIBXML_NONET);
        $this->assertInstanceOf(SimpleXMLElement::class, $document);
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $document->getDocNamespaces()['']);

        return $document;
    }

    public function test_sitemap_only_lists_active_categories_and_published_articles_on_the_configured_origin(): void
    {
        $category = Category::factory()->create(['slug' => 'travel', 'updated_at' => now()->subWeek()]);
        $post = Post::factory()->for($category)->create([
            'slug' => 'the-ferry', 'published_at' => now()->subDays(3), 'updated_at' => now()->subDay(),
        ]);
        Category::factory()->create(['slug' => 'empty']);
        Post::factory()->create(['status' => 'draft']);
        Post::factory()->create(['published_at' => null]);
        Post::factory()->for($category)->create(['published_at' => now()->addHour()]);

        $xml = $this->xml();
        $this->assertSame('urlset', $xml->getName());
        $this->assertCount(3, $xml->url);
        foreach (['/', '/?category=travel', '/read/the-ferry'] as $position => $path) {
            $this->assertSame('https://journal.example'.$path, (string) $xml->url[$position]->loc);
            $this->assertSame('2026-05-19T12:00:00+00:00', (string) $xml->url[$position]->lastmod);
        }
        $this->assertEquals(0, $post->fresh()->views_count);
    }

    public function test_new_publications_scheduled_posts_and_unpublishing_are_reflected_without_regeneration(): void
    {
        $category = Category::factory()->create();
        $pending = Post::factory()->for($category)->create([
            'published_at' => now()->addHour(), 'updated_at' => now()->subDay(),
        ]);
        $empty = $this->xml();
        $this->assertCount(1, $empty->url);
        $this->assertFalse(isset($empty->url[0]->lastmod));

        $post = Post::factory()->for($category)->create(['updated_at' => null]);
        $this->assertCount(3, $this->xml()->url);
        $this->travel(2)->hours();
        $xml = $this->xml();
        $this->assertCount(4, $xml->url);
        $this->assertSame('https://journal.example/read/'.$pending->slug, (string) $xml->url[2]->loc);
        $this->assertSame('2026-05-20T13:00:00+00:00', (string) $xml->url[2]->lastmod);
        $this->assertSame('2026-05-20T12:00:00+00:00', (string) $xml->url[3]->lastmod);

        $post->update(['status' => 'draft']);
        $pending->update(['status' => 'draft']);
        $this->assertCount(1, $this->xml()->url);
    }

    public function test_query_values_are_encoded_and_xml_special_characters_round_trip(): void
    {
        $category = Category::factory()->create(['slug' => 'art & design']);
        Post::factory()->for($category)->create(['slug' => 'research&development']);
        $xml = $this->xml();
        $this->assertSame('https://journal.example/?category=art%20%26%20design', (string) $xml->url[1]->loc);
        $this->assertSame('https://journal.example/read/research&development', (string) $xml->url[2]->loc);
    }

    public function test_robots_points_to_the_same_https_sitemap_without_a_static_override(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
        $this->get('http://proxy.example/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent("User-agent: *\nDisallow:\n\nSitemap: https://journal.example/sitemap.xml\n");
    }

    public function test_public_pages_match_the_sitemap_while_private_and_search_pages_are_noindex(): void
    {
        $category = Category::factory()->create(['slug' => 'travel']);
        Post::factory()->for($category)->create(['slug' => 'the-ferry']);
        $draft = Post::factory()->create(['status' => 'draft']);

        foreach (['/', '/?category=travel', '/read/the-ferry'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('<link rel="canonical" href="https://journal.example'.$path.'">', false)
                ->assertDontSee('noindex');
        }
        foreach (['/login', '/register', '/?q=ferry', '/?sort=views', '/?category=empty', '/?page=2'] as $path) {
            $this->get($path)->assertOk()->assertSee('noindex, follow')->assertDontSee('rel="canonical"', false);
        }
        $this->actingAs($draft->user)->get('/read/'.$draft->slug)->assertOk()->assertSee('noindex, follow');
        $this->get('/dashboard')->assertOk()->assertSee('noindex, follow');
        $this->assertCount(3, $this->xml()->url);
    }

    public function test_larger_catalogs_split_into_distinct_sitemap_pages(): void
    {
        $category = Category::factory()->create();
        $author = User::factory()->create();
        $fields = [
            'category_id' => $category->id, 'user_id' => $author->id, 'status' => 'published',
            'published_at' => now(), 'title' => 'Sample', 'excerpt' => 'Preview', 'body' => 'Story',
        ];
        for ($batch = 0; $batch < 100; $batch++) {
            $rows = [];
            for ($row = 1; $row <= 100; $row++) {
                $rows[] = $fields + ['slug' => 'story-'.($batch * 100 + $row)];
            }
            DB::table('posts')->insert($rows);
        }

        $index = $this->xml();
        $this->assertSame('sitemapindex', $index->getName());
        $this->assertCount(2, $index->sitemap);
        $this->assertSame('https://journal.example/sitemap-1.xml', (string) $index->sitemap[0]->loc);
        $this->assertSame('https://journal.example/sitemap-2.xml', (string) $index->sitemap[1]->loc);
        $first = $this->xml('/sitemap-1.xml');
        $this->assertCount(10000, $first->url);
        $this->assertSame('https://journal.example/read/story-9998', (string) $first->url[9999]->loc);
        $last = $this->xml('/sitemap-2.xml');
        $this->assertCount(2, $last->url);
        $this->assertSame('https://journal.example/read/story-9999', (string) $last->url[0]->loc);
        $this->assertSame('https://journal.example/read/story-10000', (string) $last->url[1]->loc);
        $this->get('/sitemap-3.xml')->assertNotFound();
    }
}
