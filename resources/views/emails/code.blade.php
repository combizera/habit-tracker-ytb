{{-- Tables and inline styles, because the email apps ignore the rest. The image goes inside the email --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Seu código do {{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#F4F4F5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1F2328;">
<div style="display:none;max-height:0;overflow:hidden;">Use o código {{ $code }} para confirmar seu e-mail. Ele vale por {{ $minutes }} minutos.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F5;"><tr><td align="center" style="padding:40px 16px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;">
<tr><td style="background:#FFFFFF;border-radius:16px;padding:40px 24px;" align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center" style="padding-bottom:28px;"><table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr><td style="padding-right:6px;"><img src="{{ $message->embed(resource_path('img/emails/flame.png')) }}" width="36" height="36" alt="" style="display:block;border:0;"></td><td style="font-size:22px;line-height:36px;font-weight:700;color:#1F2328;">{{ config('app.name') }}</td></tr></table></td></tr>
<tr><td align="center" style="font-size:22px;line-height:30px;font-weight:700;padding-bottom:8px;">Seu código chegou</td></tr>
<tr><td align="center" style="font-size:16px;line-height:24px;color:#57606A;padding-bottom:24px;">Digite este código no {{ config('app.name') }} para confirmar seu e-mail.</td></tr>
<tr><td align="center" style="background:#FFF1EC;border-radius:12px;padding:20px 8px 20px 16px;font-size:36px;line-height:44px;font-weight:700;letter-spacing:8px;color:#1F2328;">{{ $code }}</td></tr>
<tr><td align="center" style="font-size:14px;line-height:22px;color:#57606A;padding-top:20px;">O código vale por {{ $minutes }} minutos.</td></tr>
</table></td></tr>
<tr><td align="center" style="padding:24px 16px 0;font-size:13px;line-height:20px;color:#6E7781;">Não foi você que pediu? Pode ignorar este e-mail.</td></tr>
</table></td></tr></table>
</body></html>
