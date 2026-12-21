<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Document expiry</title>
</head>
<body style="margin:0; padding:0; background-color:#F8FAFC; font-family:Arial, Helvetica, sans-serif; color:#0F172A;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F8FAFC; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; background-color:#FFFFFF; border:1px solid #E2E8F0; border-radius:12px;">

                <tr>
                    <td style="padding:20px 24px; border-bottom:3px solid #E11D23;">
                        <span style="font-size:18px; font-weight:bold; letter-spacing:0.5px;">ORION<span style="color:#E11D23;">DOT</span></span>
                        <div style="font-size:11px; color:#64748B; letter-spacing:1px; text-transform:uppercase;">Transportation &middot; Safety &middot; Compliance</div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px;">
                        <p style="margin:0 0 16px; font-size:15px;">Hello {{ $recipient->name }},</p>

                        <p style="margin:0 0 20px; font-size:15px; line-height:1.5;">
                            The portal has flagged the following documents. Nothing here needs doing in the
                            portal itself, it is a heads up so renewals do not get missed.
                        </p>

                        @if ($expired->isNotEmpty())
                            <p style="margin:0 0 8px; font-size:13px; font-weight:bold; color:#E11D23; text-transform:uppercase; letter-spacing:0.5px;">
                                Expired ({{ $expired->count() }})
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px; border-collapse:collapse; font-size:14px;">
                                @foreach ($expired as $alert)
                                    <tr>
                                        <td style="padding:8px 0; border-bottom:1px solid #F1F5F9;">
                                            <strong>{{ $alert->record_label }}</strong><br>
                                            <span style="color:#475569;">{{ $alert->documentType?->name }}</span>
                                        </td>
                                        <td align="right" style="padding:8px 0; border-bottom:1px solid #F1F5F9; color:#E11D23; white-space:nowrap;">
                                            expired {{ $alert->expires_on?->format('j M Y') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if ($warning->isNotEmpty())
                            <p style="margin:0 0 8px; font-size:13px; font-weight:bold; color:#B45309; text-transform:uppercase; letter-spacing:0.5px;">
                                Expiring soon ({{ $warning->count() }})
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px; border-collapse:collapse; font-size:14px;">
                                @foreach ($warning as $alert)
                                    <tr>
                                        <td style="padding:8px 0; border-bottom:1px solid #F1F5F9;">
                                            <strong>{{ $alert->record_label }}</strong><br>
                                            <span style="color:#475569;">{{ $alert->documentType?->name }}</span>
                                        </td>
                                        <td align="right" style="padding:8px 0; border-bottom:1px solid #F1F5F9; color:#B45309; white-space:nowrap;">
                                            {{ $alert->expires_on?->format('j M Y') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        <table role="presentation" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="background-color:#E11D23; border-radius:8px;">
                                    <a href="{{ rtrim($portalUrl, '/') }}/notifications"
                                       style="display:inline-block; padding:11px 22px; color:#FFFFFF; font-size:14px; font-weight:bold; text-decoration:none;">
                                        Open the portal
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding:16px 24px; border-top:1px solid #E2E8F0; font-size:12px; color:#94A3B8;">
                        You are receiving this because your portal account is set to receive compliance
                        alerts. Each document is reported once when it enters its warning window and once
                        if it expires.
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
