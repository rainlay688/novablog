<x-app-layout>
    <x-slot:title>{{ $post->exists ? 'Edit article' : 'New article' }}</x-slot:title>
    <form class="max-w-3xl mx-auto space-y-5" x-data="{ preview:false, title:'', body:'' }"
          enctype="multipart/form-data" method="post"
          action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}">
        @csrf
        @if ($post->exists)
            @method('put')
        @endif

        <div class="flex flex-wrap gap-2 items-center justify-between">
            <h1 class="heading">{{ $post->exists ? 'Edit article' : 'New article' }}</h1>
            <button type="button" class="chip" @click="preview=!preview" x-text="preview?'Edit':'Preview'">Preview</button>
        </div>
        <section x-cloak x-show="preview">
            <h2 x-text="title" class="heading my-6"></h2>
            <p class="font-serif whitespace-pre-wrap text-xl leading-relaxed" x-text="body"></p>
        </section>
        <div x-show="!preview" class="space-y-5">
            <div>
                <x-input-label for="title" value="Title" />
                <x-text-input class="text-xl" name="title" x-init="title=$el.value" x-on:input="title=$el.value"
                              required maxlength="180" :value="old('title', $post->title)" />
            </div>
            <div>
                <x-input-label for="excerpt" value="Excerpt" />
                <x-text-input as="textarea" name="excerpt" maxlength="500" required>{{ old('excerpt', $post->excerpt) }}</x-text-input>
            </div>
            <div>
                <x-input-label for="body" value="Story" />
                <x-text-input as="textarea" name="body" class="font-serif text-lg" x-init="body=$el.value"
                              x-on:input="body=$el.value" maxlength="100000" rows="12" required>{{ old('body', $post->body) }}</x-text-input>
            </div>
            <div>
                <x-input-label for="category_id" value="Category" />
                <x-text-input as="select" name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-text-input>
            </div>
            <fieldset>
                <legend class="field-label">Tags</legend>
                @foreach ($tags as $tag)
                    <label class="inline-flex items-center min-h-11 gap-2 mr-4 cursor-pointer">
                        <input name="tags[]" type="checkbox" value="{{ $tag->id }}"
                               @checked(in_array($tag->id, (array) old('tags', $post->tags->modelKeys())))>
                        {{ $tag->name }}
                    </label>
                @endforeach
                <x-input-error :messages="$errors->get('tags')" />
            </fieldset>
            <div>
                <x-input-label for="feature_image" value="Cover · JPEG, PNG or WebP, up to 2 MB" />
                <x-text-input type="file" name="feature_image" accept="image/png,image/jpeg,image/webp" />
            </div>
            @foreach (['meta_title' => 'SEO title', 'meta_description' => 'SEO description'] as $key => $label)
                <div>
                    <x-input-label :for="$key" :value="$label" />
                    <x-text-input :name="$key" :value="old($key, $post->$key)" />
                </div>
            @endforeach
            <div class="flex flex-wrap gap-3">
                <button name="status" value="draft" class="chip" @if($post->isPublic()) onclick="return confirm('Move this published article back to drafts?')" @endif>Save as draft</button>
                <button name="status" value="published" class="btn">Publish ↗</button>
            </div>
        </div>
    </form>
</x-app-layout>
