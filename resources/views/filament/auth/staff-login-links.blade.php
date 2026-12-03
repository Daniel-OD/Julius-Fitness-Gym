<nav class="flex flex-col items-center gap-1 text-center text-sm">
    <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-600 underline underline-offset-4 dark:text-primary-400">
        {{ __('app.auth_pages.forgot_link') }}
    </a>

    <p class="text-gray-600 dark:text-gray-400">
        {{ __('app.auth_pages.member_prompt') }}
        <a href="{{ route('member.login') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-600 underline underline-offset-4 dark:text-primary-400">
            {{ __('app.auth_pages.member_link') }}
        </a>
    </p>

    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center text-gray-600 underline underline-offset-4 dark:text-gray-400">
        {{ __('app.auth_pages.back_to_site') }}
    </a>
</nav>
