<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Demo data is local only.');
        }
        DB::transaction(function () {
            $writers = [];
            foreach (['Maya Chen', 'Elias Brooks', 'Nora Silva', 'Idris Khan', 'June Park'] as $name) {
                $handle = Str::before(strtolower($name), ' ');
                $writers[] = User::factory()->create(['name' => $name, 'username' => $handle, 'email' => $handle.'@example.com', 'bio' => 'Independent writer based in '.fake()->city().'. Collecting stories about how we live, travel and work.']);
            }
            $subjects = [
                'Travel' => 'the last train north|a winter ferry|the hidden courtyards of Lisbon|a slow walk through Kyoto|the midnight bus|an empty seaside hotel|the long road to Skye',
                'Design' => 'a chair built to last|the geometry of signs|a single typeface|an accessible front door|a library without walls|the shape of a map|the life of a logo',
                'Culture' => 'a neighborhood cinema|a disappearing dialect|the revival of vinyl|a midnight bookshop|street musicians|a community darkroom',
                'Nature' => 'urban foxes|a recovering forest|the edge of a glacier|the first spring rain|an overlooked wetland|the sound of ice',
                'Food' => 'a borrowed recipe|the perfect sourdough crust|a market at dawn|a family olive grove|the quiet art of pickling|a shared kitchen',
                'Technology' => 'a smaller internet|the open source commons|repairable devices|offline tools|digital archives|the home server',
                'Photography' => 'the blue hour|a roll of expired film|winter light|the portrait studio|a city in monochrome|the ordinary landscape',
                'Life' => 'a shorter workweek|learning to rest|a handwritten letter|a morning without screens|a room of my own|the neighborhood garden'];
            $tags = collect(explode(' ', 'Cities Craft People Outdoors Essays Film Books Community Sustainability Architecture Tools History Art Ideas Fieldwork'))->map(fn ($name) => Tag::factory()->create(['name' => $name, 'slug' => Str::slug($name)]));
            $i = 0;
            foreach ($subjects as $section => $list) {
                $category = Category::factory()->create(['name' => $section, 'slug' => Str::slug($section), 'description' => 'Dispatches and essays on '.strtolower($section)]);
                foreach (explode('|', $list) as $j => $topic) {
                    $title = ['Notes from', 'The story behind', 'A closer look at', 'What we miss about', 'In search of', 'Rediscovering', 'Lessons from'][$j].' '.$topic;
                    $draft = $i % 11 === 10;
                    $copy = StoryCopy::fields($i, $topic);
                    $post = Post::factory()->create(['title' => $title, 'slug' => Str::slug($title), 'user_id' => $writers[$i % 5]->id, 'category_id' => $category->id, 'excerpt' => $copy['excerpt'],
                        'body' => $copy['body'],
                        'status' => $draft ? 'draft' : 'published', 'published_at' => $draft ? null : now()->subHours(13 * $i + 1), 'views_count' => $draft ? 0 : ($i === 0 ? 4200 : rand(40, 3100)), 'feature_image' => 'https://picsum.photos/seed/'.($i === 0 ? 'mountains' : 'nova'.$i).'/1400/900']);
                    $post->tags()->attach($tags->random(3)->pluck('id'));
                    if (! $draft) {
                        $public[] = $post;
                        $post->likes()->attach(collect($writers)->random(rand(1, 5))->pluck('id'));
                        $post->bookmarks()->attach(collect($writers)->random(2)->pluck('id'));
                    }
                    $i++;
                }
            }
            for ($i = 0; $i < 100; $i++) {
                $post = $public[$i % count($public)];
                $roots[$post->id] ??= null;
                $c = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $writers[$i % 5]->id, 'parent_id' => $roots[$post->id], 'content' => fake()->randomElement(['I would love to see the original notes.', 'This brings back memories of my first visit.', 'The closing paragraph really stayed with me.', 'Have you been back since March?', 'I shared this with my writing group.', 'That opening question is worth asking more often.'])]);
                $roots[$post->id] ??= $c->id;
            }
        });
    }
}
