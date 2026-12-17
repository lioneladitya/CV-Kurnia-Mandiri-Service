<table>
    <tr>
        @if (!empty($logoDataUri) && empty($hideLogo))
            <td style="width: 96px; vertical-align: middle; padding-right: 8px;">
                <img src="{{ $logoDataUri }}" alt="KM Service" style="width: 92px; height: auto;">
            </td>
        @endif
        <td style="vertical-align: top;">
            <div class="company-box">
                <div class="company-title">{{ $setting->name }}</div>
                <div>
                    {!! nl2br(e($setting->address)) !!}
                    @if ($setting->city)
                        <br>{{ $setting->city }}
                    @endif
                </div>
            </div>
        </td>
    </tr>
</table>
