<div class="cards">
@forelse($posts as $item)
<article>
<a class="block group" href="{{route('story',$item->slug)}}">
<div class="rounded-xl overflow-hidden mb-5 bg-stone-200 bg-cover"><img loading="lazy" decoding="async" width="640" height="400" alt="" src="{{$item->thumbnail()}}" class="w-full aspect-[16/10] object-cover motion-safe:transition-transform duration-500 group-hover:scale-105"></div>
<span class="kicker">{{$item->category->name}}</span> <span class="muted"> · {{$item->minutes()}} min read</span>
<h3 class="font-serif text-2xl mt-2 leading-tight">{{$item->title}}</h3></a>
<p class="muted my-3 line-clamp-2">{{$item->excerpt}}</p>
<div class="flex items-center justify-between gap-2 flex-wrap"><x-byline :user="$item->user"/><span class="muted">{{$item->published_at->format('M j')}} · <span aria-hidden="true">♡</span><span class="sr-only">Likes</span> {{$item->likes_count}}</span></div>
</article>
@empty<p class="muted">No stories here yet.</p>@endforelse
</div>
