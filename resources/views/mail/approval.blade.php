<!DOCTYPE html>
<html>
<body style="font-family: Georgia, serif; color: #1c1917;">
    <h1 style="font-size: 20px;">{{ $listing->title }} at {{ $listing->company }}</h1>
    <p>{{ $listing->location }} · {{ $listing->work_type }} · score {{ $listing->score->score ?? '—' }}</p>
    <p>{{ $listing->score->why ?? '' }}</p>
    <p><strong>Matched:</strong> {{ implode(', ', $listing->score->matched_skills ?? []) }}</p>
    <p><strong>Missing:</strong> {{ implode(', ', $listing->score->missing_skills ?? []) }}</p>
    <p><a href="{{ $listing->job_link }}">Open the job</a></p>
    <h2 style="font-size: 16px;">Cover letter</h2>
    <p style="white-space: pre-wrap;">{{ $listing->score->cover_letter ?? '' }}</p>
    <p>
        <a href="{{ $approveUrl }}" style="background:#9a3412;color:#fff;padding:10px 14px;text-decoration:none;">Approve</a>
        &nbsp;
        <a href="{{ $declineUrl }}" style="background:#44403c;color:#fff;padding:10px 14px;text-decoration:none;">Decline</a>
    </p>
    <p>The buttons open a confirmation page. Nothing is sent until you press the button on that page. The links expire in 48 hours.</p>
</body>
</html>
