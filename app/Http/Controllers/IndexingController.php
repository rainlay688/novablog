<?php

namespace App\Http\Controllers;

use App\Http\CanonicalUrl;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use XMLWriter;

final class IndexingController extends Controller
{
    private const PAGE_SIZE = 10000;

    public function __construct(private readonly CanonicalUrl $urls) {}

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".$this->urls->route('sitemap')."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(?int $page = null): Response
    {
        $published = Post::published()->toBase();
        $activity = (clone $published)->select('category_id')
            ->selectRaw('COUNT(*) AS total, MAX(published_at) AS published_at, MAX(updated_at) AS edited_at')
            ->groupBy('category_id');

        $categories = Category::query()
            ->joinSub($activity, 'activity', 'activity.category_id', '=', 'categories.id')
            ->orderBy('categories.id')
            ->toBase()->get(['categories.slug', 'categories.updated_at', 'activity.*']);

        $pages = (int) ceil((1 + $categories->count() + $categories->sum('total')) / self::PAGE_SIZE);
        $index = $pages > 1 && $page === null;
        abort_if($page !== null && ($pages === 1 || $page > $pages), 404);

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, $index ? 'sitemapindex' : 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        if ($index) {
            for ($number = 1; $number <= $pages; $number++) {
                $xml->startElement('sitemap');
                $xml->writeElement('loc', $this->urls->route('sitemap.page', ['page' => $number]));
                $xml->endElement();
            }
        } else {
            // The homepage and active categories precede the articles in the same ordered list.
            $offset = (($page ?? 1) - 1) * self::PAGE_SIZE;
            $remaining = self::PAGE_SIZE;
            if ($offset === 0) {
                $latest = max($categories->max('published_at'), $categories->max('edited_at'), $categories->max('updated_at'));
                $this->writeUrl($xml, $this->urls->route('home'), $latest);
                $remaining--;
            }

            foreach ($categories->slice(max(0, $offset - 1), $remaining) as $category) {
                $latest = max($category->published_at, $category->edited_at, $category->updated_at);
                $this->writeUrl($xml, $this->urls->category($category->slug), $latest);
                $remaining--;
            }

            if ($remaining > 0) {
                $posts = $published->select(['slug', 'published_at', 'updated_at'])
                    ->orderBy('id')->offset(max(0, $offset - 1 - $categories->count()))->limit($remaining);

                foreach ($posts->cursor() as $post) {
                    $this->writeUrl($xml, $this->urls->story($post->slug), max($post->published_at, $post->updated_at));
                }
            }
        }

        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    private function writeUrl(XMLWriter $xml, string $location, ?string $modified): void
    {
        $xml->startElement('url');
        $xml->writeElement('loc', $location);
        if ($modified !== null) {
            $xml->writeElement('lastmod', Carbon::parse($modified)->utc()->toAtomString());
        }
        $xml->endElement();
    }
}
