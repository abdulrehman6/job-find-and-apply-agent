<!DOCTYPE html>
<html>
<body style="font-family: Georgia, serif; color: #1c1917;">
    <h1 style="font-size: 20px;">A JobPilot run failed</h1>
    <p>Run #{{ $run->id }} stopped with this error:</p>
    <p>{{ $run->error }}</p>
    <p>Open Run logs in the dashboard for the batch that was in progress. You can run the command again; finished tasks are not repeated.</p>
</body>
</html>
