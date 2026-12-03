<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TICH Mobile update required</title>
</head>
<body style="margin:0;padding:0;background:#f5f6f6;font-family:Georgia,serif;color:#494c50;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f6f6;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#ffffff;border-top:4px solid #6cab33;border-bottom:3px solid #1669a6;">
                    <tr>
                        <td style="padding:32px 28px;">
                            @include('emails.partials.brand-header')
                            <p style="margin:0 0 8px;font-family:Arial,sans-serif;font-size:11px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:#1669a6;">
                                TICH Mobile · ICT
                            </p>
                            <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#6cab33;">
                                New mobile app release — action required
                            </h1>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#494c50;">
                                Hello {{ $recipientName }},
                            </p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#494c50;">
                                ICT has published <strong>TICH Mobile {{ $platformLabel }} {{ $versionLabel }}</strong> (build <strong>{{ $buildNumber }}</strong>).
                                Please download and install this version on your phone as soon as possible.
                            </p>
                            <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#494c50;">
                                <strong>Older versions will stop working</strong> once this release is live — sign-in and ERP features on outdated installs will be blocked until you update.
                            </p>
                            @if ($releaseNotes && trim($releaseNotes) !== '')
                                <p style="margin:0 0 8px;font-family:Arial,sans-serif;font-size:12px;font-weight:600;color:#1669a6;">
                                    What’s new
                                </p>
                                <p style="margin:0 0 24px;font-size:13px;line-height:1.55;color:#494c50;white-space:pre-wrap;">{{ $releaseNotes }}</p>
                            @endif
                            <p style="margin:0 0 12px;">
                                <a href="{{ $primaryDownloadUrl }}" style="display:inline-block;padding:12px 18px;background:#1669a6;color:#ffffff;text-decoration:none;font-family:Arial,sans-serif;font-size:13px;font-weight:600;">
                                    Download the new version
                                </a>
                            </p>
                            <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#6b6e72;">
                                Or open the mobile app download page:
                                <a href="{{ $downloadPageUrl }}" style="color:#1669a6;">{{ $downloadPageUrl }}</a>
                            </p>
                            <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#494c50;">
                                If you need help installing the update, contact ICT.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#f5f6f6;border-top:1px solid #e2e4e5;font-family:Arial,sans-serif;font-size:11px;color:#6b6e72;">
                            Tropical Institute of Community Health and Development in Africa
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>