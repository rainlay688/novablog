<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->unique();
            $t->string('avatar')->nullable();
            $t->text('bio')->nullable();
        });
        foreach (['categories', 'tags'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->string('name')->unique();
                $t->string('slug')->unique();
                if ($table === 'categories') {
                    $t->text('description')->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->index()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt');
            $t->longText('body');
            $t->string('feature_image')->nullable();
            $t->enum('status', ['draft', 'published'])->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->unsignedBigInteger('views_count')->default(0);
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->index()->constrained('comments')->nullOnDelete();
            $t->text('content');
            $t->timestamps();
        });
        foreach (['likes', 'bookmarks', 'post_tag'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $other = $name === 'post_tag' ? 'tag_id' : 'user_id';
                $t->foreignId('post_id')->constrained()->cascadeOnDelete();
                $t->foreignId($other)->index()->constrained()->cascadeOnDelete();
                $t->primary(['post_id', $other]);
            });
        }
    }

    public function down(): void
    {
        foreach (['post_tag', 'bookmarks', 'likes', 'comments', 'posts', 'tags', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['username']);
            $t->dropColumn(['username', 'avatar', 'bio']);
        });
    }
};
