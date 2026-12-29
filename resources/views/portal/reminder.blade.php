<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Reminder — Elite Tech Precision Limited</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: system-ui, -apple-system, sans-serif; }
        .portal-card { max-width: 680px; margin: 40px auto; border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; overflow: hidden; box-shadow: 0 12px 32px rgba(15,23,42,0.08); }
    </style>
</head>
<body>
    <div class="container px-3">
        <div class="portal-card">
            <div class="p-4 text-center border-bottom" style="border-bottom-width:3px !important; border-color:#1e3a8a !important;">
                @if(file_exists(public_path('images/elite-logo.png')))
                    <img src="{{ asset('images/elite-logo.png') }}" alt="Elite Tech Precision Limited" style="max-height:64px;">
                @else
                    <h4 class="fw-bold text-primary mb-0">ELITE TECH PRECISION LIMITED</h4>
                @endif
            </div>

            <div class="p-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <div class="small text-uppercase fw-semibold text-warning mb-1">Secure Reminder Details</div>
                <h4 class="fw-bold mb-0">{{ $contract->contract_ref ?: 'Maintenance Contract' }}</h4>
                <div class="small opacity-75 mt-1">{{ $contract->customer_name }} @if($contract->site_name) · {{ $contract->site_name }} @endif</div>
            </div>

            <div class="p-4">
                @if(session('success'))
                    <div class="alert alert-success border-0 rounded-3 fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                    </div>
                @endif

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0 small">
                        <tbody>
                            <tr>
                                <th class="bg-light w-40">Customer</th>
                                <td>{{ $contract->customer_name ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Region / Area</th>
                                <td>{{ $contract->region?->name ?? $contract->area ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Site / Branch</th>
                                <td>{{ $contract->site_name ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Doors Covered</th>
                                <td>
                                    @if($contract->doors->isNotEmpty())
                                        {{ $contract->doors->pluck('door_name')->implode(', ') }}
                                    @else
                                        All site doors / as agreed
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light">Service Frequency</th>
                                <td>{{ $contract->frequency ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Next PPM Due</th>
                                <td class="fw-bold text-primary">{{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Contract Expiry</th>
                                <td>{{ optional($contract->expiry_date)->format('d M Y') ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if($latestResponse && $latestResponse->response !== 'awaiting')
                    @php
                        $lockedLabel = match($latestResponse->response) {
                            'approved' => 'Accepted PPM Schedule',
                            'declined' => 'Declined PPM Schedule',
                            'reschedule' => 'Requested Reschedule / Contact Service Department',
                            default => ucfirst($latestResponse->response),
                        };
                    @endphp
                    <div class="alert alert-secondary border rounded-3 mb-3">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-lock-fill text-primary me-1"></i>Response Already Recorded: {{ $lockedLabel }}
                        </div>
                        <div class="small text-muted">
                            Recorded on {{ optional($latestResponse->responded_on)->format('d M Y') }} {{ $latestResponse->response_time ? 'at ' . $latestResponse->response_time : '' }}.
                            This response is locked and cannot be changed online. For any changes, please contact our Service Department at <a href="mailto:info@elitedoors.ie">info@elitedoors.ie</a> or call <strong>045875406</strong>.
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('portal.reminder.respond', ['contract' => $contract->id]) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Optional Note / Preferred Time</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="e.g. Please arrive before 10:00 AM"></textarea>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" name="response" value="approved" class="btn btn-success flex-fill fw-semibold">
                                <i class="bi bi-check-lg me-1"></i>Accept PPM Schedule
                            </button>
                            <button type="submit" name="response" value="declined" class="btn btn-outline-danger flex-fill fw-semibold">
                                <i class="bi bi-x-lg me-1"></i>Decline PPM Schedule
                            </button>
                            <button type="submit" name="response" value="reschedule" class="btn btn-warning flex-fill fw-semibold">
                                <i class="bi bi-calendar-event me-1"></i>Request Reschedule or Contact Service Department
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="bg-light text-center py-3 border-top small text-muted">
                This secure link is unique to your reminder and requires no login. &middot; Elite Tech Precision Limited, Ireland
            </div>
        </div>
    </div>
</body>
</html>
