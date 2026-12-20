<a class="flex min-w-0 items-center gap-2 text-sm font-semibold" href="{{ route('author',$user->username) }}">
@if($user->avatar)<img loading="lazy" class="shrink-0 rounded-full w-8 h-8 object-cover" src="{{route('avatar',[$user,'v'=>substr($user->avatar,8,10)])}}" alt="">
@else<span aria-hidden="true" class="shrink-0 rounded-full w-8 h-8 bg-[#e3e9dc] text-emerald-950 grid place-items-center">{{mb_substr($user->name,0,1)}}</span>@endif
<span class="break-words min-w-0">{{ $user->name }}</span></a>
