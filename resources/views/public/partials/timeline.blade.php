<ol class="relative ml-4 border-l-4 border-gold-400 pl-6">
    @forelse($schedule as $e)
        <li class="reveal relative mb-8 last:mb-0">
            <span class="absolute -left-[41px] top-1 flex h-8 w-8 items-center justify-center rounded-full border-4 border-gold-400 bg-saffron-600 text-sm font-bold text-white">{{ $loop->iteration }}</span>
            <div class="card p-4">
                <h3 class="text-lg font-bold text-maroon-800">{{ $e->title }}</h3>
                <p class="mt-1 flex flex-wrap gap-x-5 text-stone-700">
                    <span>📅 {{ hdate($e->event_date) }}</span><span>🕐 {{ htime($e->event_time) }}</span>
                </p>
                @if($e->description)<p class="mt-1 text-sm text-stone-600">{{ $e->description }}</p>@endif
            </div>
        </li>
    @empty
        <li>यात्रा कार्यक्रम शीघ्र जारी किया जाएगा।</li>
    @endforelse
</ol>
