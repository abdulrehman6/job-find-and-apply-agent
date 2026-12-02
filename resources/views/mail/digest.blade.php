<!DOCTYPE html>
<html>
<body style="font-family: Georgia, serif; color: #1c1917;">
    <h1 style="font-size: 20px;">JobPilot daily digest</h1>
    <ul>
        <li>Jobs found in the last day: {{ $stats['found'] }}</li>
        <li>Evaluated: {{ $stats['evaluated'] }}</li>
        <li>Waiting for approval: {{ $stats['pending'] }}</li>
        <li>Applied in the last day: {{ $stats['applied'] }}</li>
        <li>Failed sources: {{ $stats['failed_sources'] }}</li>
    </ul>
</body>
</html>
