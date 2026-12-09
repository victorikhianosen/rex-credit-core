@if(!empty($rows))
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF1FC;border-radius:8px;margin:20px 0;">
    @foreach($rows as $i => $row)
    <tr>
        <td style="padding:12px 16px;color:#6B7280;font-size:13px;{{ $i > 0 ? 'border-top:1px solid #DDE3F5;' : '' }}">{{ $row['label'] }}</td>
        <td align="right" style="padding:12px 16px;font-weight:600;color:#1A2340;font-size:14px;{{ $i > 0 ? 'border-top:1px solid #DDE3F5;' : '' }}">{{ $row['value'] }}</td>
    </tr>
    @endforeach
</table>
@endif
