<!DOCTYPE html>
<html>
<body style="font-family: Georgia, serif; color: #1c1917;">
    <h1 style="font-size: 20px;">Ready to submit</h1>
    <p>{{ $listing->title }} at {{ $listing->company }}</p>
    <p><a href="{{ $listing->job_link }}">Open the application form</a></p>
    <p>JobPilot does not submit web forms. Copy the letter below, send it yourself, then mark the job as applied in the dashboard.</p>
    <p style="white-space: pre-wrap;">{{ $listing->score->cover_letter ?? '' }}</p>
</body>
</html>
