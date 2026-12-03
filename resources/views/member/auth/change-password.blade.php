@extends('member.layouts.app')

@section('title', __('app.member_portal.change_password_link'))
@section('inline_errors', '1')

@section('content')
    <div class="mx-auto max-w-md">
        <x-member.page-header :title="__('app.member_portal.change_password_link')" :subtitle="__('app.member_portal.change_password_intro')" />

        <x-member.card>
            <form method="POST" action="{{ route('member.password.update') }}" class="space-y-5" data-jf-form>
                @csrf
                @method('PUT')
                <x-member.field name="current_password" type="password" :label="__('app.member_portal.current_password')" required
                    autocomplete="current-password" />
                <x-member.field name="password" type="password" :label="__('app.fields.new_password')"
                    :hint="__('app.member_ui.auth.password_rules')" required autocomplete="new-password" />
                <x-member.field name="password_confirmation" type="password" :label="__('app.member_portal.password_confirmation')"
                    required autocomplete="new-password" />
                <x-member.button size="lg" class="w-full">{{ __('app.member_portal.change_password_button') }}</x-member.button>
            </form>
        </x-member.card>
    </div>
@endsection
