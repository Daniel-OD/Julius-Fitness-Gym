<div>
    <label class="flex items-start gap-3 text-left text-sm text-zinc-700 dark:text-zinc-300">
        <input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))
            class="mt-0.5 h-5 w-5 shrink-0 rounded border-zinc-300 text-brand-500 focus:ring-2 focus:ring-brand-400 dark:border-white/20 dark:bg-zinc-900" />
        <span>
            {{ __('app.member_data.consent_label') }}
            <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-medium underline">{{ __('app.member_data.privacy_link') }}</a>
        </span>
    </label>
    @error('privacy')
        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
