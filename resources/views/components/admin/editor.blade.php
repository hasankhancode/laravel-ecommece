@props([
    'id',
    'name',
    'value' => null,
    'placeholder' => null,
])

@php
    $toolbar = $id.'-toolbar';
@endphp

{{--
 | The rich text surface. Trix provides the editing and the hidden input that carries its
 | HTML; the toolbar is the console's own, because Trix's default one belongs to another
 | product. The server rebuilds whatever arrives from an allowlist, so nothing the editor
 | could not have produced survives a save.
--}}
<div
    data-editor
    class="overflow-hidden rounded-admin border border-line-strong bg-surface transition-colors focus-within:border-accent focus-within:ring-[3px] focus-within:ring-accent/20"
>
    <trix-toolbar id="{{ $toolbar }}" data-editor-toolbar>
        <div class="trix-button-group flex flex-wrap items-center border-b border-line px-1.5 py-1.5">
            @foreach ([
                [['bold', __('Bold')], ['italic', __('Italic')], ['strike', __('Strike')]],
                [['heading1', __('Heading')], ['quote', __('Quote')], ['code', __('Code')]],
                [['bullet', __('Bullets')], ['number', __('Numbers')]],
            ] as $groupIndex => $group)
                <div class="flex items-center @if ($groupIndex > 0) ml-1.5 border-l border-line pl-1.5 @endif">
                    @foreach ($group as $tool)
                        <button
                            type="button"
                            data-trix-attribute="{{ $tool[0] }}"
                            class="rounded-admin px-2 py-1 text-[13px] font-medium text-ink-soft transition-colors hover:bg-accent-soft hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                        >
                            {{ $tool[1] }}
                        </button>
                    @endforeach
                </div>
            @endforeach

            <div class="ml-auto flex items-center">
                @foreach ([['undo', __('Undo')], ['redo', __('Redo')]] as $action)
                    <button
                        type="button"
                        data-trix-action="{{ $action[0] }}"
                        class="rounded-admin px-2 py-1 text-[13px] font-medium text-ink-muted transition-colors hover:bg-accent-soft hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                    >
                        {{ $action[1] }}
                    </button>
                @endforeach
            </div>
        </div>
    </trix-toolbar>

    {{-- Trix keeps this input in step with the surface by itself. --}}
    <input type="hidden" id="{{ $id }}" name="{{ $name }}" data-editor-input value="{{ $value }}" />

    <trix-editor
        input="{{ $id }}"
        toolbar="{{ $toolbar }}"
        data-trix-placeholder="{{ $placeholder }}"
        class="trix-content min-h-[16rem] px-3.5 py-3 text-[15px] leading-relaxed text-ink focus:outline-none"
    ></trix-editor>
</div>
