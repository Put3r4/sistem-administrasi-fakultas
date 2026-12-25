@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; text-align: center; text-decoration: none;">
<img src="{{ asset('images/logo.jpg') }}" alt="Logo Fakultas Rekayasa Sistem UTS" width="64" height="64" style="display: block; margin: 0 auto 8px; width: 64px; height: 64px; border: 0; border-radius: 0; object-fit: contain;">
@if (trim($slot) === 'Laravel' || trim($slot) === '')
<span style="display: block; color: #191919; font-size: 16px; font-weight: 600; line-height: 1.3;">Sistem Administrasi FRS UTS</span>
@else
<span style="display: block; color: #191919; font-size: 16px; font-weight: 600; line-height: 1.3;">{!! $slot !!}</span>
@endif
</a>
</td>
</tr>
