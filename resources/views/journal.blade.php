<x-app-layout :canonical="$canonical">
<x-slot:title>{{ $writer?->name ?? ($featured ? 'Independent stories' : 'Explore stories') }}</x-slot:title>
@if($writer)
<div class="panel mb-8"><x-byline :user="$writer"/><h1 class="heading my-3">{{ '@'.$writer->username }}</h1><p>{{$writer->bio}}</p></div>
@endif
@if($featured)
<div class="grid lg:grid-cols-[2.2fr_1fr] gap-9">
<a href="{{route('story',$featured->slug)}}" class="relative flex items-end overflow-hidden rounded-2xl min-h-[22rem] sm:min-h-[27rem] bg-emerald-900 bg-cover text-white hover:text-white dark:hover:text-white">
<img fetchpriority="high" class="absolute inset-0 w-full h-full object-cover" src="{{$featured->cover()}}" alt="">
<div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/55 to-black/10"></div>
<div class="relative p-6 md:p-10"><span class="kicker !text-orange-200">Featured · {{$featured->category->name}}</span>
<h1 class="font-serif text-4xl md:text-5xl leading-tight tracking-tight my-4">{{$featured->title}}</h1>
<p class="max-w-xl text-stone-200 line-clamp-2">{{$featured->excerpt}}</p><p class="mt-6 text-sm">{{$featured->user->name}} · {{$featured->minutes()}} min read ↗</p></div></a>
<section><h2 class="heading pb-4 border-b">Trending now <span class="text-orange-600">↗</span></h2>
@foreach($trending as $item)
<a class="flex gap-5 py-5 border-b" href="{{route('story',$item->slug)}}"><span class="font-serif italic text-3xl text-orange-600">0{{$loop->iteration}}</span>
<div class="min-w-0"><span class="kicker">{{$item->category->name}}</span><h3 class="font-serif text-xl leading-tight my-1">{{$item->title}}</h3><span class="muted">♡ {{$item->likes_count}} · {{$item->comments_count}} comments</span></div></a>
@endforeach</section></div>
<div class="my-8 flex gap-2 items-center flex-wrap"><span class="kicker mr-3">Popular topics</span>
@foreach($categories as $category)<a class="chip" href="/?category={{$category->slug}}">{{$category->name}} · {{$category->posts_count}}</a>@endforeach</div>
@endif
<section id="browse" class="border-t pt-6">
@if($featured || $writer)
<h2 class="heading">{{$featured?'Latest stories':'Published stories'}}</h2>
@else
<h1 class="heading">Explore stories</h1>
@endif
<form role="search" class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-[2fr_repeat(4,minmax(0,1fr))_auto_auto] gap-2 my-5 items-center">
<input type="search" maxlength="150" class="field col-span-2 xl:col-span-1" aria-label="Search stories" name="q" placeholder="Search stories…" value="{{request('q')}}">
@foreach(['category'=>$categories,'tag'=>$tags,'author'=>$authors] as $key=>$items)
@if(!$writer || $key!=='author')
<select class="field" aria-label="{{ucfirst($key)}}" name="{{$key}}"><option value="">{{ucfirst($key)}}</option>
@foreach($items as $option)<option value="{{$option->slug??$option->username}}" @selected(request($key)===($option->slug??$option->username))>{{$option->name}}</option>@endforeach</select>
@endif
@endforeach
<select class="field" name="sort" aria-label="Sort">@foreach(['latest'=>'Latest','oldest'=>'Oldest','views'=>'Most viewed','likes'=>'Most liked'] as $key=>$label)<option value="{{$key}}" @selected(request('sort')===$key)>{{$label}}</option>@endforeach</select>
<button class="btn">Search</button><a class="text-sm text-center underline p-3" href="{{url()->current()}}">Clear</a>
</form>
<x-cards :posts="$posts"/>{{$posts->links()}}</section>
</x-app-layout>
