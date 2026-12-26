<x-app-layout>
@php
    $regions = \App\Models\Region::orderBy('name')->get();
    $customer->loadMissing([
        'primaryRegion',
        'customerSites.region',
        'customerSites.doors',
        'customerSites.contracts.doors',
    ]);
    $sites = $customer->customerSites;
@endphp

<style>
    .ce-wrap { max-width: 1140px; margin: 0 auto; }
    .ce-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: 16px;
        color: #fff;
        padding: 1.4rem 1.75rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
    }
    .ce-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
</style>

<div class="container-fluid py-3 ce-wrap">
    <div class="ce-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="small text-uppercase fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-pencil-square text-warning me-1"></i>Edit Customer
            </div>
            <h3 class="fw-bold mb-1">{{ $customer->name }}</h3>
            <p class="mb-0 small opacity-75">Update core customer details. Use Quick Add for sites, doors, contracts, or visits.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('quick-entry.create', ['customer_id' => $customer->id]) }}" class="btn btn-warning btn-sm fw-bold px-3 text-dark">
                <i class="bi bi-plus-circle-fill me-1"></i>Quick Add
            </a>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('customers.update', $customer) }}" method="POST" class="ce-card p-4">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Customer Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $customer->name) }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Region (Ireland County)</label>
                <select name="region" class="form-select">
                    <option value="">-- Select Region --</option>
                    @foreach($regions as $r)
                        <option value="{{ $r->name }}" @selected(old('region', $customer->primaryRegion?->name ?? $customer->region) === $r->name)>
                            {{ $r->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $customer->phone) }}" placeholder="e.g. +353 1 234 5678">
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}" placeholder="e.g. office@company.ie">
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Address</label>
                <input type="text" name="address" class="form-control" value="{{ old('address', $customer->address) }}" placeholder="Street address">
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category" class="form-select">
                    @foreach(\App\Models\Customer::CATEGORIES as $val => $label)
                        <option value="{{ $val }}" @selected(old('category', $customer->category) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    @foreach(\App\Models\Customer::STATUSES as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $customer->status) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-dark px-4 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </form>

    <!-- Manage Sites, Regions, Assets & PPM Schedules -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Sites, Assets & PPM Schedules</h5>
            <div class="small text-muted">Manage sites across different regions, their doors/assets, and PPM schedules for this customer.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addSiteModal">
                <i class="bi bi-plus-lg me-1"></i>Add Site / Region
            </button>
            <a href="{{ route('quick-entry.create', ['customer_id' => $customer->id]) }}" class="btn btn-warning btn-sm fw-bold text-dark">
                <i class="bi bi-lightning-fill me-1"></i>Quick Add (Site / Asset / PPM)
            </a>
        </div>
    </div>

    <div id="customerSitesContainer">
    @forelse($sites as $site)
        <div class="ce-card mb-3 overflow-hidden">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom bg-light">
                <div>
                    <div class="fw-bold text-dark">
                        <i class="bi bi-geo-alt text-primary me-1"></i>{{ $site->site_name }}
                        @if($site->region)
                            <span class="badge bg-primary-subtle text-primary ms-1">{{ $site->region->name }}</span>
                        @elseif($site->area)
                            <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $site->area }}</span>
                        @endif
                    </div>
                    <div class="small text-muted">{{ $site->address ?: 'No address recorded' }}</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2"
                        onclick="openAddDoorModal({{ $site->id }}, @js($site->site_name))">
                        <i class="bi bi-plus-lg me-1"></i>Add Asset
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                        onclick="openEditSiteModal({{ $site->id }}, @js($site->site_name), {{ $site->region_id ?: 'null' }}, @js($site->address ?? ''), @js($site->area ?? ''))">
                        <i class="bi bi-pencil me-1"></i>Edit Site
                    </button>
                    <form action="{{ route('sites.destroy', $site) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteSwal(event, this, 'Delete this site and its linked records?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                            <i class="bi bi-trash me-1"></i>Delete
                        </button>
                    </form>
                </div>
            </div>

            <div class="p-3">
                <!-- Assets / Doors -->
                <div class="small text-uppercase fw-bold text-muted mb-2" style="letter-spacing: 0.05em;">Doors / Assets ({{ $site->doors->count() }})</div>
                @if($site->doors->isNotEmpty())
                    <div class="row g-2 mb-3">
                        @foreach($site->doors as $door)
                            <div class="col-md-4">
                                <div class="border rounded-3 p-2 bg-light d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold small text-dark">{{ $door->door_name }}</div>
                                        <div class="small text-muted">{{ $door->location_details ?: 'No location' }}@if($door->door_type) · {{ $door->door_type }}@endif</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-1" title="Edit Asset"
                                            onclick="openEditDoorModal({{ $door->id }}, {{ $site->id }}, @js($door->door_name), @js($door->location_details ?? ''), @js($door->door_type ?? ''), @js($door->status ?? 'active'))">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('doors.destroy', $door) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteSwal(event, this, 'Delete this door/asset?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-1" title="Delete Asset">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="small text-muted mb-3">No assets/doors added for this site yet.</div>
                @endif

                <!-- Contracts & PPM -->
                <div class="small text-uppercase fw-bold text-muted mb-2" style="letter-spacing: 0.05em;">Contracts & PPM Schedules ({{ $site->contracts->count() }})</div>
                @if($site->contracts->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small">
                                    <th>Contract Ref</th>
                                    <th>PPM Frequency</th>
                                    <th>Next PPM Due</th>
                                    <th>Reminder Freq</th>
                                    <th>Doors Covered</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach($site->contracts as $contract)
                                    <tr>
                                        <td class="fw-semibold">{{ $contract->contract_ref }}</td>
                                        <td>{{ $contract->frequency ?: '—' }}</td>
                                        <td>{{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}</td>
                                        <td>
                                            @if(!empty($contract->mailing_frequency))
                                                <span class="badge bg-info-subtle text-info">{{ ucfirst($contract->mailing_frequency) }}</span>
                                            @else
                                                <span class="text-muted">Disabled</span>
                                            @endif
                                        </td>
                                        <td>{{ $contract->doors->count() }} door(s)</td>
                                        <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($contract->status ?? 'active') }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                                onclick="openEditContractModal({{ $contract->id }}, {{ $site->id }}, @js($contract->contract_ref), @js($contract->frequency ?? '6 Monthly'), @js(optional($contract->next_ppm_due)->format('Y-m-d\TH:i') ?? ''), {{ !empty($contract->mailing_frequency) ? 'true' : 'false' }}, @js($contract->mailing_frequency ?? 'monthly'), @js(optional($contract->next_email_due)->format('Y-m-d\TH:i') ?? ''), @js($contract->status ?? 'active'))">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <form action="{{ route('contracts.destroy', $contract) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteSwal(event, this, 'Delete this contract/PPM schedule?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="small text-muted">No contracts/PPM schedules recorded for this site yet.</div>
                @endif
            </div>
        </div>
    @empty
        <div class="ce-card p-4 text-center text-muted small">
            No sites added for this customer yet. Click <strong>Add Site / Region</strong> above to get started.
        </div>
    @endforelse
    </div>
</div>

<!-- Add Site Modal -->
<div class="modal fade" id="addSiteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('sites.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">
            <input type="hidden" name="status" value="active">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Site / Region</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Site Name <span class="text-danger">*</span></label>
                    <input type="text" name="site_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Region (County)</label>
                    <select name="region_id" class="form-select form-select-sm no-select2">
                        <option value="">-- Select Region --</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Area</label>
                    <input type="text" name="area" class="form-control form-control-sm" placeholder="Optional">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="address" class="form-control form-control-sm" placeholder="Street address">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Save Site</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Site Modal -->
<div class="modal fade" id="editSiteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editSiteForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">
            <input type="hidden" name="status" value="active">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Site</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Site Name <span class="text-danger">*</span></label>
                    <input type="text" name="site_name" id="es_site_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Region (County)</label>
                    <select name="region_id" id="es_region_id" class="form-select form-select-sm no-select2">
                        <option value="">-- Select Region --</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Area</label>
                    <input type="text" name="area" id="es_area" class="form-control form-control-sm">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="address" id="es_address" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Update Site</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Door/Asset Modal -->
<div class="modal fade" id="addDoorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('doors.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="customer_site_id" id="ad_site_id">
            <input type="hidden" name="status" value="active">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Asset / Door — <span id="ad_site_label" class="text-primary"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Asset / Door Name <span class="text-danger">*</span></label>
                    <input type="text" name="door_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Location Details</label>
                    <input type="text" name="location_details" class="form-control form-control-sm" placeholder="e.g. Main Entrance">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Door Type</label>
                    <input type="text" name="door_type" class="form-control form-control-sm" placeholder="e.g. Roller Shutter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm fw-bold">Save Asset</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Door/Asset Modal -->
<div class="modal fade" id="editDoorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editDoorForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="customer_site_id" id="ed_door_site_id">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Asset / Door</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Asset / Door Name <span class="text-danger">*</span></label>
                    <input type="text" name="door_name" id="ed_door_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Location Details</label>
                    <input type="text" name="location_details" id="ed_location" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Door Type</label>
                    <input type="text" name="door_type" id="ed_type" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" id="ed_status" class="form-select form-select-sm no-select2">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Update Asset</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Contract / PPM Schedule & Reminder Modal -->
<div class="modal fade" id="editContractModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editContractForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="site_id" id="ed_site_id">
            <input type="hidden" name="mailing_enabled_present" value="1">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit PPM Schedule & Reminders — <span id="ec_ref" class="text-primary"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">PPM Frequency</label>
                    <select name="frequency" id="ec_frequency" class="form-select form-select-sm no-select2">
                        <option value="3 Monthly">3 Monthly</option>
                        <option value="6 Monthly">6 Monthly</option>
                        <option value="Annual">Annual</option>
                        <option value="Custom Date">Custom Date</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Next PPM Due (Date & Time)</label>
                    <input type="datetime-local" name="next_ppm_due" id="ec_next_ppm_due" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Reminder Frequency</label>
                    <select name="mailing_frequency" id="ec_mailing_frequency" class="form-select form-select-sm no-select2" onchange="toggleCustomReminder('ec_mailing_frequency', 'ecCustomEmailDueWrap')">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                        <option value="custom">Custom Date</option>
                    </select>
                </div>
                <div class="col-md-6" id="ecCustomEmailDueWrap" style="display:none;">
                    <label class="form-label small fw-semibold">Custom Reminder Date & Time</label>
                    <input type="datetime-local" name="next_email_due" id="ec_next_email_due" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" id="ec_status" class="form-select form-select-sm no-select2">
                        <option value="active">Active</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="mailing_enabled" value="1" id="ec_mailing_enabled">
                        <label class="form-check-label small fw-semibold" for="ec_mailing_enabled">Enable Automated Reminders</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Update Schedule</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDeleteSwal(event, form, titleText) {
    event.preventDefault();
    const runDelete = () => ajaxSubmitForm(form, null, 'Deleted successfully!');
    if (typeof Swal === 'undefined') {
        if (confirm(titleText)) runDelete();
        return false;
    }
    Swal.fire({
        title: titleText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            runDelete();
        }
    });
    return false;
}

async function refreshSitesSection() {
    const res = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const fresh = doc.getElementById('customerSitesContainer');
    const current = document.getElementById('customerSitesContainer');
    if (fresh && current) {
        current.innerHTML = fresh.innerHTML;
    }
}

async function ajaxSubmitForm(form, modalEl, defaultMsg) {
    const submitBtn = form.querySelector('[type="submit"]');
    const origHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    }
    try {
        const res = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json, text/html'
            }
        });
        if (res.status === 422) {
            const data = await res.json().catch(() => ({}));
            const msg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Validation error');
            Swal.fire({ icon: 'error', title: 'Error', text: msg });
            return;
        }
        if (!res.ok) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Something went wrong. Please try again.' });
            return;
        }
        if (modalEl) {
            const inst = bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
        }
        await refreshSitesSection();
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: defaultMsg || 'Saved successfully!',
            showConfirmButton: false,
            timer: 2000
        });
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Network Error', text: e.message });
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ['addSiteModal', 'editSiteModal', 'addDoorModal', 'editDoorModal', 'editContractModal'].forEach((modalId) => {
        const modalEl = document.getElementById(modalId);
        if (!modalEl) return;
        const form = modalEl.querySelector('form');
        if (!form) return;
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            ajaxSubmitForm(form, modalEl, 'Saved successfully!');
        });
    });
});

