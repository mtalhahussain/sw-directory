<!DOCTYPE html>
<html>
<body style="font-family: 'Segoe UI', system-ui, sans-serif; color:#212529; max-width:600px; margin:0 auto;">
    <h2 style="color:#005B9A;">Ny förfrågan via Företagskatalogen</h2>
    <p>Du har fått en ny förfrågan från <strong>{{ $lead->name }}</strong>.</p>
    <p><strong>Kontakt:</strong> {{ $lead->contact }}</p>
    <p><strong>Meddelande:</strong></p>
    <p style="white-space: pre-line;">{{ $lead->message }}</p>
    <hr style="border:none;border-top:1px solid #dee2e6;margin:24px 0;">
    <p style="font-size:12px;color:#6c757d;">
        Detta meddelande skickades automatiskt via ditt företags profil på Företagskatalogen.
    </p>
</body>
</html>
