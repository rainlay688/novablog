<x-app-layout :canonical="$canonical">
<x-slot:title>{{$post->meta_title?:$post->title}}</x-slot:title>
<x-slot:description>{{$post->meta_description?:$post->excerpt}}</x-slot:description>
<article class="max-w-4xl mx-auto">
<div class="flex items-center gap-3"><a href="/?category={{$post->category->slug}}" class="kicker">{{$post->category->name}}</a>
@can('update',$post)<a class="chip" href="{{route('posts.edit',$post)}}">Edit article</a>@endcan</div>
<h1 class="heading md:text-6xl my-5">{{$post->title}}</h1>
<p class="text-xl mb-6">{{$post->excerpt}}</p>
<div class="flex flex-wrap items-center gap-3 muted"><x-byline :user="$post->user"/> {{$post->published_at?->format('M j, Y')??'Private draft preview'}} · {{$post->minutes()}} min read · {{$post->views_count}} views</div>
<img fetchpriority="high" class="w-full aspect-[14/9] my-8 rounded-xl max-h-[32rem] object-cover" src="{{$post->cover()}}" alt="">
<div class="max-w-2xl mx-auto">
<p class="font-serif whitespace-pre-wrap text-xl leading-9">{{$post->body}}</p>
<div class="my-7 flex flex-wrap gap-3">@foreach($post->tags as $tag)<a href="/?tag={{$tag->slug}}" class="chip">#{{$tag->name}}</a>@endforeach</div>
@if($post->isPublic())
<div id="reactions" class="flex flex-wrap items-center gap-4 border-y py-5">
@auth
@foreach(['likes'=>'Like','bookmarks'=>'Bookmark'] as $kind=>$label)
@php($active=$post->$kind()->whereKey(auth()->id())->exists())
<form method="post" action="{{route('react',[$post,$kind])}}">@csrf<input type="hidden" name="page" value="{{$comments->currentPage()}}">
@if($active) @method('delete') @endif
<button class="chip" aria-pressed="{{$active?'true':'false'}}">{{$active?($kind==='likes'?'Unlike':'Remove bookmark'):$label}} {{$kind==='likes'?$post->likes_count:''}}</button></form>
@endforeach
@else<a href="/login" class="btn">Sign in to join the discussion</a>@endauth
<a href="https://www.linkedin.com/sharing/share-offsite/?url={{urlencode(url()->current())}}">LinkedIn ↗</a>
<a href="https://twitter.com/intent/tweet?url={{urlencode(url()->current())}}">Share on X ↗</a></div>
<h2 id="discussion" class="heading my-6">Discussion</h2>
@auth
<form action="{{route('comment',$post)}}" method="post">@csrf<input type="hidden" name="page" value="{{$comments->currentPage()}}"><x-text-input as="textarea" class="mb-3" name="content" :show-errors="!old('parent_id')" required maxlength="2500" aria-label="Comment">{{ old('parent_id') ? '' : old('content') }}</x-text-input><button class="btn">Comment</button></form>
@endauth
@forelse($comments as $root)
@foreach(collect([$root])->concat($root->replies) as $comment)
<div class="border-t mt-5 pt-4 {{$comment->parent_id?'ml-9':''}}">
<x-byline :user="$comment->user"/><p class="whitespace-pre-wrap my-3">{{$comment->content}}</p>
@can('delete',$comment)<form method="post" action="{{route('remove',$comment)}}">@csrf<input type="hidden" name="page" value="{{$comments->currentPage()}}"> @method('delete')<button class="muted">Delete comment</button></form>@endcan
</div>
@endforeach
@auth
<details class="mt-3" @if(old('parent_id')==$root->id) open @endif><summary class="cursor-pointer py-2">Reply</summary><form action="{{route('comment',$post)}}" method="post">@csrf<input type="hidden" name="page" value="{{$comments->currentPage()}}"><input type="hidden" name="parent_id" value="{{$root->id}}"><x-text-input as="textarea" id="reply-{{ $root->id }}" class="mb-3" name="content" :show-errors="old('parent_id') == $root->id" required maxlength="2500" aria-label="Reply to {{ $root->user->name }}">{{ old('parent_id') == $root->id ? old('content') : '' }}</x-text-input><button class="btn">Send reply</button></form></details>
@endauth
@empty<p class="muted my-6">No comments yet.</p>@endforelse
{{$comments->links()}}
@endif
</div></article>
@if($related->isNotEmpty())<h2 class="heading mt-14">More in {{$post->category->name}}</h2><x-cards :posts="$related"/>@endif
</x-app-layout>
