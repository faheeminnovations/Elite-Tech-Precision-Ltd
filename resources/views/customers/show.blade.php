<x-app-layout>
@php
    $customer->loadMissing([
        'primaryRegion',
        'customerSites.region',
        'customerSites.doors',
        'customerSites.contracts.doors',
        'customerSites.services.engineer',
        'customerSites.responses.contract',
        'contracts',
        'services',
        'responses.contract',
        'ppmReports.site',
        'ppmReports.contract',
        'ppmReports.attachments',
    ]);
    $sites = $customer->customerSites;
    $totalDoors = $sites->sum(fn ($s) => $s->doors->count());
    $totalContracts = $customer->contracts->count();
    $totalServices = $customer->services->count();
    $pendingResponses = $customer->responses
        ->filter(fn ($r) => $r->response === 'awaiting' && (! $r->contract_id || ($r->contract && ! $r->contract->trashed())))
        ->count();
    $ppmReports = $customer->ppmReports;
    $ppmEngineers = \App\Models\User::engineers()->orderBy('name')->get();
@endphp

<style>
    .cw-wrap { max-width: 1240px; margin: 0 auto; }
    .cw-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: 16px;
        color: #fff;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
        animation: cwFadeUp 0.35s ease;
    }
    .cw-kpi {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        padding: 0.95rem 1.15rem;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .cw-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }
    .cw-site-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        animation: cwFadeUp 0.4s ease backwards;
    }
    .cw-site-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 1rem 1.25rem;
        cursor: pointer;
    }
    .cw-section-title {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 0.5rem;
    }
    .cw-door-chip {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 10px;
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
    }
    @keyframes cwFadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="container-fluid py-3 cw-wrap">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <span class="fw-semibold">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Hero -->
    <div class="cw-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="small text-uppercase fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-building-fill text-warning me-1"></i>
                {{ $customer->primaryRegion?->name ?? $customer->region ?? 'No Region' }}
            </div>
            <h3 class="fw-bold mb-1">{{ $customer->name }}</h3>
            <div class="d-flex flex-wrap gap-3 small opacity-75">
                @if($customer->phone)
                    <span><i class="bi bi-telephone me-1"></i>{{ $customer->phone }}</span>
                @endif
                @if($customer->email)
                    <span><i class="bi bi-envelope me-1"></i>{{ $customer->email }}</span>
                @endif
                @if($customer->address)
                    <span><i class="bi bi-geo-alt me-1"></i>{{ $customer->address }}</span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('quick-entry.create', ['customer_id' => $customer->id]) }}" class="btn btn-warning btn-sm fw-bold px-3 text-dark">
                <i class="bi bi-plus-circle-fill me-1"></i>Quick Add for Customer
            </a>
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-light btn-sm fw-semibold px-3">
                <i class="bi bi-pencil me-1"></i>Edit
            </a>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="cw-kpi">
                <div class="small text-muted fw-semibold">Sites / Branches</div>
                <div class="fs-3 fw-bold text-dark">{{ $sites->count() }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="cw-kpi">
                <div class="small text-muted fw-semibold">Total Doors</div>
                <div class="fs-3 fw-bold text-dark">{{ $totalDoors }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="cw-kpi">
                <div class="small text-muted fw-semibold">Contracts & PPM</div>
                <div class="fs-3 fw-bold text-primary">{{ $totalContracts }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="cw-kpi">
                <div class="small text-muted fw-semibold">Pending Responses</div>
                <div class="fs-3 fw-bold {{ $pendingResponses > 0 ? 'text-warning' : 'text-success' }}">{{ $pendingResponses }}</div>
            </div>
        </div>
    </div>

    <!-- Sites Accordion -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="fw-bold mb-0">Sites, Doors & Activity</h5>
        <span class="small text-muted">{{ $sites->count() }} site(s) · {{ $totalServices }} visit(s)</span>
    </div>

    @forelse($sites as $site)
        <div class="cw-site-card mb-3">
            <div class="cw-site-header d-flex flex-wrap justify-content-between align-items-center gap-2"
                 data-bs-toggle="collapse" data-bs-target="#siteCollapse{{ $site->id }}">
                <div>
                    <div class="fw-bold text-dark fs-6">
                        <i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $site->site_name }}
                        @if($site->area)
                            <span class="badge bg-light text-secondary border ms-1">{{ $site->area }}</span>
                        @endif
                    </div>
                    <div class="small text-muted">
                        {{ $site->address ?: 'No address recorded' }}
                        @if($site->contact_person) · Contact: {{ $site->contact_person }} @endif
                        @if($site->contact_number) ({{ $site->contact_number }}) @endif
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-secondary-subtle text-secondary">{{ $site->doors->count() }} Doors</span>
                    <span class="badge bg-primary-subtle text-primary">{{ $site->contracts->count() }} Contracts</span>
                    <span class="badge bg-info-subtle text-info">{{ $site->services->count() }} Visits</span>
                    <a href="{{ route('sites.edit', $site) }}" onclick="event.stopPropagation();" class="btn btn-outline-primary btn-sm py-0 px-2" title="Edit Site">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <form action="{{ route('sites.destroy', $site) }}" method="POST" class="d-inline" onclick="event.stopPropagation();" onsubmit="return confirm('Delete this site and its linked records?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete Site">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                    <i class="bi bi-chevron-down text-muted ms-1"></i>
                </div>
            </div>

            <div class="collapse show" id="siteCollapse{{ $site->id }}">
                <div class="p-3">
                    <!-- Doors -->
                    <div class="mb-3">
                        <div class="cw-section-title"><i class="bi bi-door-closed me-1"></i>Doors / Assets</div>
                        @if($site->doors->isNotEmpty())
                            <div class="row g-2">
                                @foreach($site->doors as $door)
                                    <div class="col-md-4">
                                        <div class="cw-door-chip d-flex justify-content-between align-items-center gap-2">
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $door->door_name }}</div>
                                                <div class="small text-muted">
                                                    {{ $door->location_details ?: 'No location' }}
                                                    @if($door->door_type) · {{ $door->door_type }} @endif
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1">
                                                <span class="badge bg-success-subtle text-success">{{ ucfirst($door->status ?? 'active') }}</span>
                                                <a href="{{ route('doors.edit', $door) }}" class="btn btn-outline-primary btn-sm py-0 px-1" title="Edit Asset">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="{{ route('doors.destroy', $door) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this door/asset?');">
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
                            <div class="small text-muted">No doors added for this site yet.</div>
                        @endif
                    </div>

                    <!-- Contracts -->
                    <div class="mb-3">
                        <div class="cw-section-title"><i class="bi bi-file-earmark-text me-1"></i>Contracts & PPM</div>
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
                                                    @if($contract->mailing_enabled)
                                                        <span class="badge bg-info-subtle text-info">{{ ucfirst($contract->mailing_frequency ?: 'monthly') }}</span>
                                                    @else
                                                        <span class="text-muted">Disabled</span>
                                                    @endif
                                                </td>
                                                <td>{{ $contract->doors->count() }} door(s)</td>
                                                <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($contract->status ?? 'active') }}</span></td>
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('contracts.edit', $contract) }}" class="btn btn-outline-primary btn-sm py-0 px-2" title="Edit Schedule">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <form action="{{ route('contracts.destroy', $contract) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this contract/PPM schedule?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete Schedule">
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
                            <div class="small text-muted">No contracts recorded for this site yet.</div>
                        @endif
                    </div>

                    <!-- Services & Responses -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="cw-section-title"><i class="bi bi-wrench me-1"></i>Engineer Visits</div>
                            @forelse($site->services as $svc)
                                <div class="border rounded-3 p-2 mb-2 small d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">{{ $svc->job_ref }} · {{ $svc->service_type }}</div>
                                        <div class="text-muted">{{ $svc->engineer_name ?: 'Unassigned' }} · {{ optional($svc->visit_date)->format('d M Y') ?? 'No date' }}</div>
                                    </div>
                                    <span class="badge bg-info-subtle text-info">{{ ucfirst($svc->status ?? 'scheduled') }}</span>
                                </div>
                            @empty
                                <div class="small text-muted">No visits scheduled yet.</div>
                            @endforelse
                        </div>

                        <div class="col-md-6">
                            <div class="cw-section-title"><i class="bi bi-envelope-check me-1"></i>Customer Responses</div>
                            @php
                                $activeSiteResponses = $site->responses->filter(fn ($r) => ! $r->contract_id || ($r->contract && ! $r->contract->trashed()));
                            @endphp
                            @forelse($activeSiteResponses as $resp)
                                <div class="border rounded-3 p-2 mb-2 small d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">{{ $resp->contract_ref ?: $resp->job_ref ?: 'General Response' }}</div>
                                        <div class="text-muted">{{ optional($resp->responded_on)->format('d M Y') ?? '—' }} {{ $resp->notes ? "· {$resp->notes}" : '' }}</div>
                                    </div>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">{{ ucfirst($resp->response) }}</span>
                                </div>
                            @empty
                                <div class="small text-muted">No responses logged yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="cw-site-card p-5 text-center">
            <i class="bi bi-building-add text-muted fs-1 d-block mb-2"></i>
            <div class="fw-bold text-dark">No sites or records yet</div>
            <p class="small text-muted mb-3">Use Quick Add to add a site, doors, contract, visit, or response in one step.</p>
            <a href="{{ route('quick-entry.create', ['customer_id' => $customer->id]) }}" class="btn btn-primary btn-sm rounded-pill px-4">
                <i class="bi bi-plus-lg me-1"></i>Quick Add for This Customer
            </a>
        </div>
    @endforelse

    <!-- PPM Completed Reports Tab / Section -->
    <div class="cw-site-card mt-4" id="ppm-reports">
        <div class="cw-site-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-bold text-dark fs-6">
                    <i class="bi bi-file-earmark-check-fill text-success me-1"></i>PPM Completed Reports
                </div>
                <div class="small text-muted">Record completed PPM reports and upload attachments (PDF, JPG, PNG, DOC, DOCX).</div>
            </div>
            <span class="badge bg-success-subtle text-success">{{ $ppmReports->count() }} Report(s)</span>
        </div>
        <div class="p-3">
            @if($errors->any())
                <div class="alert alert-danger border-0 rounded-3 small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="ppmReportForm" action="{{ route('customers.ppm-reports.store', $customer) }}" method="POST" enctype="multipart/form-data" class="border rounded-3 p-3 bg-light mb-3">
                @csrf
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Site</label>
                        <select name="site_id" class="form-select form-select-sm">
                            <option value="">All / General</option>
                            @foreach($sites as $s)
                                <option value="{{ $s->id }}">{{ $s->site_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Contract Ref</label>
                        <div class="input-group input-group-sm">
                            <select name="contract_id" id="ppmContractSelect" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach($customer->contracts as $c)
                                    <option value="{{ $c->id }}">{{ $c->contract_ref }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickAddContractModal" title="Add New Contract Ref">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Visit Date <span class="text-danger">*</span></label>
                        <input type="date" name="completed_date" class="form-control form-control-sm" value="{{ old('completed_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Visit Time</label>
                        <input type="time" name="completed_time" class="form-control form-control-sm" value="{{ old('completed_time') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select form-select-sm" required>
                            <option value="completed" @selected(old('status') === 'completed')>Completed</option>
                            <option value="attended_not_completed" @selected(old('status') === 'attended_not_completed')>Attended but Not Completed</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Engineer Name</label>
                        <div class="input-group input-group-sm">
                            <select name="engineer_name" id="ppmEngineerSelect" class="form-select form-select-sm">
                                <option value="">Select Engineer...</option>
                                @foreach($ppmEngineers as $eng)
                                    <option value="{{ $eng->name }}" @selected(old('engineer_name') === $eng->name)>{{ $eng->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickAddEngineerModal" title="Add New Engineer">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Attachments (Multiple PDF / Image / Doc / TXT / Excel)</label>
                        <input type="file" id="ppmAttachmentInput" name="attachments[]" multiple class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.txt,.csv,.xls,.xlsx">
                        <input type="hidden" name="attachment_base64" id="ppmAttachmentBase64">
                        <input type="hidden" name="attachment_original_name" id="ppmAttachmentName">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Summary / Notes</label>
                        <div class="border rounded-2 bg-white overflow-hidden">
                            <div class="d-flex flex-wrap gap-1 p-1 border-bottom bg-light">
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 fw-bold" onclick="ppmFmt('bold')" title="Bold">B</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 fst-italic" onclick="ppmFmt('italic')" title="Italic">I</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 text-decoration-underline" onclick="ppmFmt('underline')" title="Underline">U</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="ppmFmt('insertUnorderedList')" title="Bullet List"><i class="bi bi-list-ul"></i></button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="ppmFmt('removeFormat')" title="Clear Formatting"><i class="bi bi-eraser"></i></button>
                            </div>
                            <div id="ppmSummaryEditor" contenteditable="true"
                                 style="min-height: 120px; max-height: 300px; overflow-y: auto; padding: 0.6rem 0.75rem; font-size: 0.875rem; outline: none;"
                                 placeholder="Write detailed summary or notes of work completed...">{!! old('summary') !!}</div>
                        </div>
                        <textarea name="summary" id="ppmSummaryInput" class="d-none">{{ old('summary') }}</textarea>
                    </div>

                    <!-- Signatures (Operative & Customer) -->
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Operative Signature</label>
                        <input type="text" name="operative_name" class="form-control form-control-sm mb-1" placeholder="Operative Name (e.g. Shane O'Brien)">
                        <div class="border rounded-2 bg-white position-relative">
                            <canvas id="opSigCanvas" height="110" style="width:100%; height:110px; touch-action:none; cursor:crosshair; display:block;"></canvas>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 position-absolute top-0 end-0 m-1" onclick="clearSig('opSigCanvas', 'opSigInput')">Clear</button>
                        </div>
                        <input type="hidden" name="operative_signature" id="opSigInput">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Customer Signature</label>
                        <input type="text" name="customer_signer_name" class="form-control form-control-sm mb-1" placeholder="Customer Signer Name (e.g. Christina)">
                        <div class="border rounded-2 bg-white position-relative">
                            <canvas id="custSigCanvas" height="110" style="width:100%; height:110px; touch-action:none; cursor:crosshair; display:block;"></canvas>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 position-absolute top-0 end-0 m-1" onclick="clearSig('custSigCanvas', 'custSigInput')">Clear</button>
                        </div>
                        <input type="hidden" name="customer_signature" id="custSigInput">
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-success btn-sm fw-semibold px-4">
                        <i class="bi bi-upload me-1"></i>Save PPM Report
                    </button>
                </div>
            </form>
            <script>
                function ppmFmt(cmd) {
                    const editor = document.getElementById('ppmSummaryEditor');
                    editor.focus();
                    document.execCommand(cmd, false, null);
                    document.getElementById('ppmSummaryInput').value = editor.innerHTML;
                }
                document.getElementById('ppmAttachmentInput')?.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) {
                        document.getElementById('ppmAttachmentBase64').value = '';
                        document.getElementById('ppmAttachmentName').value = '';
                        return;
                    }
                    document.getElementById('ppmAttachmentName').value = file.name;
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        document.getElementById('ppmAttachmentBase64').value = e.target.result || '';
                    };
                    reader.readAsDataURL(file);
                });
                document.getElementById('ppmReportForm')?.addEventListener('submit', function () {
                    document.getElementById('ppmSummaryInput').value = document.getElementById('ppmSummaryEditor').innerHTML;
                });

                function initSigPad(canvasId, inputId) {
                    const canvas = document.getElementById(canvasId);
                    if (!canvas) return;
                    const ctx = canvas.getContext('2d');
                    let drawing = false;
                    let hasInk = false;

                    function resize() {
                        const rect = canvas.getBoundingClientRect();
                        if (rect.width > 0) {
                            canvas.width = rect.width;
                            canvas.height = 110;
                        }
                    }
                    resize();

                    function getPos(e) {
                        const rect = canvas.getBoundingClientRect();
                        const src = e.touches ? e.touches[0] : e;
                        return { x: src.clientX - rect.left, y: src.clientY - rect.top };
                    }
                    function start(e) {
                        drawing = true;
                        hasInk = true;
                        const p = getPos(e);
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        e.preventDefault();
                    }
                    function move(e) {
                        if (!drawing) return;
                        const p = getPos(e);
                        ctx.lineWidth = 2;
                        ctx.lineCap = 'round';
                        ctx.strokeStyle = '#0f172a';
                        ctx.lineTo(p.x, p.y);
                        ctx.stroke();
                        e.preventDefault();
                    }
                    function end() {
                        if (!drawing) return;
                        drawing = false;
                        if (hasInk) {
                            document.getElementById(inputId).value = canvas.toDataURL('image/png');
                        }
                    }
                    canvas.addEventListener('mousedown', start);
                    canvas.addEventListener('mousemove', move);
                    window.addEventListener('mouseup', end);
                    canvas.addEventListener('touchstart', start, { passive: false });
                    canvas.addEventListener('touchmove', move, { passive: false });
                    window.addEventListener('touchend', end);
                }
                function clearSig(canvasId, inputId) {
                    const canvas = document.getElementById(canvasId);
                    if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                    const inp = document.getElementById(inputId);
                    if (inp) inp.value = '';
                }
                initSigPad('opSigCanvas', 'opSigInput');
                initSigPad('custSigCanvas', 'custSigInput');
            </script>

            @if($ppmReports->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Date</th>
                                <th>Site</th>
                                <th>Contract</th>
                                <th>Engineer</th>
                                <th>Status</th>
                                <th>Summary</th>
                                <th>Attachment</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($ppmReports as $report)
                                <tr>
                                    <td>
                                        {{ optional($report->completed_date)->format('d M Y') }}
                                        @if($report->completed_time)
                                            <div class="text-muted" style="font-size:11px;">{{ $report->completed_time }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $report->site?->site_name ?? '—' }}</td>
                                    <td>{{ $report->contract?->contract_ref ?? '—' }}</td>
                                    <td>{{ $report->engineer_name ?: '—' }}</td>
                                    <td>
                                        <span class="badge {{ $report->status === 'completed' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                            {{ $report->status === 'completed' ? 'Completed' : 'Attended / Not Completed' }}
                                        </span>
                                    </td>
                                    <td>{!! $report->summary ? strip_tags($report->summary, '<b><strong><i><em><u><ul><ol><li><br><p><div>') : '—' !!}</td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            @if($report->attachment_path)
                                                <a href="{{ route('ppm-reports.download', $report) }}" class="btn btn-outline-primary btn-sm py-0 px-2 text-start">
                                                    <i class="bi bi-paperclip me-1"></i>{{ \Illuminate\Support\Str::limit($report->attachment_name ?: 'Download', 24) }}
                                                </a>
                                            @endif
                                            @foreach($report->attachments as $att)
                                                <a href="{{ route('ppm-reports.attachments.download', $att) }}" class="btn btn-outline-primary btn-sm py-0 px-2 text-start">
                                                    <i class="bi bi-paperclip me-1"></i>{{ \Illuminate\Support\Str::limit($att->file_name, 24) }}
                                                </a>
                                            @endforeach
                                            @if(! $report->attachment_path && $report->attachments->isEmpty())
                                                <span class="text-muted">None</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 me-1"
                                                data-bs-toggle="modal" data-bs-target="#editPpmReportModal{{ $report->id }}" title="Edit Report">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('ppm-reports.destroy', $report) }}" method="POST" class="d-inline ppm-delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete Report" onclick="confirmPpmDelete(this.closest('form'))">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="small text-muted text-center py-2">No PPM completed reports recorded yet.</div>
            @endif
        </div>
    </div>

    <!-- Edit Modals for PPM Completed Reports -->
    @foreach($ppmReports as $report)
        <div class="modal fade" id="editPpmReportModal{{ $report->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form action="{{ route('ppm-reports.update', $report) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">
                                <i class="bi bi-pencil-square text-primary me-1"></i>Edit PPM Report ({{ optional($report->completed_date)->format('d M Y') }})
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Site</label>
                                    <select name="site_id" class="form-select form-select-sm">
                                        <option value="">All / General</option>
                                        @foreach($sites as $s)
                                            <option value="{{ $s->id }}" @selected($report->site_id == $s->id)>{{ $s->site_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Contract Ref</label>
                                    <select name="contract_id" class="form-select form-select-sm">
                                        <option value="">None</option>
                                        @foreach($customer->contracts as $c)
                                            <option value="{{ $c->id }}" @selected($report->contract_id == $c->id)>{{ $c->contract_ref }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Completed Date <span class="text-danger">*</span></label>
                                    <input type="date" name="completed_date" class="form-control form-control-sm" value="{{ optional($report->completed_date)->toDateString() }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-select form-select-sm" required>
                                        <option value="completed" @selected($report->status === 'completed')>Completed</option>
                                        <option value="attended_not_completed" @selected($report->status === 'attended_not_completed')>Attended but Not Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Engineer Name</label>
                                    <input type="text" name="engineer_name" class="form-control form-control-sm" value="{{ $report->engineer_name }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Add More Attachments (Multiple)</label>
                                    <input type="file" name="attachments[]" multiple class="form-control form-control-sm ppm-multi-file-input" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.txt,.csv,.xls,.xlsx">
                                    <div class="ppm-multi-file-hidden"></div>
                                    @if($report->attachment_path || $report->attachments->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @if($report->attachment_path)
                                                <a href="{{ route('ppm-reports.download', $report) }}" class="badge bg-primary-subtle text-primary text-decoration-none">
                                                    <i class="bi bi-paperclip"></i> {{ \Illuminate\Support\Str::limit($report->attachment_name ?: 'Download', 20) }}
                                                </a>
                                            @endif
                                            @foreach($report->attachments as $att)
                                                <a href="{{ route('ppm-reports.attachments.download', $att) }}" class="badge bg-primary-subtle text-primary text-decoration-none">
                                                    <i class="bi bi-paperclip"></i> {{ \Illuminate\Support\Str::limit($att->file_name, 20) }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Summary / Notes</label>
                                    <textarea name="summary" class="form-control form-control-sm" rows="4">{{ strip_tags($report->summary ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">
                                <i class="bi bi-check-lg me-1"></i>Update Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Quick Add Contract Ref Modal -->
    <div class="modal fade" id="quickAddContractModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <form id="quickAddContractForm">
                    @csrf
                    <div class="modal-header py-2">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-file-earmark-plus-fill text-primary me-1"></i>Quick Add Contract Ref</h6>
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="quickAddContractError" class="alert alert-danger py-1 px-2 small d-none"></div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold mb-1">Contract Ref <span class="text-danger">*</span></label>
                            <input type="text" id="qaContractRef" class="form-control form-control-sm" placeholder="e.g. CNT-12345" required>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="qaContractSubmit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Add Engineer Modal -->
    <div class="modal fade" id="quickAddEngineerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <form id="quickAddEngineerForm">
                    @csrf
                    <div class="modal-header py-2">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-person-plus-fill text-primary me-1"></i>Quick Add Engineer</h6>
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="quickAddEngineerError" class="alert alert-danger py-1 px-2 small d-none"></div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Engineer Name <span class="text-danger">*</span></label>
                            <input type="text" id="qaEngName" class="form-control form-control-sm" placeholder="Full Name" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Email <span class="text-muted">(Optional)</span></label>
                            <input type="email" id="qaEngEmail" class="form-control form-control-sm" placeholder="engineer@example.com">
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold mb-1">Phone <span class="text-muted">(Optional)</span></label>
                            <input type="text" id="qaEngPhone" class="form-control form-control-sm" placeholder="087 000 0000">
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="qaEngSubmit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('quickAddContractForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const errBox = document.getElementById('quickAddContractError');
            const btn = document.getElementById('qaContractSubmit');
            errBox.classList.add('d-none');
            btn.disabled = true;

            try {
                const res = await fetch("{{ route('contracts.quick-add') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        customer_id: {{ $customer->id }},
                        contract_ref: document.getElementById('qaContractRef').value.trim(),
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    errBox.textContent = data.message || 'Could not add contract.';
                    errBox.classList.remove('d-none');
                } else {
                    const select = document.getElementById('ppmContractSelect');
                    const opt = document.createElement('option');
                    opt.value = data.contract.id;
                    opt.textContent = data.contract.contract_ref;
                    opt.selected = true;
                    select.appendChild(opt);
                    this.reset();
                    bootstrap.Modal.getInstance(document.getElementById('quickAddContractModal'))?.hide();
                }
            } catch (err) {
                errBox.textContent = 'Network error. Please try again.';
                errBox.classList.remove('d-none');
            } finally {
                btn.disabled = false;
            }
        });

        document.getElementById('quickAddEngineerForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const errBox = document.getElementById('quickAddEngineerError');
            const btn = document.getElementById('qaEngSubmit');
            errBox.classList.add('d-none');
            btn.disabled = true;

            try {
                const res = await fetch("{{ route('engineers.quick-add') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: document.getElementById('qaEngName').value.trim(),
                        email: document.getElementById('qaEngEmail').value.trim() || null,
                        phone: document.getElementById('qaEngPhone').value.trim() || null,
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    errBox.textContent = data.message || 'Could not add engineer.';
                    errBox.classList.remove('d-none');
                } else {
                    const select = document.getElementById('ppmEngineerSelect');
                    const opt = document.createElement('option');
                    opt.value = data.engineer.name;
                    opt.textContent = data.engineer.name;
                    opt.selected = true;
                    select.appendChild(opt);
                    this.reset();
                    bootstrap.Modal.getInstance(document.getElementById('quickAddEngineerModal'))?.hide();
                }
            } catch (err) {
                errBox.textContent = 'Network error. Please try again.';
                errBox.classList.remove('d-none');
            } finally {
                btn.disabled = false;
            }
        });
        document.querySelectorAll('.ppm-multi-file-input').forEach(function (input) {
            input.addEventListener('change', function () {
                const container = this.parentElement.querySelector('.ppm-multi-file-hidden');
                if (!container) return;
                container.innerHTML = '';
                Array.from(this.files || []).forEach(function (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const b64 = document.createElement('input');
                        b64.type = 'hidden';
                        b64.name = 'attachments_base64[]';
                        b64.value = e.target.result || '';
                        const nm = document.createElement('input');
                        nm.type = 'hidden';
                        nm.name = 'attachments_names[]';
                        nm.value = file.name;
                        container.appendChild(b64);
                        container.appendChild(nm);
                    };
                    reader.readAsDataURL(file);
                });
            });
        });

        function confirmPpmDelete(form) {
            if (typeof Swal === 'undefined') {
                if (confirm('Delete this PPM report?')) {
                    form.submit();
                }
                return;
            }
            Swal.fire({
                title: 'Delete PPM Report?',
                text: 'Are you sure you want to delete this PPM report?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>
</div>
</x-app-layout>
