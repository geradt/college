@props(['url'])
<tr>
<td class="header">
{{-- The app header's logo as a PNG (email clients strip SVG), shown at half its pixel size so it stays sharp. --}}
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ url('/images/email-logo.png') }}" class="logo" width="232" height="36" alt="{{ config('app.name') }}">
</a>
</td>
</tr>
