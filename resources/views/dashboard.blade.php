<x-app-layout>
<x-slot:title>Writing desk</x-slot:title>
<div class="flex flex-wrap gap-3 justify-between items-center"><h1 class="heading">Writing desk</h1><a href="/posts/create" class="btn">New article</a></div>
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 panel my-8">@foreach($metrics as $label=>$number)<div><div class="muted">{{$label}}</div><strong class="heading break-all">{{$number}}</strong></div>@endforeach</div>
@forelse($posts as $post)
<div class="flex flex-wrap items-center gap-4 border-b py-4"><div class="w-full sm:w-auto sm:flex-1 min-w-0"><span class="kicker">{{$post->status}}</span><a class="block font-serif text-xl break-words" href="{{route('story',$post->slug)}}">{{$post->title}}</a></div>
<a href="{{route('posts.edit',$post)}}" class="chip" aria-label="Edit {{$post->title}}">Edit</a>
<form method="post" action="{{route('posts.destroy',$post)}}" onsubmit="return confirm('Delete this article and all comments?')">@csrf @method('delete')<button class="min-h-11" aria-label="Delete {{$post->title}}">Delete</button></form></div>
@empty<p>Start your first story.</p>@endforelse
<div class="mt-5">{{$posts->links()}}</div>
<h2 class="heading mt-12">Saved stories</h2><x-cards :posts="$saved"/>{{$saved->links()}}
</x-app-layout>
