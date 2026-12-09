@php
    $dark = ($theme ?? 'light') === 'dark';
    $c = $dark
        ? [
            'page' => '#0f172a', 'card' => '#1e293b', 'text' => '#f8fafc', 'sec' => '#cbd5e1',
            'muted' => '#94a3b8', 'accent' => '#a78bfa', 'btn' => '#7c3aed', 'btntx' => '#ffffff',
            'rule' => '#334155', 's1' => 'rgba(167,139,250,0.13)', 's2' => 'rgba(255,255,255,0.05)',
            's3' => 'rgba(255,255,255,0.04)',
        ]
        : [
            'page' => '#f1f5f9', 'card' => '#ffffff', 'text' => '#0f172a', 'sec' => '#475569',
            'muted' => '#94a3b8', 'accent' => '#3b82f6', 'btn' => '#3b82f6', 'btntx' => '#ffffff',
            'rule' => '#e2e8f0', 's1' => 'rgba(59,130,246,0.12)', 's2' => 'rgba(139,92,246,0.10)',
            's3' => 'rgba(59,130,246,0.07)',
        ];
    $lang = $locale ?? 'ar';
    $rtl = in_array($lang, ['ar', 'he', 'fa', 'ur'], true);
    $align = $rtl ? 'right' : 'left';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('authentication::dashboard/auth.password_reset.subject', [], $lang) }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $c['page'] }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" align="center" style="max-width:600px;background:{{ $c['page'] }};">
<tr><td>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td width="25%" height="118" valign="top" align="left"><div style="width:0;height:0;border-left:70px solid transparent;border-right:70px solid transparent;border-top:110px solid {{ $c['s1'] }};font-size:0;line-height:0;"></div></td>
<td width="25%" valign="top" align="center"><div style="width:92px;height:92px;border-radius:50%;background:{{ $c['s2'] }};font-size:0;line-height:0;">&nbsp;</div></td>
<td width="25%" valign="top" align="right" style="padding-top:26px;"><div style="width:44px;height:44px;border-radius:12px;background:{{ $c['s1'] }};font-size:0;line-height:0;">&nbsp;</div></td>
<td width="25%" valign="bottom" align="right"><div style="width:0;height:0;border-left:55px solid transparent;border-right:55px solid transparent;border-bottom:84px solid {{ $c['s3'] }};font-size:0;line-height:0;"></div></td>
</tr></table>
</td></tr>
<tr><td style="padding:0 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $c['card'] }};border-radius:24px;">
<tr><td style="padding:40px 32px;text-align:{{ $align }};">
<div style="font-size:11px;font-weight:800;color:{{ $c['accent'] }};letter-spacing:{{ $rtl ? 'normal' : '0.24em' }};text-transform:uppercase;">{{ $appName }}</div>
<h1 style="margin:20px 0 0;font-size:34px;line-height:42px;font-weight:800;color:{{ $c['text'] }};letter-spacing:{{ $rtl ? 'normal' : '-0.03em' }};">{{ __('authentication::dashboard\auth.password_reset.heading', [], $lang) }}</h1>
<p style="margin:18px 0 0;font-size:15px;line-height:25px;color:{{ $c['sec'] }};">{{ __('authentication::dashboard\auth.password_reset.greeting', ['name' => $name, 'app' => $appName], $lang) }}</p>
@if ($company)
<p style="margin:6px 0 0;font-size:13px;line-height:20px;color:{{ $c['muted'] }};">{{ $company }}</p>
@endif
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:26px;"><tr>
<td bgcolor="{{ $c['btn'] }}" style="border-radius:12px;"><a href="{{ $url }}" target="_blank" style="display:inline-block;padding:16px 32px;font-size:14px;font-weight:700;line-height:18px;color:{{ $c['btntx'] }};text-decoration:none;border-radius:12px;">{{ __('authentication::dashboard\auth.password_reset.button', [], $lang) }}</a></td>
</tr></table>
<p style="margin:16px 0 0;font-size:12px;line-height:18px;color:{{ $c['muted'] }};">{{ __('authentication::dashboard\auth.password_reset.meta', ['minutes' => $expire], $lang) }}</p>
<div style="height:1px;background:{{ $c['rule'] }};margin-top:24px;line-height:1px;font-size:1px;">&nbsp;</div>
<p style="margin:18px 0 0;font-size:12px;line-height:18px;color:{{ $c['muted'] }};">{{ __('authentication::dashboard\auth.password_reset.fallback', [], $lang) }}</p>
<p style="margin:6px 0 0;font-size:11px;line-height:17px;color:{{ $c['accent'] }};word-break:break-all;direction:ltr;text-align:{{ $align }};">{{ $url }}</p>
</td></tr>
</table>
</td></tr>
<tr><td>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td width="25%" valign="top" align="left" style="padding-top:18px;"><div style="width:58px;height:58px;border-radius:50%;background:{{ $c['s3'] }};font-size:0;line-height:0;">&nbsp;</div></td>
<td width="25%"></td>
<td width="25%" valign="top" align="center" style="padding-top:10px;"><div style="width:38px;height:38px;border-radius:10px;background:{{ $c['s2'] }};font-size:0;line-height:0;">&nbsp;</div></td>
<td width="25%" valign="bottom" align="right"><div style="width:0;height:0;border-left:48px solid transparent;border-right:48px solid transparent;border-top:70px solid {{ $c['s2'] }};font-size:0;line-height:0;"></div></td>
</tr></table>
</td></tr>
<tr><td align="center" style="padding:18px 32px 40px;font-size:11px;line-height:16px;color:{{ $c['muted'] }};">{{ __('authentication::dashboard\auth.password_reset.footer', [], $lang) }}</td></tr>
</table>
</body>
</html>
