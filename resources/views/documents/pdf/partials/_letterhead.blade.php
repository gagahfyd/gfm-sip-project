@php
    $compact = $compact ?? false;
@endphp

<table class="letterhead-table" width="100%" cellspacing="0" cellpadding="0">
    <tr>
        <td style="width: {{ $compact ? '64px' : '82px' }}; vertical-align: middle; text-align: left;">
            @if (! empty($assets['logo']))
                <img src="{{ $assets['logo'] }}" alt="Logo {{ $company['name'] }}" style="width: {{ $compact ? '54px' : '70px' }}; height: auto;">
            @endif
        </td>
        <td style="vertical-align: middle; text-align: center; padding-right: {{ $compact ? '36px' : '50px' }};">
            <div style="font-size: {{ $compact ? '13pt' : '15pt' }}; font-weight: bold; letter-spacing: 0.3px;">
                {{ $company['name_upper'] }}
            </div>
            <div style="font-size: {{ $compact ? '10.5pt' : '12pt' }}; font-weight: bold; margin-top: 2px;">
                {{ $company['tagline'] }}
            </div>
            <div style="font-size: {{ $compact ? '8.5pt' : '9.5pt' }}; margin-top: 3px;">
                {{ $company['address'] }}
            </div>
            <div style="font-size: {{ $compact ? '8.5pt' : '9.5pt' }}; margin-top: 2px;">
                Telp/WA: {{ $company['phone'] }} | Email: <span style="color: #1D4ED8; text-decoration: underline;">{{ $company['email'] }}</span>
            </div>
        </td>
    </tr>
</table>
<div style="border-top: 2.5px solid #000000; border-bottom: 1px solid #000000; height: 2px; margin-top: {{ $compact ? '6px' : '10px' }}; margin-bottom: {{ $compact ? '10px' : '16px' }};"></div>
