<x-app-layout>
<style>
    .ef-wrap { max-width: 1240px; margin: 0 auto; }
    .ef-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: 16px;
        color: #fff;
        padding: 1.4rem 1.75rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
        animation: efFadeUp 0.35s ease;
    }
    .ef-stat {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        padding: 1rem 1.15rem;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        animation: efFadeUp 0.38s ease backwards;
    }
    .ef-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
    }
    .ef-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        animation: efFadeUp 0.42s ease backwards;
    }
    .ef-table thead th {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.85rem 1rem;
    }
    .ef-table tbody td {
        padding: 0.9rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .ef-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .ef-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .ef-pill {
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.3rem 0.7rem;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    @keyframes efFadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="container-fluid py-3 ef-wrap">
    <!-- Hero -->
    <div class="ef-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="text-uppercase small fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-calendar2-check-fill text-warning me-1"></i>Operations Hub
            </div>
            <h3 class="mb-1 fw-bold">Schedule & Reminders</h3>
            <p class="mb-0 small opacity-75">
                Every upcoming PPM, engineer visit, and pending customer response in one clean action list.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('quick-entry.create') }}" class="btn btn-light btn-sm fw-bold px-3">
                <i class="bi bi-plus-circle-fill text-primary me-1"></i>New Entry
            </a>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-people me-1"></i>Customers
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <ul class="mb-0 small d-inline-block">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ef-stat d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold">Upcoming / Active PPMs</div>
                    <div class="fs-3 fw-bold text-dark">{{ $contracts->count() }}</div>
                </div>
                <div class="rounded-3 bg-primary-subtle text-primary p-3">
                    <i class="bi bi-file-earmark-text-fill fs-4"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ef-stat d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold">Engineer Visits</div>
                    <div class="fs-3 fw-bold text-dark">{{ $services->count() }}</div>
                </div>
                <div class="rounded-3 bg-info-subtle text-info p-3">
                    <i class="bi bi-wrench-adjustable-circle-fill fs-4"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ef-stat d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold">Customer Responses</div>
                    <div class="fs-3 fw-bold text-dark">{{ $responses->count() }}</div>
                </div>
                <div class="rounded-3 bg-warning-subtle text-warning p-3">
                    <i class="bi bi-envelope-check-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="ef-card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Region</label>
                <select name="region_id" class="form-select form-select-sm">
                    <option value="">All Regions</option>
                    @foreach($regions as $region)
                        <option value="{{ $region->id }}" @selected($regionId == $region->id)>{{ $region->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Customer</label>
                <select name="customer_id" class="form-select form-select-sm">
                    <option value="">All Customers</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected($customerId == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">View Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="all" @selected($type === 'all')>All Items</option>
                    <option value="ppm" @selected($type === 'ppm')>PPM Due</option>
                    <option value="overdue" @selected($type === 'overdue')>Overdue PPM</option>
                    <option value="visit" @selected($type === 'visit')>Engineer Visits</option>
                    <option value="response" @selected($type === 'response')>Pending Responses</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark btn-sm flex-grow-1 fw-semibold" type="submit">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="{{ route('schedule.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <!-- Unified Table -->
    <div class="ef-card overflow-hidden">
        <div class="table-responsive">
            <table class="table ef-table mb-0">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Customer / Site</th>
                        <th>Reference</th>
                        <th>Due / Visit Date</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($contracts as $contract)
                        @php
                            $isOverdue = $contract->next_ppm_due && $contract->next_ppm_due->isPast();
                        @endphp
                        <tr>
                            <td>
                                <span class="ef-pill {{ $isOverdue ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }}">
                                    <i class="bi {{ $isOverdue ? 'bi-exclamation-circle-fill' : 'bi-file-earmark-text-fill' }}"></i>
                                    {{ $isOverdue ? 'Overdue PPM' : 'PPM / Contract' }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $contract->customer_name ?: '—' }}</div>
                                <div class="small text-muted">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $contract->site_name ?: 'No site' }}
                                    @if($contract->area) · {{ $contract->area }} @endif
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $contract->contract_ref ?: '—' }}</span>
                                @if($contract->doors && $contract->doors->count())
                                    <div class="small text-muted">{{ $contract->doors->count() }} door(s)</div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold {{ $isOverdue ? 'text-danger' : 'text-dark' }}">
                                    {{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="ef-pill bg-secondary-subtle text-secondary">
                                    {{ ucfirst($contract->status ?? 'active') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <form method="POST" action="{{ route('schedule.contract.toggle', $contract) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm rounded-pill px-2 {{ $contract->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="Toggle Active / Inactive">
                                            <i class="bi {{ $contract->status === 'active' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            {{ $contract->status === 'active' ? 'Set Inactive' : 'Set Active' }}
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-2"
                                        onclick="openScheduleEditModal({{ $contract->id }}, @js($contract->contract_ref), @js($contract->frequency ?? '6 Monthly'), @js(optional($contract->next_ppm_due)->format('Y-m-d\TH:i') ?? ''), {{ !empty($contract->mailing_frequency) ? 'true' : 'false' }}, @js($contract->mailing_frequency ?? 'monthly'), @js(optional($contract->next_email_due)->format('Y-m-d\TH:i') ?? ''), @js($contract->status ?? 'active'))"
                                        title="Edit PPM & Reminder Schedule">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-2"
                                        data-bs-toggle="modal" data-bs-target="#emailPreviewModal"
                                        data-ref="{{ $contract->contract_ref }}"
                                        data-customer="{{ $contract->customer_name }}"
                                        data-site="{{ $contract->site_name }}"
                                        data-due="{{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}"
                                        data-freq="{{ $contract->frequency ?: '—' }}"
                                        title="Preview Email Format">
                                        <i class="bi bi-envelope-open"></i>
                                    </button>
                                    @if($contract->customer_id)
                                        <a href="{{ route('customers.show', $contract->customer_id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                            Open <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($services as $service)
                        <tr>
                            <td>
                                <span class="ef-pill bg-info-subtle text-info">
                                    <i class="bi bi-wrench-adjustable-circle-fill"></i>Engineer Visit
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $service->customer_name ?: '—' }}</div>
                                <div class="small text-muted">
                                    <i class="bi bi-person-badge me-1"></i>{{ $service->engineer_name ?: 'Unassigned' }}
                                    @if($service->site_installation) · {{ $service->site_installation }} @endif
                                </div>
                            </td>
                            <td class="fw-semibold">{{ $service->job_ref ?: '—' }}</td>
                            <td class="fw-semibold">{{ optional($service->visit_date)->format('d M Y') ?? '—' }}</td>
                            <td>
                                <span class="ef-pill bg-secondary-subtle text-secondary">
                                    {{ ucfirst($service->status ?? 'scheduled') }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($service->customer_id)
                                    <a href="{{ route('customers.show', $service->customer_id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                        Open Record <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @foreach($responses as $resp)
                        <tr>
                            <td>
                                <span class="ef-pill bg-warning-subtle text-warning-emphasis">
                                    <i class="bi bi-envelope-check-fill"></i>Response
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $resp->customer_name ?: '—' }}</div>
                                <div class="small text-muted">{{ $resp->site_name ?: '—' }}</div>
                            </td>
                            <td class="fw-semibold">{{ $resp->contract_ref ?: $resp->job_ref ?: '—' }}</td>
                            <td class="fw-semibold">{{ optional($resp->ppm_due)->format('d M Y') ?? optional($resp->responded_on)->format('d M Y') ?? '—' }}</td>
                            <td>
                                <span class="ef-pill bg-warning-subtle text-warning-emphasis">
                                    {{ ucfirst($resp->response) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($resp->customer_id)
                                    <a href="{{ route('customers.show', $resp->customer_id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                        Open Record <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($contracts->isEmpty() && $services->isEmpty() && $responses->isEmpty())
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-calendar-x text-muted fs-1 d-block mb-2"></i>
                                <div class="fw-semibold text-dark">No schedule items found</div>
                                <div class="small text-muted mb-3">Try resetting filters or create a new entry.</div>
                                <a href="{{ route('quick-entry.create') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                                    <i class="bi bi-plus-lg me-1"></i>New Entry
                                </a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Schedule & Reminder Modal -->
<div class="modal fade" id="scheduleEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="scheduleEditForm" method="POST" class="modal-content border-0 shadow-lg" style="border-radius:14px;">
            @csrf
            @method('PUT')
            <input type="hidden" name="mailing_enabled_present" value="1">
            <div class="modal-header bg-dark text-white border-0">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Schedule — <span id="seRef"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">PPM Frequency</label>
                    <select name="frequency" id="seFreq" class="form-select form-select-sm no-select2">
                        <option value="3 Monthly">3 Monthly</option>
                        <option value="6 Monthly">6 Monthly</option>
                        <option value="Annual">Annual</option>
                        <option value="Custom Date">Custom Date</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Next PPM Due (Date & Time)</label>
                    <input type="datetime-local" name="next_ppm_due" id="seDue" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Reminder Frequency</label>
                    <select name="mailing_frequency" id="seMailingFreq" class="form-select form-select-sm no-select2" onchange="toggleCustomReminder('seMailingFreq', 'seCustomEmailDueWrap')">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                        <option value="custom">Custom Date</option>
                    </select>
                </div>
                <div class="col-md-6" id="seCustomEmailDueWrap" style="display:none;">
                    <label class="form-label small fw-semibold">Custom Reminder Date & Time</label>
                    <input type="datetime-local" name="next_email_due" id="seNextEmailDue" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" id="seStatus" class="form-select form-select-sm no-select2">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="mailing_enabled" value="1" id="seMailingEnabled">
                        <label class="form-check-label small fw-semibold" for="seMailingEnabled">Enable Automated Reminders</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Email Format Preview Modal -->
<div class="modal fade" id="emailPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header bg-dark text-white border-0">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-envelope-paper-fill text-warning me-2"></i>Reminder Email Format Preview</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="bg-white rounded-3 border overflow-hidden">
                    <div class="p-3 text-center border-bottom" style="border-bottom-width:3px !important;border-color:#1e3a8a !important;">
                        <img src="{{ asset('images/elite-logo.png') }}" alt="Elite Tech Precision Limited" style="max-height:54px;">
                    </div>
                    <div class="p-3 text-white" style="background:#0f172a;">
                        <div class="small text-warning text-uppercase fw-bold">PPM Reminder</div>
                        <div class="fs-5 fw-bold" id="epTitle">Contract</div>
                    </div>
                    <div class="p-3">
                        <p class="small text-muted mb-3">This is a friendly reminder regarding the planned preventative maintenance (PPM) schedule for your site.</p>
                        <table class="table table-sm table-bordered small mb-0">
                            <tr><th class="bg-light w-40">Customer</th><td id="epCustomer">—</td></tr>
                            <tr><th class="bg-light">Site / Branch</th><td id="epSite">—</td></tr>
                            <tr><th class="bg-light">Contract Ref</th><td id="epRef">—</td></tr>
                            <tr><th class="bg-light">Frequency</th><td id="epFreq">—</td></tr>
                            <tr><th class="bg-light">Next PPM Due</th><td id="epDue" class="fw-bold text-primary">—</td></tr>
                        </table>
                    </div>
                    <div class="bg-light text-center py-2 border-top small text-muted">
                        PMP APP &middot; Elite Tech Precision Limited &middot; Ireland
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('emailPreviewModal')?.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    if (!btn) return;
    document.getElementById('epTitle').textContent = 'Contract ' + (btn.getAttribute('data-ref') || '');
    document.getElementById('epCustomer').textContent = btn.getAttribute('data-customer') || '—';
    document.getElementById('epSite').textContent = btn.getAttribute('data-site') || '—';
    document.getElementById('epRef').textContent = btn.getAttribute('data-ref') || '—';
    document.getElementById('epFreq').textContent = btn.getAttribute('data-freq') || '—';
    document.getElementById('epDue').textContent = btn.getAttribute('data-due') || '—';
});
</script>
<script>
function toggleCustomReminder(selectId, wrapId) {
    const sel = document.getElementById(selectId);
    const wrap = document.getElementById(wrapId);
    if (!sel || !wrap) return;
    wrap.style.display = sel.value === 'custom' ? 'block' : 'none';
}

function openScheduleEditModal(id, ref, freq, due, mailingEnabled, mailingFreq, nextEmailDue, status) {
    document.getElementById('scheduleEditForm').action = "{{ url('/contracts') }}/" + id;
    document.getElementById('seRef').textContent = ref || '';
    document.getElementById('seFreq').value = freq || '6 Monthly';
    document.getElementById('seDue').value = due || '';
    document.getElementById('seMailingEnabled').checked = !!mailingEnabled;
    document.getElementById('seMailingFreq').value = mailingFreq || 'monthly';
    document.getElementById('seNextEmailDue').value = nextEmailDue || '';
    document.getElementById('seStatus').value = status || 'active';
    toggleCustomReminder('seMailingFreq', 'seCustomEmailDueWrap');
    new bootstrap.Modal(document.getElementById('scheduleEditModal')).show();
}
</script>
</x-app-layout>
