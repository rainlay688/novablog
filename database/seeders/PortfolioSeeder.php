<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PortfolioSeeder extends Seeder
{
    private const COLLECTION = 'novablog-portfolio-v1';

    private const AUTHORS = [
        'lina-ortiz' => ['Lina Ortiz', 'Travel writer and former night train attendant. I keep a paper atlas on my desk in Porto.'],
        'marcus-vale' => ['Marcus Vale', 'Industrial designer in Bristol writing about the objects we repair and the streets we share.'],
        'hana-mori' => ['Hana Mori', 'Documentary photographer in Osaka. I collect old cameras and record family recipes.'],
        'samir-darzi' => ['Samir Darzi', 'Community radio producer based in Montréal, covering independent culture and small technology projects.'],
        'ada-nwosu' => ['Ada Nwosu', 'Field naturalist and allotment gardener in Glasgow. Most of my stories begin with a walk before breakfast.'],
    ];

    /** Titles follow the order of the fifty leads in StoryCopy. */
    private const SECTIONS = [
        'Travel' => [
            'tags' => ['Journeys', 'Cities', 'Fieldwork'],
            'titles' => ['A Brass Band on the Last Train North', 'The Winter Ferry Club', 'Behind the Blue Tiles of Lisbon', 'Kyoto by the Old Canal', 'The Midnight Bus Home', 'Winter in a Seaside Hotel', 'The Passing Places of Skye'],
            'exchange' => ['Did you follow a set itinerary after that first morning?', 'Only the return ticket was fixed. The best detours came from people I met along the way.'],
        ],
        'Design' => [
            'tags' => ['Craft', 'Architecture', 'Cities'],
            'titles' => ['What a Loose Joint Tells a Chair Maker', 'Two Arrows at the Station', 'One Typeface at Two Scales', 'The Weight of a Front Door', 'A Library on Wheels', 'Three Maps of One River', 'The Letters Above the Shop'],
            'exchange' => ['Which sketch did the team keep on the wall?', 'The one with the pencil marks. It explained the changes better than the finished drawing.'],
        ],
        'Culture' => [
            'tags' => ['Community', 'Arts', 'History'],
            'titles' => ['Wednesday at the Neighborhood Cinema', 'A Kitchen Dictionary in Three Voices', 'A Second Life for a Record Press', 'The Bookshop That Opens at Eleven', 'How Buskers Share a Street', 'A Darkroom Beneath the City'],
            'exchange' => ['How do new people find the group?', 'Mostly through friends. A few found the handwritten notice in the library.'],
        ],
        'Nature' => [
            'tags' => ['Outdoors', 'Fieldwork', 'Conservation'],
            'titles' => ['Foxes Along the Railway', 'The First Inch of a New Forest', 'Where the Glacier Used to End', 'A Chorus After the Rain', 'A Wetland Hidden on the Map', 'Listening Through the Ice'],
            'exchange' => ['Were the early notebooks kept by the same observer?', 'Three people took turns. They used the same recording sheet so the years could be compared.'],
        ],
        'Food' => [
            'tags' => ['Recipes', 'Craft', 'Community'],
            'titles' => ['A Recipe Measured in Handfuls', 'The Hour After the Bread Comes Out', 'Before Sunrise at the Market', 'Four Siblings and an Olive Grove', 'The Year in Pickle Jars', 'Six Cooks Around One Stove'],
            'exchange' => ['Did you keep notes on the two batches?', 'Yes, including the room temperature. That was the detail I used to leave out.'],
        ],
        'Technology' => [
            'tags' => ['Tools', 'Open Source', 'History'],
            'titles' => ['The Small Web Directory', 'The Volunteers Behind a Library', 'A Radio Held Together by Ordinary Screws', 'A Field Kit Without Reception', 'Rescuing the Early Web', 'Family Photos on a Retired Laptop'],
            'exchange' => ['What changed on the first page of the instructions?', 'We added a picture of the finished setup and a checklist for the first five minutes.'],
        ],
        'Photography' => [
            'tags' => ['Film', 'Arts', 'Fieldwork'],
            'titles' => ['Twelve Minutes of Blue', 'The Film at the Back of the Fridge', 'Winter Light on Concrete', 'Three Generations Against One Backdrop', 'A City in Black and White', 'Fifty Sundays on the Same Corner'],
            'exchange' => ['Did you crop the final photograph?', 'I kept the whole frame. The person at the edge gives the picture its scale.'],
        ],
        'Life' => [
            'tags' => ['Essays', 'Community', 'Outdoors'],
            'titles' => ['What Changed When We Closed on Fridays', 'Leaving a Square Empty', 'A Pressed Leaf Across Two Oceans', 'Breakfast Without a Screen', 'A Writing Desk on the Landing', 'The Garden Between Our Houses'],
            'exchange' => ['Are you still keeping the diary?', 'I write on Sundays now. It gives me a little distance from the week.'],
        ],
    ];

    public function run(): void
    {
        if (DB::table('portfolio_seed_runs')->where('collection', self::COLLECTION)->exists()) {
            $this->command?->info('Portfolio already imported. No changes made.');

            return;
        }

        // Hash before acquiring the SQLite write lock. Never persist or print plaintext.
        $hashes = [];
        foreach (self::AUTHORS as $handle => $author) {
            $hashes[$handle] = Hash::make(bin2hex(random_bytes(32)));
        }

        $created = DB::transaction(function () use ($hashes): bool {
            // The unique claim and all dependent rows commit or roll back together.
            if (! DB::table('portfolio_seed_runs')->insertOrIgnore([
                'collection' => self::COLLECTION, 'seeded_at' => now(),
            ])) {
                return false;
            }

            $authors = $this->createAuthors($hashes);
            $index = 0;
            foreach (self::SECTIONS as $name => $section) {
                $category = $this->taxonomyId('categories', $name);
                $tags = array_map(fn (string $tag): int => $this->taxonomyId('tags', $tag), $section['tags']);

                foreach ($section['titles'] as $title) {
                    $this->publish($index++, $title, $category, $tags, $authors, $section['exchange']);
                }
            }

            return true;
        });

        $this->command?->info($created ? 'Imported 50 portfolio articles.' : 'Portfolio already imported. No changes made.');
    }

    /**
     * @param  array<string, string>  $hashes
     * @return list<int>
     */
    private function createAuthors(array $hashes): array
    {
        $ids = [];
        foreach (self::AUTHORS as $handle => [$name, $bio]) {
            $username = $handle;
            $suffix = 1;
            while (DB::table('users')->where('username', $username)->orWhere('email', $username.'@portfolio.invalid')->exists()) {
                $username = $handle.'-'.++$suffix;
            }

            $joined = now()->subDays(90);
            $ids[] = DB::table('users')->insertGetId([
                'username' => $username, 'name' => $name, 'bio' => $bio,
                'email' => $username.'@portfolio.invalid', 'password' => $hashes[$handle],
                'created_at' => $joined, 'updated_at' => $joined,
            ]);
        }

        return $ids;
    }

    private function taxonomyId(string $table, string $name): int
    {
        $existing = DB::table($table)->where('name', $name)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        return DB::table($table)->insertGetId([
            'name' => $name, 'slug' => $this->availableSlug($table, $name),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function availableSlug(string $table, string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $suffix = 1;
        while (DB::table($table)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$suffix;
        }

        return $slug;
    }

    /**
     * @param  list<int>  $tags
     * @param  list<int>  $authors
     * @param  array{0: string, 1: string}  $exchange
     */
    private function publish(int $index, string $title, int $category, array $tags, array $authors, array $exchange): void
    {
        $published = now()->subHours(24 * $index + 5);
        $writer = $index % count($authors);
        $post = DB::table('posts')->insertGetId([
            ...StoryCopy::fields($index, '“'.$title.'”'),
            'title' => $title, 'slug' => $this->availableSlug('posts', $title),
            'user_id' => $authors[$writer], 'category_id' => $category,
            'feature_image' => "https://picsum.photos/seed/novablog-portfolio-{$index}/1400/900",
            'status' => 'published', 'published_at' => $published,
            'created_at' => $published, 'updated_at' => $published,
            'views_count' => 120 + ($index * 137) % 2700,
        ]);

        DB::table('post_tag')->insert(array_map(fn (int $tag): array => ['post_id' => $post, 'tag_id' => $tag], $tags));

        for ($offset = 1; $offset <= 1 + $index % (count($authors) - 1); $offset++) {
            DB::table('likes')->insert(['post_id' => $post, 'user_id' => $authors[($writer + $offset) % count($authors)]]);
        }

        $parent = null;
        foreach ($exchange as $position => $content) {
            $time = $published->copy()->addHours($position + 1);
            $parent = DB::table('comments')->insertGetId([
                'post_id' => $post, 'parent_id' => $parent, 'content' => $content,
                'user_id' => $position === 0 ? $authors[($writer + 1) % count($authors)] : $authors[$writer],
                'created_at' => $time, 'updated_at' => $time,
            ]);
        }
    }
}
