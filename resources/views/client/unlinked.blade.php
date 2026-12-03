<x-app-layout>
    <x-slot name="header">
        <h2 class="font-[Archivo] text-xl font-extrabold leading-tight text-zinc-950">
            {{ __('app.client_portal.title') }}
        </h2>
    </x-slot>

    <div class="jf-safe-x mx-auto max-w-xl px-4 py-8">
        <x-member.empty-state :title="__('app.client_portal.no_member_linked')" icon="user" class="bg-white" />
    </div>
</x-app-layout>
