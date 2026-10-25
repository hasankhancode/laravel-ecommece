@php
    $reposted = $errors->any();
    $active = $reposted ? old('active') !== null : $courier->active;
    $steadfast = $courier->isSteadfast();
    $secretStored = filled($courier->client_secret);
    $passwordStored = filled($courier->password);
@endphp

<x-layouts.admin :title="$courier->name">
    <div class="space-y-6">
        <x-admin.page-header :title="$courier->name">
            <x-slot:actions>
                <x-admin.button :href="route('admin.settings.couriers.index')" variant="quiet" size="sm">
                    {{ __('Back to couriers') }}
                </x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        <form method="POST" action="{{ $action }}" class="mx-auto max-w-[46rem] space-y-6">
            @csrf

            @if ($method !== 'POST')
                @method($method)
            @endif

            <x-admin.card :title="__('API')">
                <div class="space-y-5">
                    <x-admin.field :label="__('API base URL')" name="api_base_url">
                        <x-admin.input
                            id="api_base_url"
                            name="api_base_url"
                            type="url"
                            inputmode="url"
                            class="font-mono"
                            placeholder="{{ $steadfast ? 'https://portal.packzy.com/api/v1' : 'https://api-hermes.pathao.com' }}"
                            :value="old('api_base_url', $courier->api_base_url)"
                            :invalid="$errors->has('api_base_url')"
                            aria-describedby="api_base_url-error"
                            autofocus
                        />
                    </x-admin.field>

                    <x-admin.field :label="$steadfast ? __('API key') : __('Client ID')" name="client_id">
                        <x-admin.input
                            id="client_id"
                            name="client_id"
                            class="font-mono"
                            :value="old('client_id', $courier->client_id)"
                            :invalid="$errors->has('client_id')"
                            aria-describedby="client_id-error"
                        />
                    </x-admin.field>

                    <x-admin.field :label="$steadfast ? __('Secret key') : __('Client secret')" name="client_secret">
                        <x-admin.input
                            id="client_secret"
                            name="client_secret"
                            type="password"
                            autocomplete="off"
                            :invalid="$errors->has('client_secret')"
                            aria-describedby="client_secret-error"
                        />
                    </x-admin.field>

                    {{-- The stored secret is never sent to the browser, so this says that one
                         exists rather than showing it. --}}
                    @if ($secretStored)
                        <p class="text-[13px] leading-relaxed text-ink-muted">
                            {{ $steadfast ? __('A secret key is stored. Leave the field blank to keep it, or remove it here.') : __('A client secret is stored. Leave the field blank to keep it, or remove it here.') }}
                        </p>

                        <x-admin.checkbox
                            :label="$steadfast ? __('Remove the stored secret key') : __('Remove the stored client secret')"
                            name="remove_client_secret"
                            id="remove_client_secret"
                            :checked="$reposted && old('remove_client_secret') !== null"
                        />
                    @endif

                    @unless ($steadfast)

                    <x-admin.field :label="__('Username or email')" name="username">
                        <x-admin.input
                            id="username"
                            name="username"
                            autocomplete="off"
                            :value="old('username', $courier->username)"
                            :invalid="$errors->has('username')"
                            aria-describedby="username-error"
                        />
                    </x-admin.field>

                    <x-admin.field :label="__('Password')" name="password">
                        <x-admin.input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="off"
                            :invalid="$errors->has('password')"
                            aria-describedby="password-error"
                        />
                    </x-admin.field>

                    @if ($passwordStored)
                        <p class="text-[13px] leading-relaxed text-ink-muted">
                            {{ __('A password is stored. Leave the field blank to keep it, or remove it here.') }}
                        </p>

                        <x-admin.checkbox
                            :label="__('Remove the stored password')"
                            name="remove_password"
                            id="remove_password"
                            :checked="$reposted && old('remove_password') !== null"
                        />
                    @endif

                    <x-admin.field :label="__('Store ID')" name="store_id">
                        <x-admin.input
                            id="store_id"
                            name="store_id"
                            inputmode="numeric"
                            class="font-mono"
                            :value="old('store_id', $courier->store_id)"
                            :invalid="$errors->has('store_id')"
                            aria-describedby="store_id-error"
                        />
                    </x-admin.field>

                    <x-admin.field
                        :label="__('Default parcel weight')"
                        name="default_weight"
                        :hint="__('Kilograms')"
                    >
                        <x-admin.input
                            id="default_weight"
                            name="default_weight"
                            inputmode="decimal"
                            class="font-mono"
                            :value="old('default_weight', $courier->default_weight)"
                            :invalid="$errors->has('default_weight')"
                            aria-describedby="default_weight-error"
                        />
                    </x-admin.field>
                    @endunless
                </div>
            </x-admin.card>

            <x-admin.card :title="__('Status')">
                <div class="space-y-4">
                    <x-admin.checkbox
                        :label="__('Active')"
                        name="active"
                        id="active"
                        :checked="$active"
                        layout="row"
                    />

                    <p class="text-[13px] leading-relaxed text-ink-muted">
                        {{ __('A courier cannot be picked on an order while it is off, and it cannot be switched on until every credential above is filled.') }}
                    </p>
                </div>
            </x-admin.card>

            <div class="flex items-center gap-2">
                <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
                <x-admin.button :href="route('admin.settings.couriers.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
