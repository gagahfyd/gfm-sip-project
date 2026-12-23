@php
    $heading = $heading ?? 'Hormat Kami,';
    $showAssets = $showAssets ?? true;
    $compact = $compact ?? false;
    $boxHeight = $compact ? '62px' : '78px';
@endphp

<div style="text-align: center; width: 220px;">
    @if ($heading !== '')
        <div style="font-size: {{ $compact ? '9.5pt' : '11pt' }};">{{ $heading }}</div>
    @endif
    <div style="font-size: {{ $compact ? '9.5pt' : '11pt' }}; font-weight: bold; margin-top: 2px;">
        {{ $company['name'] }}
    </div>

    <div style="position: relative; height: {{ $boxHeight }}; margin: 4px auto; width: 200px;">
        @if ($showAssets)
            @if (! empty($assets['stamp']))
                <img
                    src="{{ $assets['stamp'] }}"
                    alt="Stempel {{ $company['name'] }}"
                    style="position: absolute; left: 8px; top: {{ $compact ? '4px' : '6px' }}; width: {{ $compact ? '138px' : '165px' }}; height: auto; opacity: 0.88;"
                >
            @endif
            @if (! empty($assets['director_signature']))
                <img
                    src="{{ $assets['director_signature'] }}"
                    alt="Tanda Tangan Direktur"
                    style="position: absolute; left: {{ $compact ? '68px' : '74px' }}; top: {{ $compact ? '0px' : '2px' }}; width: {{ $compact ? '72px' : '84px' }}; height: auto;"
                >
            @endif
        @endif
    </div>

    <div style="font-size: {{ $compact ? '9.5pt' : '11pt' }}; font-weight: bold; text-decoration: underline;">
        {{ $company['director']['name'] }}
    </div>
    <div style="font-size: {{ $compact ? '9pt' : '10.5pt' }}; margin-top: 1px;">
        {{ $company['director']['title'] }}
    </div>
</div>
