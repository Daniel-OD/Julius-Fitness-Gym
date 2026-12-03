<ul class="grid grid-cols-2 gap-3">
    @foreach ($shortcuts as $shortcut)
        <li>
            <a href="{{ $shortcut['href'] }}"
                class="flex h-full min-h-20 flex-col justify-between gap-2 rounded-2xl border border-zinc-200 bg-white p-3.5 text-sm font-semibold hover:border-zinc-400 focus-visible:outline-2 focus-visible:outline-brand-600 dark:border-white/10 dark:bg-zinc-900 dark:hover:border-white/30">
                <x-member.icon :name="$shortcut['icon']" class="h-6 w-6 text-brand-700 dark:text-brand-400" />
                {{ $shortcut['label'] }}
            </a>
        </li>
    @endforeach
</ul>
