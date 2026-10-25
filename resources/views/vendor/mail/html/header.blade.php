@props(['url'])

@php($setting = \App\Models\Setting::current())

<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if (($logo = $setting->mailLogoUrl()) !== null)
<img src="{{ $logo }}" class="logo" alt="{{ $slot }}">
@else
{!! $slot !!}
@endif
</a>
</td>
</tr>