function openEditSiteModal(id, name, regionId, address, area) {
    document.getElementById('editSiteForm').action = "{{ url('/sites') }}/" + id;
    document.getElementById('es_site_name').value = name || '';
    document.getElementById('es_region_id').value = regionId || '';
    document.getElementById('es_address').value = address || '';
    document.getElementById('es_area').value = area || '';
    new bootstrap.Modal(document.getElementById('editSiteModal')).show();
}

function openAddDoorModal(siteId, siteName) {
    document.getElementById('ad_site_id').value = siteId;
    document.getElementById('ad_site_label').textContent = siteName || '';
    new bootstrap.Modal(document.getElementById('addDoorModal')).show();
}

function openEditDoorModal(id, siteId, name, location, type, status) {
    document.getElementById('editDoorForm').action = "{{ url('/doors') }}/" + id;
    document.getElementById('ed_door_site_id').value = siteId;
    document.getElementById('ed_door_name').value = name || '';
    document.getElementById('ed_location').value = location || '';
    document.getElementById('ed_type').value = type || '';
    document.getElementById('ed_status').value = status || 'active';
    new bootstrap.Modal(document.getElementById('editDoorModal')).show();
}

function toggleCustomReminder(selectId, wrapId) {
    const sel = document.getElementById(selectId);
    const wrap = document.getElementById(wrapId);
    if (!sel || !wrap) return;
    wrap.style.display = sel.value === 'custom' ? 'block' : 'none';
}

function openEditContractModal(id, siteId, ref, frequency, nextPpmDue, mailingEnabled, mailingFrequency, nextEmailDue, status) {
    document.getElementById('editContractForm').action = "{{ url('/contracts') }}/" + id;
    document.getElementById('ed_site_id').value = siteId || '';
    document.getElementById('ec_ref').textContent = ref || '';
    document.getElementById('ec_frequency').value = frequency || '6 Monthly';
    document.getElementById('ec_next_ppm_due').value = nextPpmDue || '';
    document.getElementById('ec_mailing_enabled').checked = !!mailingEnabled;
    document.getElementById('ec_mailing_frequency').value = mailingFrequency || 'monthly';
    document.getElementById('ec_next_email_due').value = nextEmailDue || '';
    document.getElementById('ec_status').value = status || 'active';
    toggleCustomReminder('ec_mailing_frequency', 'ecCustomEmailDueWrap');
    new bootstrap.Modal(document.getElementById('editContractModal')).show();
}
</script>
</x-app-layout>
