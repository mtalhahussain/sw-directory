<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ny förfrågan via Företagskatalogen</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f3f5; font-family:'Segoe UI', Roboto, Arial, sans-serif; color:#212529;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f3f5; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    {{-- Header --}}
                    <tr>
                        <td align="center" style="background-color:#005B9A; padding:24px;">
                            <img src="{{ asset('images/logo1.png') }}" alt="{{ __('layout.brand') }}" style="height:48px; width:auto; display:block;">
                        </td>
                    </tr>

                    {{-- Title band --}}
                    <tr>
                        <td style="padding:28px 32px 4px 32px;">
                            <h1 style="margin:0; font-size:20px; color:#212529;">Ny förfrågan via {{ __('layout.brand') }}</h1>
                            <p style="margin:8px 0 0 0; font-size:14px; color:#6c757d;">
                                Du har fått en ny förfrågan på din företagsprofil.
                            </p>
                        </td>
                    </tr>

                    {{-- Details card --}}
                    <tr>
                        <td style="padding:20px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8f9fa; border-radius:6px; border:1px solid #e9ecef;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <p style="margin:0 0 4px 0; font-size:12px; text-transform:uppercase; letter-spacing:.03em; color:#6c757d;">Namn</p>
                                        <p style="margin:0 0 16px 0; font-size:15px; color:#212529; font-weight:600;">{{ $lead->name }}</p>

                                        <p style="margin:0 0 4px 0; font-size:12px; text-transform:uppercase; letter-spacing:.03em; color:#6c757d;">Kontakt</p>
                                        <p style="margin:0 0 16px 0; font-size:15px; color:#212529;">{{ $lead->contact }}</p>

                                        <p style="margin:0 0 4px 0; font-size:12px; text-transform:uppercase; letter-spacing:.03em; color:#6c757d;">Meddelande</p>
                                        <p style="margin:0; font-size:15px; color:#212529; white-space:pre-line;">{{ $lead->message }}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:20px 32px 28px 32px; border-top:1px solid #eeeeee;">
                            <p style="margin:0; font-size:12px; color:#adb5bd; line-height:1.6;">
                                Detta meddelande skickades automatiskt via din företagsprofil på {{ __('layout.brand') }}.
                                Svara direkt till kunden via kontaktuppgifterna ovan.
                            </p>
                        </td>
                    </tr>
                </table>

                <p style="margin:16px 0 0 0; font-size:11px; color:#adb5bd;">
                    &copy; {{ date('Y') }} {{ __('layout.brand') }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
