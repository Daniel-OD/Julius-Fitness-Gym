@props([
    'id',
    'confirmLabel',
])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl border border-zinc-200 bg-white p-6 text-center text-zinc-900 shadow-xl backdrop:bg-black/70 dark:border-white/10 dark:bg-zinc-950 dark:text-white">
    <h2 id="{{ $id }}-title" class="text-lg font-bold tracking-tight">
        {{ __('app.member_portal.confirm_email_title') }}
    </h2>
    <p data-confirm-email-address class="mt-3 break-all rounded-2xl bg-zinc-100 px-4 py-3 text-base font-semibold dark:bg-white/5"></p>
    <div class="mt-5 flex flex-col gap-3">
        <x-ui.button variant="primary" size="md" class="w-full" data-confirm-email-send>
            {{ $confirmLabel }}
        </x-ui.button>
        <x-ui.button variant="secondary" size="md" class="w-full" data-confirm-email-edit>
            {{ __('app.member_portal.confirm_email_edit') }}
        </x-ui.button>
    </div>
</dialog>
