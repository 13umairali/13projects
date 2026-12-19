{{-- Dahiinn P11.S1 ID-0051 LOCKED R2 --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
{{-- Dahiinn P11.S1 ID-0055 LOCKED R1: the public download page of the Attendance app --}}
<title>Dahiinn Attendance app</title>
<style>
    body { font-family: system-ui, sans-serif; background: #f4f7fb; color: #101828; margin: 0; padding: 16px; }
    .box { max-width: 560px; margin: 24px auto; background: #fff; border: 1px solid #d0d5dd; border-radius: 14px; padding: 20px; }
    h1 { margin-top: 0; font-size: 22px; }
    a.dl { display: inline-block; background: #0b1530; color: #fff; padding: 12px 18px; border-radius: 10px; text-decoration: none; font-weight: 600; }
    li { margin-bottom: 6px; }
</style>
</head>
<body>
<div class="box">
    <h1>Dahiinn Attendance</h1>
    <p>For staff only. The app does one thing: you take a selfie at the hotel to check in and out.</p>
    @if ($apk['path'])
        <p><a class="dl" href="{{ url('/get-attendance-app/apk') }}">Download the app ({{ round($apk['size'] / 1048576, 1) }} MB)</a></p>
        <ol>
            <li>Open the downloaded file on your Android phone or tablet.</li>
            <li>If Android asks, allow your browser or Files app to install apps this one time.</li>
            <li>Open Dahiinn Attendance and allow Location and Camera.</li>
            <li>Type the server address and the one-time code that HR gives you.</li>
        </ol>
    @else
        <p>The app file is not on the server yet. Please ask HR.</p>
    @endif
    <p style="color:#475467;font-size:14px">The app reads your location only when you check in or out. Your selfie is seen by HR only.</p>
</div>
</body>
</html>
