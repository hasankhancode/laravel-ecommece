@props(['headers' => []])

{{--
 | The wrapper owns the horizontal scroll for a table too wide for its pane. Below `lg` it
 | bleeds into the page's own gutter, so the scroll area reaches the screen edges and a table
 | that continues off-screen reads as one you can push, rather than one that is cut.
 |
 | The last column is deliberately NOT pinned. A `sticky` cell is dragged to the container's
 | right edge the moment the table is wider than it, so at rest — before anyone has scrolled
 | — it sits on top of the column before it and hides that column's data. Reachable actions
 | are not worth covering the status beside them.
--}}
<div {{ $attributes->class([
    'overflow-x-auto',
    '-mx-5 px-5 lg:mx-0 lg:px-0',
]) }}>
    <table class="w-full border-collapse text-[13px]">
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" class="label-micro border-b border-line px-4 py-3 text-left whitespace-nowrap text-ink-muted">
                        {{ $header }}
                    </th>
                @endforeach
            </tr>
        </thead>

        <tbody class="divide-y divide-line [&>tr:hover]:bg-canvas">
            {{ $slot }}
        </tbody>
    </table>
</div>
