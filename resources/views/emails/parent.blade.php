<!DOCTYPE html>
<html lang="en">
<body style="margin:0;background:#F4F7F8;font-family:Arial,Helvetica,sans-serif;color:#1C2B33;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F7F8;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #DCE4E7;border-radius:10px;">
            <tr><td style="padding:20px 28px;border-bottom:4px solid #0D384C;">
                <strong style="color:#0D384C;font-size:18px;">GIA Cafeteria</strong><br>
                <span style="color:#5D6F7B;font-size:13px;">{{ config('cafeteria.school_name') }}</span>
            </td></tr>
            <tr><td style="padding:24px 28px;font-size:15px;line-height:1.55;">
                <p style="margin:0 0 14px;">{{ $greeting }}</p>
                @foreach ($lines as $line)
                    <p style="margin:0 0 12px;">{{ $line }}</p>
                @endforeach
            </td></tr>
            <tr><td style="padding:14px 28px;color:#5D6F7B;font-size:12px;border-top:1px solid #DCE4E7;">
                Questions about your child's account? Reply to this email or contact the cafeteria manager.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
