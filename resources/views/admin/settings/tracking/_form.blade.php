@php
    use App\Models\TrackingIntegration;

    $platform = old('platform', $integration?->platform ?? TrackingIntegration::PLATFORM_FACEBOOK);
    $serverSide = in_array($platform, TrackingIntegration::serverSidePlatforms(), true);

    // A checkbox sends nothing when it is clear, so the stored flag is the default only on
    // a first render; after a refusal the payload is the truth.
    $reposted = $errors->any();
    $active = $reposted ? old('active') !== null : ($integration?->active ?? true);
    $serverSideOn = $reposted ? old('server_side') !== null : ($integration?->server_side ?? false);

    // The shape of each platform's own identity, so the field says what it expects.
    $placeholders = [
        TrackingIntegration::PLATFORM_FACEBOOK => '123456789012345',
        TrackingIntegration::PLATFORM_TIKTOK => 'C4A1B2C3D4E5F6G7',
        TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS => 'G-XXXXXXXXXX',
        TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER => 'GTM-XXXXXXX',
    ];
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="mx-auto max-w-[46rem] space-y-6"
    data-tracking-form
    data-identifier-labels="{{ json_encode(TrackingIntegration::identifierLabels()) }}"
    data-token-labels="{{ json_encode(TrackingIntegration::tokenLabels()) }}"
    data-identifier-placeholders="{{ json_encode($placeholders) }}"
    data-server-side-platforms="{{ json_encode(TrackingIntegration::serverSidePlatforms()) }}"
>
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Integration')">
        <div class="space-y-5">
            <x-admin.field :label="__('Platform')" name="platform">
                <x-admin.select
                    id="platform"
                    name="platform"
                    data-platform-select
                    :invalid="$errors->has('platform')"
                    aria-describedby="platform-error"
                >
                    @foreach (TrackingIntegration::platformLabels() as $value => $label)
                        <option value="{{ $value }}" @selected($platform === $value)>{{ $label }}</option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>

            <x-admin.field :label="__('Display name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    placeholder="{{ __('Main Facebook pixel') }}"
                    :value="old('name', $integration?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            {{-- One column, three names: the identity is the pixel, the measurement or the
                 container, and the label and the shape of the field follow the platform. --}}
            <x-admin.field :label="TrackingIntegration::identifierLabels()[$platform] ?? __('ID')" name="identifier">
                <x-admin.input
                    id="identifier"
                    name="identifier"
                    class="font-mono"
                    data-identifier-input
                    placeholder="{{ $placeholders[$platform] ?? '' }}"
                    :value="old('identifier', $integration?->identifier)"
                    :invalid="$errors->has('identifier')"
                    aria-describedby="identifier-error"
                />
            </x-admin.field>

            {{--
             | The credential and the test event code belong to the platforms that report
             | from the server. The two Google ones report from the browser, so the block is
             | not theirs, and the server clears those fields whatever the form sends.
            --}}
            <div data-server-side-only @unless ($serverSide) hidden @endunless class="space-y-5">
                <x-admin.field :label="TrackingIntegration::tokenLabels()[$platform] ?? __('Access Token')" name="access_token" :hint="__('Optional')">
                    <x-admin.input
                        id="access_token"
                        name="access_token"
                        type="password"
                        autocomplete="off"
                        :invalid="$errors->has('access_token')"
                        aria-describedby="access_token-error"
                    />
                </x-admin.field>

                {{-- The stored token is never sent to the browser, so this says that one
                     exists rather than showing it. --}}
                @if ($integration?->hasToken())
                    <p class="text-[13px] leading-relaxed text-ink-muted">
                        {{ __('A token is stored. Leave the field blank to keep it, or remove it here.') }}
                    </p>

                    <x-admin.checkbox
                        :label="__('Remove the stored token')"
                        name="remove_token"
                        id="remove_token"
                        :checked="$reposted && old('remove_token') !== null"
                    />
                @endif

                <x-admin.field :label="__('Test event code')" name="test_event_code" :hint="__('Optional')">
                    <x-admin.input
                        id="test_event_code"
                        name="test_event_code"
                        class="font-mono"
                        :value="old('test_event_code', $integration?->test_event_code)"
                        :invalid="$errors->has('test_event_code')"
                        aria-describedby="test_event_code-error"
                    />
                </x-admin.field>
            </div>

            {{-- The switches, as one ruled block: a set of flags reads as a control group
                 rather than a scatter of boxes, and each line is a large target. --}}
            <div class="divide-y divide-line">
                <div data-server-side-only @unless ($serverSide) hidden @endunless>
                    <x-admin.checkbox
                        :label="__('Server-side tracking')"
                        name="server_side"
                        id="server_side"
                        :checked="$serverSideOn"
                        layout="row"
                    />
                </div>

                <x-admin.checkbox
                    :label="__('Active')"
                    name="active"
                    id="active"
                    :checked="$active"
                    layout="row"
                />
            </div>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.settings.tracking.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
