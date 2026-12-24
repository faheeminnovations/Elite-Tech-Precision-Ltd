<x-app-layout>
@php
    $customer->loadMissing([
        'primaryRegion',
        'customerSites.region',
        'customerSites.doors',
        'customerSites.contracts.doors',
        'customerSites.services.engineer',
        'customerSites.responses',
        'contracts',
        'services',
        'responses',
    ]);
    $sites = $customer->customerSites;
    $totalDoors = $sites->sum(fn ($s) => $s->doors->count());
    $totalContracts = $customer->contracts->count();
    $totalServices = $customer->services->count();
    $pendingResponses = $customer->responses->where('response', 'awaiting')->count();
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
                            @forelse($site->responses as $resp)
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
</div>
</x-app-layout>
