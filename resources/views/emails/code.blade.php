{{-- Inline styles and a table, because the email apps ignore the rest --}}
<!DOCTYPE html>
<html lang="pt-BR">
  <body style="margin:0;padding:24px 12px;background:#FFEDD6;font-family:'IBM Plex Mono',Menlo,Consolas,monospace;color:#000000;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td align="center">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#FFFFFF;border:3px solid #000000;">
            <tr>
              <td style="padding:24px;font-size:16px;line-height:24px;">
                <p style="margin:0 0 16px;font-size:20px;font-weight:bold;">{{ config('app.name') }}</p>
                <p style="margin:0 0 16px;">Use este código para continuar:</p>
                <p style="margin:0 0 16px;padding:16px;background:#FB6334;border:3px solid #000000;font-size:32px;line-height:36px;font-weight:bold;letter-spacing:6px;text-align:center;">{{ $code }}</p>
                <p style="margin:0 0 16px;">Ele vale por {{ $minutes }} minutos. Não passe este código para ninguém.</p>
                <p style="margin:0;font-size:14px;">Não foi você que pediu? Pode ignorar este e-mail.</p>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </body>
</html>
