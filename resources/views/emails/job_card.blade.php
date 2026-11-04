<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Job card {{ $job->code }}</title>
</head>
<body>
    <h1>Job card {{ $job->code }}</h1>
    <p>{{ $job->customer_name }}</p>
    <p>Appliance: {{ $job->appliance }}</p>
    <p>Serial number: {{ $job->serial_number ?: '—' }}</p>
    <p>Technician: {{ $job->technician ?: '—' }}</p>
    <p>Booked date: {{ \Illuminate\Support\Carbon::parse($job->booked_date)->toDateString() }}</p>
    <p>Priority: {{ $job->priority }}</p>
    <p>Status: {{ $job->status }}</p>
    <p>Fault reported: {{ $job->fault }}</p>

    <h2>Parts</h2>
    @forelse ($job->lines as $line)
        <p>{{ $line->product_code }} {{ $line->description }} — {{ $line->quantity }} at {{ $line->unit_price }}</p>
    @empty
        <p>No parts recorded.</p>
    @endforelse

    <h2>Labour</h2>
    @forelse ($job->labour as $line)
        <p>{{ $line->description }} — {{ $line->hours }} hours at {{ $line->rate }}</p>
    @empty
        <p>No labour recorded.</p>
    @endforelse
</body>
</html>
