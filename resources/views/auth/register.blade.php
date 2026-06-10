<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- 名前 -->
        <div class="tw-mt-4">
            <x-input-label for="last_name" :value="__('Last Name')" />
            <x-text-input id="last_name" class="tw-block tw-mt-1 tw-w-full" type="text" name="last_name" :value="old('last_name')" required autofocus autocomplete="family-name" />
            <x-input-error :messages="$errors->get('name')" class="tw-mt-2" />
        </div>
        <div class="tw-mt-4">
            <x-input-label for="first_name" :value="__('First Name')" />
            <x-text-input id="first_name" class="tw-block tw-mt-1 tw-w-full" type="text" name="first_name" :value="old('first_name')" required autofocus autocomplete="given-name" />
            <x-input-error :messages="$errors->get('name')" class="tw-mt-2" />
        </div>

        <div class="tw-mt-4">
            <x-input-label for="last_name_kana" :value="__('Last Name Kana')" />
            <x-text-input id="last_name_kana" class="tw-block tw-mt-1 tw-w-full" type="text" name="last_name_kana" :value="old('last_name_kana')" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="tw-mt-2" />
        </div>
        <div class="tw-mt-4">
            <x-input-label for="first_name_kana" :value="__('First Name Kana')" />
            <x-text-input id="first_name_kana" class="tw-block tw-mt-1 tw-w-full" type="text" name="first_name_kana" :value="old('first_name_kana')" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="tw-mt-2" />
        </div>

        <!-- メールアドレス -->
        <div class="tw-mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="tw-block tw-mt-1 tw-w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="tw-mt-2" />
        </div>

        <!-- 入社日 -->
        <div class="tw-mt-4">
            <x-input-label for="joining_date" :value="__('Joining Date')" />
            <x-text-input id="joining_date" class="tw-block tw-mt-1 tw-w-full" type="date" name="joining_date" :value="old('joining_date')" required />
            <x-input-error :messages="$errors->get('date')" class="tw-mt-2" />
        </div>

        <!-- ユーザータイプ -->
        <div class="tw-mt-4">
            <x-input-label for="user_type" :value="__('User Type')" />
            <input id="user_type_admin" class="tw-mt-1" type="radio" name="user_type" value="0" required />
            <label for="user_type_admin">管理者</label>
            <input id="user_type_general" class="tw-mt-1" type="radio" name="user_type" value="1" required />
            <label for="user_type_general">一般ユーザー</label>
            <x-input-error :messages="$errors->get('date')" class="tw-mt-2" />
        </div>

        <!-- Password -->
        <div class="tw-mt-4">
            <x-input-label for="password" :value="__('Temporary Password')" />
            <x-text-input id="password" class="tw-block tw-mt-1 tw-w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="tw-mt-2" />
        </div>


        <div class="tw-flex tw-items-center tw-justify-end mt-4">
            <a class="tw-underline tw-text-sm tw-text-gray-600 hover:tw-text-gray-900 tw-rounded-md focus:tw-outline-none focus:tw-ring-2 focus:tw-ring-offset-2 focus:tw-ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="tw-ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
