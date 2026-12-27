<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: system-ui, sans-serif; font-size: 15px; line-height: 1.5; color: #1c2a33;">
    <p><strong>Reason:</strong> {{ $reason }}<br>
        <strong>From:</strong> {{ $name }} ({{ $email }})@if ($about !== null)<br>
        <strong>About:</strong> {{ $about }}@endif</p>
    <div style="white-space: pre-wrap; border-left: 3px solid #d8d2c4; padding-left: 12px;">{{ $body }}</div>
    <p style="color: #6b7780;">Sent from the contact form. Reply to this email to answer them.</p>
</body>
</html>
