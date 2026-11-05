@php
    $labels = [
        'website' => __('Website Info'),
        'contact' => __('Contact Info'),
        'theme' => __('Theme'),
        'seo' => __('SEO'),
        'security' => __('Security'),
    ];

    $tabs = array_intersect_key($labels, array_flip(\App\Models\Setting::TABS));

    $activeTab = array_key_exists((string) request('tab'), $tabs) ? (string) request('tab') : 'website';

    $primary = old('primary_color', $setting->primary_color ?? '#0e6b63');
    $secondary = old('secondary_color', $setting->secondary_color ?? '#3d4644');
@endphp

<x-layouts.admin :title="__('General Settings')">
    <div class="mx-auto max-w-[52rem] space-y-6">
        <x-admin.page-header :title="__('General Settings')" />

        <form
            method="POST"
            action="{{ route('admin.settings.general.update') }}"
            enctype="multipart/form-data"
            class="space-y-6"
            data-settings-form
        >
            @csrf
            @method('PUT')

            {{-- Which panel is open, so a save returns to the tab it was made from. --}}
            <input type="hidden" name="tab" value="{{ $activeTab }}" data-tab-field />

            {{--
             | Four panels of one form. Every field submits whichever panel is on screen,
             | which is why nothing here is required: a required field in a hidden panel
             | would block the save with an error the user cannot see.
            --}}
            <div>
                <div role="tablist" aria-label="{{ __('Settings sections') }}" class="flex flex-wrap gap-1 border-b border-line">
                    @foreach ($tabs as $key => $label)
                        <button
                            type="button"
                            role="tab"
                            id="tab-{{ $key }}"
                            aria-controls="panel-{{ $key }}"
                            aria-selected="{{ $key === $activeTab ? 'true' : 'false' }}"
                            tabindex="{{ $key === $activeTab ? '0' : '-1' }}"
                            data-tab="{{ $key }}"
                            class="relative -mb-px rounded-t-admin px-4 py-2.5 text-[13px] font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none {{ $key === $activeTab ? 'text-ink' : 'text-ink-muted hover:text-ink' }}"
                        >
                            {{ $label }}

                            {{-- The open tab is marked by a rule under it, over the list's own line,
                                 rather than a heavy border on a rounded control. --}}
                            <span data-tab-underline @if ($key !== $activeTab) hidden @endif class="absolute inset-x-0 -bottom-px h-0.5 bg-accent"></span>
                        </button>
                    @endforeach
                </div>

                {{-- Website Info --}}
                <div id="panel-website" role="tabpanel" aria-labelledby="tab-website" @if ($activeTab !== 'website') hidden @endif class="pt-6">
                    <x-admin.card :title="__('Website Info')">
                        <div class="space-y-5">
                            <x-admin.field :label="__('Website name')" name="site_name">
                                <x-admin.input id="site_name" name="site_name" :value="old('site_name', $setting->site_name)" :invalid="$errors->has('site_name')" aria-describedby="site_name-error" autofocus />
                            </x-admin.field>

                            <x-admin.field :label="__('Description')" name="site_description" :hint="__('Optional')">
                                <x-admin.textarea id="site_description" name="site_description" rows="3" :invalid="$errors->has('site_description')" aria-describedby="site_description-error">{{ old('site_description', $setting->site_description) }}</x-admin.textarea>
                            </x-admin.field>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-admin.field :label="__('Logo')" name="logo" :hint="__('Scaled to fit 800 × 400')">
                                    <div class="space-y-3">
                                        @if ($setting->logoUrl() !== null)
                                            <img src="{{ $setting->logoUrl() }}" alt="" width="240" height="120" decoding="async" class="max-h-24 w-auto rounded-admin border border-line bg-canvas object-contain p-1" />
                                        @endif

                                        <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" @if ($errors->has('logo')) aria-invalid="true" aria-describedby="logo-error" @endif class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none" />
                                    </div>
                                </x-admin.field>

                                <x-admin.field :label="__('Favicon')" name="favicon" :hint="__('Squared')">
                                    <div class="space-y-3">
                                        @if ($setting->faviconUrl() !== null)
                                            <img src="{{ $setting->faviconUrl() }}" alt="" width="48" height="48" decoding="async" class="size-12 rounded-admin border border-line bg-canvas object-cover" />
                                        @endif

                                        <input type="file" id="favicon" name="favicon" accept="image/jpeg,image/png,image/webp" @if ($errors->has('favicon')) aria-invalid="true" aria-describedby="favicon-error" @endif class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none" />
                                    </div>
                                </x-admin.field>
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                {{-- Contact Info --}}
                <div id="panel-contact" role="tabpanel" aria-labelledby="tab-contact" @if ($activeTab !== 'contact') hidden @endif class="pt-6">
                    <x-admin.card :title="__('Contact Info')">
                        <div class="space-y-5">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-admin.field :label="__('Contact email')" name="contact_email">
                                    <x-admin.input id="contact_email" name="contact_email" type="email" :value="old('contact_email', $setting->contact_email)" :invalid="$errors->has('contact_email')" aria-describedby="contact_email-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('Phone number')" name="contact_phone">
                                    <x-admin.input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" :value="old('contact_phone', $setting->contact_phone)" :invalid="$errors->has('contact_phone')" aria-describedby="contact_phone-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('WhatsApp number')" name="whatsapp_number">
                                    <x-admin.input id="whatsapp_number" name="whatsapp_number" type="tel" inputmode="tel" :value="old('whatsapp_number', $setting->whatsapp_number)" :invalid="$errors->has('whatsapp_number')" aria-describedby="whatsapp_number-error" />
                                </x-admin.field>
                            </div>

                            <x-admin.field :label="__('Business address')" name="business_address">
                                <x-admin.textarea id="business_address" name="business_address" rows="3" :invalid="$errors->has('business_address')" aria-describedby="business_address-error">{{ old('business_address', $setting->business_address) }}</x-admin.textarea>
                            </x-admin.field>

                            <div class="grid gap-5 sm:grid-cols-3">
                                <x-admin.field :label="__('Facebook')" name="social_facebook">
                                    <x-admin.input id="social_facebook" name="social_facebook" type="url" :value="old('social_facebook', $setting->social_facebook)" placeholder="https://facebook.com/yourpage" :invalid="$errors->has('social_facebook')" aria-describedby="social_facebook-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('Instagram')" name="social_instagram">
                                    <x-admin.input id="social_instagram" name="social_instagram" type="url" :value="old('social_instagram', $setting->social_instagram)" placeholder="https://instagram.com/yourpage" :invalid="$errors->has('social_instagram')" aria-describedby="social_instagram-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('YouTube')" name="social_youtube">
                                    <x-admin.input id="social_youtube" name="social_youtube" type="url" :value="old('social_youtube', $setting->social_youtube)" placeholder="https://youtube.com/@yourchannel" :invalid="$errors->has('social_youtube')" aria-describedby="social_youtube-error" />
                                </x-admin.field>
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                {{-- Theme --}}
                <div id="panel-theme" role="tabpanel" aria-labelledby="tab-theme" @if ($activeTab !== 'theme') hidden @endif class="pt-6">
                    <div class="space-y-6">
                        <x-admin.card :title="__('Theme')">
                            <div class="space-y-5">
                                <div class="grid gap-5 sm:grid-cols-2">
                                    @foreach ([
                                        ['key' => 'primary_color', 'label' => __('Primary colour'), 'value' => $primary],
                                        ['key' => 'secondary_color', 'label' => __('Secondary colour'), 'value' => $secondary],
                                    ] as $colour)
                                        {{-- A picker for the eye and a HEX for the hand: each keeps the other in step. --}}
                                        <div class="space-y-1.5" data-color-pair>
                                            <label for="{{ $colour['key'] }}" class="block text-[13px] font-medium text-ink">{{ $colour['label'] }}</label>

                                            <div class="flex items-center gap-2">
                                                <input
                                                    type="color"
                                                    value="{{ $colour['value'] }}"
                                                    data-color-input
                                                    aria-label="{{ __('Pick :label', ['label' => $colour['label']]) }}"
                                                    class="size-11 shrink-0 cursor-pointer rounded-admin border border-line-strong bg-surface p-1 focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                                />

                                                <x-admin.input
                                                    :id="$colour['key']"
                                                    :name="$colour['key']"
                                                    class="font-mono uppercase"
                                                    data-color-hex
                                                    :value="$colour['value']"
                                                    :invalid="$errors->has($colour['key'])"
                                                    :aria-describedby="$colour['key'].'-error'"
                                                />
                                            </div>

                                            <p id="{{ $colour['key'] }}-error" @if (! $errors->has($colour['key'])) hidden @endif class="text-[13px] leading-relaxed text-danger">{{ $errors->first($colour['key']) }}</p>
                                        </div>
                                    @endforeach
                                </div>

                                <x-admin.field :label="__('Default language')" name="default_language">
                                    <x-admin.select id="default_language" name="default_language" :invalid="$errors->has('default_language')" aria-describedby="default_language-error">
                                        <option value="">{{ __('Not set') }}</option>

                                        @foreach (\App\Models\Setting::LANGUAGES as $code => $language)
                                            <option value="{{ $code }}" @selected(old('default_language', $setting->default_language) === $code)>{{ $language }}</option>
                                        @endforeach
                                    </x-admin.select>
                                </x-admin.field>
                            </div>
                        </x-admin.card>

                        <x-admin.card :title="__('Preview')">
                            <div class="flex flex-wrap items-center gap-3" data-color-preview>
                                <span class="h-10 w-28 rounded-admin border border-line" data-preview-swatch="primary" style="background: {{ $primary }}"></span>
                                <span class="h-10 w-28 rounded-admin border border-line" data-preview-swatch="secondary" style="background: {{ $secondary }}"></span>

                                <span class="inline-flex h-9 items-center rounded-admin px-4 text-[13px] font-semibold" data-preview-button style="background: {{ $primary }}; color: #ffffff">
                                    {{ __('Sample button') }}
                                </span>
                            </div>
                        </x-admin.card>
                    </div>
                </div>

                {{-- SEO --}}
                <div id="panel-seo" role="tabpanel" aria-labelledby="tab-seo" @if ($activeTab !== 'seo') hidden @endif class="pt-6">
                    <x-admin.card :title="__('SEO')">
                        <div class="space-y-5">
                            <x-admin.field :label="__('Meta title')" name="meta_title">
                                <x-admin.input id="meta_title" name="meta_title" :value="old('meta_title', $setting->meta_title)" :invalid="$errors->has('meta_title')" aria-describedby="meta_title-error" />

                                <p data-counter-for="meta_title" data-counter-max="60" class="mt-1.5 text-right font-mono text-[12px] tabular-nums text-ink-muted">0 / 60</p>
                            </x-admin.field>

                            <x-admin.field :label="__('Meta description')" name="meta_description">
                                <x-admin.textarea id="meta_description" name="meta_description" rows="3" :invalid="$errors->has('meta_description')" aria-describedby="meta_description-error">{{ old('meta_description', $setting->meta_description) }}</x-admin.textarea>

                                <p data-counter-for="meta_description" data-counter-max="160" class="mt-1.5 text-right font-mono text-[12px] tabular-nums text-ink-muted">0 / 160</p>
                            </x-admin.field>

                            <x-admin.field :label="__('Meta keywords')" name="meta_keywords" :hint="__('Comma separated')">
                                <x-admin.input id="meta_keywords" name="meta_keywords" :value="old('meta_keywords', $setting->meta_keywords)" :invalid="$errors->has('meta_keywords')" aria-describedby="meta_keywords-error" />
                            </x-admin.field>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-admin.field :label="__('Author')" name="meta_author">
                                    <x-admin.input id="meta_author" name="meta_author" :value="old('meta_author', $setting->meta_author)" :invalid="$errors->has('meta_author')" aria-describedby="meta_author-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('Revisit after')" name="revisit_after" :hint="__('For example: 7 days')">
                                    <x-admin.input id="revisit_after" name="revisit_after" :value="old('revisit_after', $setting->revisit_after)" :invalid="$errors->has('revisit_after')" aria-describedby="revisit_after-error" />
                                </x-admin.field>
                            </div>

                            <x-admin.field :label="__('Sitemap URL')" name="sitemap_url">
                                <x-admin.input id="sitemap_url" name="sitemap_url" type="url" placeholder="https://example.com/sitemap.xml" :value="old('sitemap_url', $setting->sitemap_url)" :invalid="$errors->has('sitemap_url')" aria-describedby="sitemap_url-error" />
                            </x-admin.field>
                        </div>
                    </x-admin.card>
                </div>

                {{-- Security --}}
                <div id="panel-security" role="tabpanel" aria-labelledby="tab-security" @if ($activeTab !== 'security') hidden @endif class="pt-6">
                    <x-admin.card :title="__('Bot protection')">
                        <div class="space-y-5">
                            <x-admin.checkbox
                                name="recaptcha_enabled"
                                value="1"
                                :checked="old('recaptcha_enabled', $setting->recaptcha_enabled)"
                                :label="__('Enable invisible reCAPTCHA v3 on checkout')"
                                layout="row"
                            />

                            <p class="text-[12.5px] leading-relaxed text-ink-muted">
                                {{ __('Get the keys from Google reCAPTCHA admin. Invisible v3 runs in the background; orders with a low score are rejected.') }}
                            </p>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-admin.field :label="__('Site key')" name="recaptcha_site_key">
                                    <x-admin.input id="recaptcha_site_key" name="recaptcha_site_key" :value="old('recaptcha_site_key', $setting->recaptcha_site_key)" :invalid="$errors->has('recaptcha_site_key')" aria-describedby="recaptcha_site_key-error" />
                                </x-admin.field>

                                <x-admin.field :label="__('Secret key')" name="recaptcha_secret_key" :hint="__('Leave blank to keep the saved secret')">
                                    <x-admin.input id="recaptcha_secret_key" name="recaptcha_secret_key" type="password" autocomplete="new-password" :invalid="$errors->has('recaptcha_secret_key')" aria-describedby="recaptcha_secret_key-error" />
                                </x-admin.field>
                            </div>

                            <x-admin.field :label="__('Minimum score')" name="recaptcha_min_score" :hint="__('0.00 to 1.00. Google recommends 0.50.')">
                                <x-admin.input id="recaptcha_min_score" name="recaptcha_min_score" type="number" step="0.01" min="0" max="1" :value="old('recaptcha_min_score', $setting->recaptcha_min_score ?? 0.50)" :invalid="$errors->has('recaptcha_min_score')" aria-describedby="recaptcha_min_score-error" />
                            </x-admin.field>
                        </div>
                    </x-admin.card>
                </div>
            </div>

            <div data-save-bar class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 border-t border-line bg-canvas py-4">
                <x-admin.button type="submit">{{ __('Save') }}</x-admin.button>
                <x-admin.button :href="route('admin.dashboard')" variant="quiet">{{ __('Cancel') }}</x-admin.button>

                <span data-dirty-note hidden class="label-micro ml-auto text-warning">{{ __('Unsaved changes') }}</span>
            </div>
        </form>
    </div>
</x-layouts.admin>
