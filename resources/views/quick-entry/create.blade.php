<x-app-layout>
<style>
    .qe-wrap {
        max-width: 1180px;
        margin: 0 auto;
    }
    .qe-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: 16px;
        color: #fff;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
        animation: qeFadeUp 0.35s ease;
    }
    .qe-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        animation: qeFadeUp 0.4s ease backwards;
    }
    .qe-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
    }
    .qe-step-badge {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 0.5rem;
    }
    .qe-inline-toggle {
        font-size: 0.78rem;
        font-weight: 600;
        color: #1d4ed8;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 999px;
        padding: 0.2rem 0.65rem;
        transition: all 0.2s ease;
    }
    .qe-inline-toggle:hover {
        background: #1d4ed8;
        color: #fff;
        border-color: #1d4ed8;
    }
    .qe-inline-toggle.active {
        background: #0f172a;
        color: #fff;
        border-color: #0f172a;
    }
    .qe-inline-box {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 0.75rem;
        animation: qeSlideDown 0.22s ease;
    }
    .qe-action-tab {
        flex: 1;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .qe-action-tab:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }
    .btn-check:checked + .qe-action-tab {
        background: #0f172a;
        color: #fff;
        border-color: #0f172a;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.16);
        transform: translateY(-1px);
    }
    .qe-door-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.65rem;
        animation: qeSlideDown 0.2s ease;
    }
    .qe-existing-door {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.6rem 0.75rem;
        background: #fff;
        transition: all 0.18s ease;
        cursor: pointer;
    }
    .qe-existing-door:hover {
        border-color: #3b82f6;
        background: #eff6ff;
    }
    .qe-sticky-bar {
        position: sticky;
        bottom: 14px;
        z-index: 20;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        padding: 0.9rem 1.25rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        animation: qeFadeUp 0.35s ease;
    }
    .qe-save-btn {
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        border: none;
        border-radius: 10px;
        color: #fff;
        font-weight: 700;
        padding: 0.65rem 1.6rem;
        box-shadow: 0 6px 18px rgba(22, 163, 74, 0.28);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .qe-save-btn:hover {
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 10px 24px rgba(22, 163, 74, 0.35);
    }
    .qe-summary-pill {
        background: #f1f5f9;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 999px;
        padding: 0.25rem 0.7rem;
    }
    @keyframes qeFadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes qeSlideDown {
        from { opacity: 0; transform: translateY(-6px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="container-fluid py-3 qe-wrap">
    <!-- Hero Header -->
    <div class="qe-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="text-uppercase small fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-lightning-charge-fill text-warning me-1"></i>PMP APP Workspace
            </div>
            <h3 class="mb-1 fw-bold">New Entry & Quick Dispatch</h3>
            <p class="mb-0 small opacity-75">
                Pick existing details or add new ones right here — no switching pages. One click saves everything cleanly.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('customers.index') }}" class="btn btn-light btn-sm fw-semibold px-3">
                <i class="bi bi-people me-1"></i>Customers
            </a>
            <a href="{{ route('schedule.index') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-calendar-check me-1"></i>Schedule
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following:</div>
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('quick-entry.store') }}" method="POST" id="quickEntryForm">
        @csrf

        <!-- Row 1: Region / Customer / Site -->
        <div class="row g-3 mb-3">
            <!-- Step 1: Region -->
            <div class="col-lg-4">
                <div class="qe-card h-100 p-3" style="animation-delay: 0.03s;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold text-dark d-flex align-items-center">
                            <span class="qe-step-badge">1</span>Region
                        </div>
                        <button type="button" class="qe-inline-toggle" id="toggleNewRegion">
                            <i class="bi bi-plus-lg me-1"></i>Add New
                        </button>
                    </div>
                    <p class="text-muted small mb-2">Choose the county or service region.</p>
                    <select name="region_id" id="region_id" class="form-select">
                        <option value="">-- Select Region --</option>
                        @foreach($regions as $region)
                            <option value="{{ $region->id }}" @selected(old('region_id') == $region->id)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                    <div id="newRegionBox" class="qe-inline-box mt-2 d-none">
                        <label class="form-label small fw-semibold mb-1 text-primary">New Region Name</label>
                        <input type="text" name="new_region_name" id="new_region_name" class="form-control form-control-sm" placeholder="e.g. Dublin North">
                    </div>
                </div>
            </div>

            <!-- Step 2: Customer -->
            <div class="col-lg-4">
                <div class="qe-card h-100 p-3" style="animation-delay: 0.07s;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold text-dark d-flex align-items-center">
                            <span class="qe-step-badge">2</span>Customer
                        </div>
                        <button type="button" class="qe-inline-toggle" id="toggleNewCustomer">
                            <i class="bi bi-plus-lg me-1"></i>New Customer
                        </button>
                    </div>
                    <p class="text-muted small mb-2">Select a client or create one inline.</p>
                    <select name="customer_id" id="customer_id" class="form-select">
                        <option value="">-- Select Customer --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" data-region="{{ $customer->primary_region_id }}"
                                @selected(old('customer_id', $selectedCustomerId) == $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                    <div id="newCustomerBox" class="qe-inline-box mt-2 d-none">
                        <label class="form-label small fw-semibold mb-1 text-primary">New Customer Details</label>
                        <input type="text" name="new_customer_name" id="new_customer_name" class="form-control form-control-sm mb-2" placeholder="Company / Customer Name *">
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="text" name="new_customer_phone" class="form-control form-control-sm" placeholder="Phone">
                            </div>
                            <div class="col-6">
                                <input type="email" name="new_customer_email" class="form-control form-control-sm" placeholder="Email">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3: Site -->
            <div class="col-lg-4">
                <div class="qe-card h-100 p-3" style="animation-delay: 0.11s;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold text-dark d-flex align-items-center">
                            <span class="qe-step-badge">3</span>Site / Branch
                        </div>
                        <button type="button" class="qe-inline-toggle" id="toggleNewSite">
                            <i class="bi bi-plus-lg me-1"></i>New Site
                        </button>
                    </div>
                    <p class="text-muted small mb-2">Shop, warehouse, or branch location.</p>
                    <select name="site_id" id="site_id" class="form-select">
                        <option value="">-- Select Site --</option>
                    </select>
                    <div id="customerSitesPreview" class="mt-2 d-flex flex-column gap-1"></div>
                    <div id="newSiteBox" class="qe-inline-box mt-2 d-none">
                        <label class="form-label small fw-semibold mb-1 text-primary">New Site Details</label>
                        <input type="text" name="new_site_name" id="new_site_name" class="form-control form-control-sm mb-2" placeholder="Site / Branch Name *">
                        <div class="row g-2 mb-2">
                            <div class="col-5">
                                <input type="text" name="new_site_area" class="form-control form-control-sm" placeholder="Area / Town">
                            </div>
                            <div class="col-7">
                                <input type="text" name="new_site_address" class="form-control form-control-sm" placeholder="Street Address">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="text" name="new_site_contact_person" class="form-control form-control-sm" placeholder="Contact Person">
                            </div>
                            <div class="col-6">
                                <input type="text" name="new_site_contact_number" class="form-control form-control-sm" placeholder="Contact Phone">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Doors -->
        <div class="qe-card p-3 mb-3" style="animation-delay: 0.14s;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <div class="fw-bold text-dark d-flex align-items-center">
                        <span class="qe-step-badge">4</span>Doors / Assets at This Site
                    </div>
                    <small class="text-muted">Tick existing doors or add new ones in seconds.</small>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3" id="addDoorRow">
                    <i class="bi bi-plus-circle me-1"></i>Add Another Door
                </button>
            </div>

            <div id="existingDoorsList" class="row g-2 mb-2"></div>

            <div id="newDoorsContainer">
                <div class="qe-door-row mb-2 door-row">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <input type="text" name="new_doors[0][door_name]" class="form-control form-control-sm" placeholder="Door Name (e.g. Main Entrance)">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="new_doors[0][location_details]" class="form-control form-control-sm" placeholder="Location (e.g. Front Lobby / Loading Bay)">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="new_doors[0][door_type]" class="form-control form-control-sm" placeholder="Type (e.g. Roller Shutter)">
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-outline-danger btn-sm w-100 remove-door-row" title="Remove row">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: What to Create -->
        <div class="qe-card p-3 mb-4" style="animation-delay: 0.18s;">
            <div class="fw-bold text-dark d-flex align-items-center mb-1">
                <span class="qe-step-badge">5</span>What do you want to create?
            </div>
            <p class="text-muted small mb-3">Choose one action — only the needed fields will appear.</p>

            <div class="d-flex flex-column flex-md-row gap-2 mb-3">
                <input type="radio" class="btn-check" name="action_type" id="action_contract" value="contract" checked>
                <label class="qe-action-tab" for="action_contract">
                    <i class="bi bi-file-earmark-text-fill"></i>Contract & PPM
                </label>

                <input type="radio" class="btn-check" name="action_type" id="action_service" value="service">
                <label class="qe-action-tab" for="action_service">
                    <i class="bi bi-wrench-adjustable-circle-fill"></i>Engineer Visit / Service
                </label>

                <input type="radio" class="btn-check" name="action_type" id="action_response" value="response">
                <label class="qe-action-tab" for="action_response">
                    <i class="bi bi-envelope-check-fill"></i>Customer Response
                </label>
            </div>

            <!-- Contract Fields -->
            <div id="contractFields" class="row g-3 p-2 bg-light rounded-3 border">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Contract Ref</label>
                    <input type="text" name="contract_ref" class="form-control form-control-sm" placeholder="Auto-generated if blank">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">PPM / Service Frequency</label>
                    <select name="frequency" id="qe_frequency" class="form-select form-select-sm no-select2">
                        <option value="3 Monthly">3 Monthly</option>
                        <option value="6 Monthly" selected>6 Monthly</option>
                        <option value="Annual">Annual</option>
                        <option value="Custom Date">Custom Date</option>
                    </select>
                    <input type="datetime-local" name="custom_ppm_date" id="qe_custom_ppm_date" class="form-control form-control-sm mt-2 d-none" title="Select Custom PPM Date & Time">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Next PPM Due <span class="text-muted fw-normal">(change next PPM only / auto if blank)</span></label>
                    <input type="datetime-local" name="next_ppm_due" class="form-control form-control-sm">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" name="mailing_enabled" value="1" id="mailing_enabled" checked>
                        <label class="form-check-label small fw-semibold" for="mailing_enabled">Enable Automated Reminders</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Reminder Frequency</label>
                    <select name="mailing_frequency" id="qe_mailing_frequency" class="form-select form-select-sm no-select2">
                        <option value="monthly" selected>Monthly</option>
                        <option value="weekly">Weekly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                        <option value="daily">Daily</option>
                        <option value="custom">Custom Date</option>
                    </select>
                    <input type="datetime-local" name="custom_reminder_date" id="qe_custom_reminder_date" class="form-control form-control-sm mt-2 d-none" title="Select Custom Reminder Date & Time">
                </div>
            </div>

            <!-- Service Fields -->
            <div id="serviceFields" class="row g-3 p-2 bg-light rounded-3 border d-none">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Job Ref</label>
                    <input type="text" name="job_ref" class="form-control form-control-sm" placeholder="Auto-generated if blank">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Service Type</label>
                    <select name="service_type" class="form-select form-select-sm">
                        <option value="PPM">PPM</option>
                        <option value="Repair">Repair</option>
                        <option value="Installation">Installation</option>
                        <option value="Service Call">Service Call</option>
                        <option value="Inspection">Inspection</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Assign Engineer</label>
                    <select name="engineer_id" class="form-select form-select-sm">
                        <option value="">-- Select Engineer --</option>
                        @foreach($engineers as $eng)
                            <option value="{{ $eng->id }}">{{ $eng->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Visit Date</label>
                    <input type="date" name="visit_date" class="form-control form-control-sm">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Job Details</label>
                    <textarea name="job_details" class="form-control form-control-sm" rows="2" placeholder="Describe what needs to be done..."></textarea>
                </div>
            </div>

            <!-- Response Fields -->
            <div id="responseFields" class="row g-3 p-2 bg-light rounded-3 border d-none">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Response Status</label>
                    <select name="response_status" class="form-select form-select-sm">
                        <option value="awaiting">Awaiting</option>
                        <option value="approved">Approved</option>
                        <option value="reschedule">Reschedule</option>
                        <option value="declined">Declined</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Date</label>
                    <input type="date" name="responded_on" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Time</label>
                    <input type="text" name="response_time" class="form-control form-control-sm" placeholder="e.g. 10:30 AM">
                </div>
            </div>

            <div class="mt-3">
                <label class="form-label small fw-semibold">Notes <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Any extra instructions for the office or engineer..."></textarea>
            </div>
        </div>

        <!-- Sticky Live Summary & Save Bar -->
        <div class="qe-sticky-bar d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-semibold text-muted me-1">Ready to save:</span>
                <span class="qe-summary-pill" id="sumRegion">Region: Not selected</span>
                <span class="qe-summary-pill" id="sumCustomer">Customer: Not selected</span>
                <span class="qe-summary-pill" id="sumSite">Site: Not selected</span>
                <span class="qe-summary-pill bg-primary-subtle text-primary" id="sumAction">Action: Contract & PPM</span>
            </div>
            <button type="submit" class="qe-save-btn">
                <i class="bi bi-check2-circle me-1"></i>Save Everything
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = (btnId, boxId) => {
        const btn = document.getElementById(btnId);
        const box = document.getElementById(boxId);
        btn?.addEventListener('click', () => {
            box.classList.toggle('d-none');
            btn.classList.toggle('active');
            // Toggle Custom Date inputs for PPM Frequency & Reminder Frequency
    const qeFreq = document.getElementById('qe_frequency');
    const qeCustomPpm = document.getElementById('qe_custom_ppm_date');
    if (qeFreq && qeCustomPpm) {
        const togglePpm = () => qeCustomPpm.classList.toggle('d-none', qeFreq.value !== 'Custom Date');
        qeFreq.addEventListener('change', togglePpm);
        togglePpm();
    }
    const qeMailingFreq = document.getElementById('qe_mailing_frequency');
    const qeCustomRem = document.getElementById('qe_custom_reminder_date');
    if (qeMailingFreq && qeCustomRem) {
        const toggleRem = () => qeCustomRem.classList.toggle('d-none', qeMailingFreq.value !== 'custom');
        qeMailingFreq.addEventListener('change', toggleRem);
        toggleRem();
    }

    updateSummary();
        });
    };
    toggle('toggleNewRegion', 'newRegionBox');
    toggle('toggleNewCustomer', 'newCustomerBox');
    toggle('toggleNewSite', 'newSiteBox');

    const updateActionFields = () => {
        const val = document.querySelector('input[name="action_type"]:checked')?.value;
        document.getElementById('contractFields').classList.toggle('d-none', val !== 'contract');
        document.getElementById('serviceFields').classList.toggle('d-none', val !== 'service');
        document.getElementById('responseFields').classList.toggle('d-none', val !== 'response');
        // Toggle Custom Date inputs for PPM Frequency & Reminder Frequency
    const qeFreq = document.getElementById('qe_frequency');
    const qeCustomPpm = document.getElementById('qe_custom_ppm_date');
    if (qeFreq && qeCustomPpm) {
        const togglePpm = () => qeCustomPpm.classList.toggle('d-none', qeFreq.value !== 'Custom Date');
        qeFreq.addEventListener('change', togglePpm);
        togglePpm();
    }
    const qeMailingFreq = document.getElementById('qe_mailing_frequency');
    const qeCustomRem = document.getElementById('qe_custom_reminder_date');
    if (qeMailingFreq && qeCustomRem) {
        const toggleRem = () => qeCustomRem.classList.toggle('d-none', qeMailingFreq.value !== 'custom');
        qeMailingFreq.addEventListener('change', toggleRem);
        toggleRem();
    }

    updateSummary();
    };
    document.querySelectorAll('input[name="action_type"]').forEach(r => r.addEventListener('change', updateActionFields));

    // Live Summary pills
    const updateSummary = () => {
        const regSelect = document.getElementById('region_id');
        const newReg = document.getElementById('new_region_name')?.value.trim();
        document.getElementById('sumRegion').textContent = 'Region: ' + (newReg || regSelect.options[regSelect.selectedIndex]?.text || 'Not selected').replace('-- Select Region --', 'Not selected');

        const custSelect = document.getElementById('customer_id');
        const newCust = document.getElementById('new_customer_name')?.value.trim();
        document.getElementById('sumCustomer').textContent = 'Customer: ' + (newCust || custSelect.options[custSelect.selectedIndex]?.text || 'Not selected').replace('-- Select Customer --', 'Not selected');

        const siteSelect = document.getElementById('site_id');
        const newSite = document.getElementById('new_site_name')?.value.trim();
        document.getElementById('sumSite').textContent = 'Site: ' + (newSite || siteSelect.options[siteSelect.selectedIndex]?.text || 'Not selected').replace('-- Select Site --', 'Not selected');

        const actionVal = document.querySelector('input[name="action_type"]:checked')?.value;
        const labels = { contract: 'Contract & PPM', service: 'Engineer Visit', response: 'Customer Response' };
        document.getElementById('sumAction').textContent = 'Action: ' + (labels[actionVal] || 'Contract & PPM');
    };

    ['region_id', 'new_region_name', 'customer_id', 'new_customer_name', 'site_id', 'new_site_name'].forEach(id => {
        const el = document.getElementById(id);
        el?.addEventListener('change', updateSummary);
        el?.addEventListener('input', updateSummary);
    });

    // Door repeater rows
    let doorIdx = 1;
    document.getElementById('addDoorRow').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'qe-door-row mb-2 door-row';
        row.innerHTML = `
            <div class="row g-2 align-items-center">
                <div class="col-md-4"><input type="text" name="new_doors[${doorIdx}][door_name]" class="form-control form-control-sm" placeholder="Door Name"></div>
                <div class="col-md-4"><input type="text" name="new_doors[${doorIdx}][location_details]" class="form-control form-control-sm" placeholder="Location"></div>
                <div class="col-md-3"><input type="text" name="new_doors[${doorIdx}][door_type]" class="form-control form-control-sm" placeholder="Type"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-outline-danger btn-sm w-100 remove-door-row" title="Remove row"><i class="bi bi-trash"></i></button></div>
            </div>
        `;
        document.getElementById('newDoorsContainer').appendChild(row);
        doorIdx++;
    });
    document.getElementById('newDoorsContainer').addEventListener('click', e => {
        const btn = e.target.closest('.remove-door-row');
        if (btn) btn.closest('.door-row').remove();
    });

    // Cascading Customer -> Sites -> Doors
    const customerSelect = document.getElementById('customer_id');
    const siteSelect = document.getElementById('site_id');
    const sitesPreview = document.getElementById('customerSitesPreview');
    const doorsList = document.getElementById('existingDoorsList');

    customerSelect.addEventListener('change', async () => {
        siteSelect.innerHTML = '<option value="">Loading sites...</option>';
        sitesPreview.innerHTML = '';
        doorsList.innerHTML = '';
        updateSummary();
        if (!customerSelect.value) {
            siteSelect.innerHTML = '<option value="">-- Select Site --</option>';
            return;
        }
        const res = await fetch(`/api/customers/${customerSelect.value}/sites`);
        const sites = await res.json();
        siteSelect.innerHTML = '<option value="">-- Select Site --</option>';
        sites.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.site_name + (s.area ? ` (${s.area})` : '');
            siteSelect.appendChild(opt);

            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-center border rounded-2 px-2 py-1 bg-light small';
            row.innerHTML = `
                <button type="button" class="btn btn-link btn-sm p-0 text-start text-decoration-none fw-semibold text-dark flex-grow-1 select-site-pill" data-id="${s.id}">
                    <i class="bi bi-geo-alt text-primary me-1"></i>${s.site_name}${s.area ? ` <span class="text-muted fw-normal">(${s.area})</span>` : ''}
                </button>
                <span class="d-flex gap-1">
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-1 edit-site-pill" data-id="${s.id}" title="Edit Site"><i class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 delete-site-pill" data-id="${s.id}" title="Delete Site"><i class="bi bi-trash"></i></button>
                </span>`;
            row.querySelector('.select-site-pill').addEventListener('click', () => {
                siteSelect.value = String(s.id);
                siteSelect.dispatchEvent(new Event('change'));
            });
            row.querySelector('.edit-site-pill').addEventListener('click', async () => {
                const { value: formValues } = await Swal.fire({
                    title: 'Edit Site',
                    html: `
                        <input id="sw_site_name" class="swal2-input" placeholder="Site Name" value="${(s.site_name || '').replace(/"/g, '&quot;')}">
                        <input id="sw_site_address" class="swal2-input" placeholder="Address (optional)" value="${(s.address || '').replace(/"/g, '&quot;')}">
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: 'Save',
                    preConfirm: () => {
                        const name = document.getElementById('sw_site_name').value.trim();
                        if (!name) { Swal.showValidationMessage('Site name is required'); return false; }
                        return { name, address: document.getElementById('sw_site_address').value.trim() };
                    }
                });
                if (!formValues) return;
                const fd = new FormData();
                fd.append('_token', '{{ csrf_token() }}');
                fd.append('_method', 'PUT');
                fd.append('customer_id', customerSelect.value);
                if (s.region_id) fd.append('region_id', s.region_id);
                fd.append('site_name', formValues.name);
                fd.append('address', formValues.address);
                fd.append('status', s.status || 'active');
                const updRes = await fetch(`/sites/${s.id}`, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (updRes.ok) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Site updated!', showConfirmButton: false, timer: 1800 });
                    customerSelect.dispatchEvent(new Event('change'));
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Could not update site.' });
                }
            });
            row.querySelector('.delete-site-pill').addEventListener('click', async () => {
                const ok = typeof Swal !== 'undefined'
                    ? (await Swal.fire({ title: 'Delete this site?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, Delete' })).isConfirmed
                    : confirm('Delete this site?');
                if (!ok) return;
                const fd = new FormData();
                fd.append('_token', '{{ csrf_token() }}');
                fd.append('_method', 'DELETE');
                const delRes = await fetch(`/sites/${s.id}`, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (delRes.ok) {
                    customerSelect.dispatchEvent(new Event('change'));
                }
            });
            sitesPreview.appendChild(row);
        });
    });

    siteSelect.addEventListener('change', async () => {
        doorsList.innerHTML = '';
        updateSummary();
        if (!siteSelect.value) return;
        const res = await fetch(`/api/sites/${siteSelect.value}/doors`);
        const doors = await res.json();
        doors.forEach(d => {
            const col = document.createElement('div');
            col.className = 'col-md-4';
            col.innerHTML = `<label class="qe-existing-door d-flex align-items-center gap-2 w-100 mb-0">
                <input class="form-check-input m-0" type="checkbox" name="door_ids[]" value="${d.id}" id="door_${d.id}">
                <span class="small fw-semibold">${d.door_name}</span>
                ${d.location_details ? `<span class="small text-muted">· ${d.location_details}</span>` : ''}
            </label>`;
            doorsList.appendChild(col);
        });
    });

    // Pre-select Region & load Sites if customer_id is passed in URL
    const initialCustomerId = @json($selectedCustomerId);
    if (initialCustomerId) {
        customerSelect.value = String(initialCustomerId);
        const selectedOpt = customerSelect.options[customerSelect.selectedIndex];
        const custRegionId = selectedOpt?.getAttribute('data-region');
        if (custRegionId) {
            const regEl = document.getElementById('region_id');
            regEl.value = String(custRegionId);
            if (typeof $ !== 'undefined' && $(regEl).hasClass('select2-hidden-accessible')) {
                $(regEl).trigger('change');
            }
        }
        if (typeof $ !== 'undefined' && $(customerSelect).hasClass('select2-hidden-accessible')) {
            $(customerSelect).trigger('change');
        } else {
            customerSelect.dispatchEvent(new Event('change'));
        }
    }

    // Toggle Custom Date inputs for PPM Frequency & Reminder Frequency
    const qeFreq = document.getElementById('qe_frequency');
    const qeCustomPpm = document.getElementById('qe_custom_ppm_date');
    if (qeFreq && qeCustomPpm) {
        const togglePpm = () => qeCustomPpm.classList.toggle('d-none', qeFreq.value !== 'Custom Date');
        qeFreq.addEventListener('change', togglePpm);
        togglePpm();
    }
    const qeMailingFreq = document.getElementById('qe_mailing_frequency');
    const qeCustomRem = document.getElementById('qe_custom_reminder_date');
    if (qeMailingFreq && qeCustomRem) {
        const toggleRem = () => qeCustomRem.classList.toggle('d-none', qeMailingFreq.value !== 'custom');
        qeMailingFreq.addEventListener('change', toggleRem);
        toggleRem();
    }

    updateSummary();
});
</script>
</x-app-layout>
