<x-app-layout>
<style>
    .rp-wrap { max-width: 1240px; margin: 0 auto; }
    .rp-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: 16px;
        color: #fff;
        padding: 1.4rem 1.75rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
    }
    .rp-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .rp-kpi {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        padding: 1rem 1.15rem;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    @media print {
        .no-print { display: none !important; }
    }
</style>

<div class="container-fluid py-3 rp-wrap">
    <div class="rp-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="text-uppercase small fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-bar-chart-fill text-warning me-1"></i>Business Intelligence
            </div>
            <h3 class="fw-bold mb-1">
                Reports & Regional Breakdown
                @if($selectedRegion)
                    — {{ $selectedRegion->name }}
                @endif
            </h3>
            <p class="mb-0 small opacity-75">
                Track customers, sites, doors installed, and active contracts across all 26 counties of Ireland.
            </p>
        </div>
        <div class="d-flex gap-2 no-print">
            <button onclick="window.print()" class="btn btn-light btn-sm fw-bold px-3">
                <i class="bi bi-printer me-1"></i>Print Report
            </button>
            <a href="{{ route('export.customers') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-download me-1"></i>Export CSV
            </a>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" class="rp-card p-3 mb-4 no-print">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Region (Ireland County)</label>
                <select name="region_id" class="form-select form-select-sm">
                    <option value="">All Ireland Regions</option>
                    @foreach($regions as $region)
                        <option value="{{ $region->id }}" @selected($regionId == $region->id)>
                            {{ $region->name }} ({{ $region->customers_count }} customers)
                        </option>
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
                <label class="form-label small fw-semibold text-muted mb-1">PPM Report Filter</label>
                <select name="ppm_status" class="form-select form-select-sm">
                    <option value="">All Records</option>
                    <option value="due" @selected($ppmStatus === 'due')>Due (Next 30 Days)</option>
                    <option value="overdue" @selected($ppmStatus === 'overdue')>Overdue</option>
                    <option value="completed" @selected($ppmStatus === 'completed')>Completed</option>
                    <option value="attended_not_completed" @selected($ppmStatus === 'attended_not_completed')>Attended but Not Completed</option>
                    <option value="countywise" @selected($ppmStatus === 'countywise')>Countywise PPMs</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1 fw-semibold">
                    <i class="bi bi-funnel me-1"></i>Generate Report
                </button>
                <a href="{{ route('reports') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId])) }}"
               class="btn btn-sm rounded-pill {{ !$ppmStatus ? 'btn-dark' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId, 'ppm_status' => 'due'])) }}"
               class="btn btn-sm rounded-pill {{ $ppmStatus === 'due' ? 'btn-primary' : 'btn-outline-primary' }}">
                Due <span class="badge bg-white text-primary ms-1">{{ $summary['due'] }}</span>
            </a>
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId, 'ppm_status' => 'overdue'])) }}"
               class="btn btn-sm rounded-pill {{ $ppmStatus === 'overdue' ? 'btn-danger' : 'btn-outline-danger' }}">
                Overdue <span class="badge bg-white text-danger ms-1">{{ $summary['overdue'] }}</span>
            </a>
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId, 'ppm_status' => 'completed'])) }}"
               class="btn btn-sm rounded-pill {{ $ppmStatus === 'completed' ? 'btn-success' : 'btn-outline-success' }}">
                Completed <span class="badge bg-white text-success ms-1">{{ $summary['completed'] }}</span>
            </a>
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId, 'ppm_status' => 'attended_not_completed'])) }}"
               class="btn btn-sm rounded-pill {{ $ppmStatus === 'attended_not_completed' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }}">
                Attended but Not Completed <span class="badge bg-dark text-white ms-1">{{ $summary['attended_not_completed'] }}</span>
            </a>
            <a href="{{ route('reports', array_filter(['region_id' => $regionId, 'customer_id' => $customerId, 'ppm_status' => 'countywise'])) }}"
               class="btn btn-sm rounded-pill {{ $ppmStatus === 'countywise' ? 'btn-info text-dark' : 'btn-outline-info text-dark' }}">
                <i class="bi bi-map me-1"></i>Countywise PPMs
            </a>
        </div>
    </form>

    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Customers</div>
                <div class="fs-3 fw-bold text-dark">{{ $summary['customers'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Sites</div>
                <div class="fs-3 fw-bold text-dark">{{ $summary['sites'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Doors</div>
                <div class="fs-3 fw-bold text-primary">{{ $summary['doors'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Contracts</div>
                <div class="fs-3 fw-bold text-success">{{ $summary['contracts'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Visits</div>
                <div class="fs-3 fw-bold text-info">{{ $summary['services'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="rp-kpi">
                <div class="small text-muted fw-semibold">Pending Resp.</div>
                <div class="fs-3 fw-bold text-warning">{{ $summary['pending_responses'] }}</div>
            </div>
        </div>
    </div>

    @if($ppmStatus === 'countywise')
        <!-- Countywise PPMs Breakdown -->
        <div class="rp-card p-3 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-map text-info me-1"></i>Countywise PPMs Breakdown</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>County / Region</th>
                            <th class="text-center">Due (30 Days)</th>
                            <th class="text-center">Overdue</th>
                            <th class="text-center">Completed</th>
                            <th class="text-center">Attended / Not Completed</th>
                            <th class="text-center">Total PPM Contracts</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($countywiseStats as $row)
                            <tr>
                                <td class="fw-bold">
                                    <a href="{{ route('reports', ['region_id' => $row['region']->id]) }}" class="text-decoration-none">
                                        {{ $row['region']->name }}
                                    </a>
                                </td>
                                <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $row['due'] }}</span></td>
                                <td class="text-center"><span class="badge bg-danger-subtle text-danger">{{ $row['overdue'] }}</span></td>
                                <td class="text-center"><span class="badge bg-success-subtle text-success">{{ $row['completed'] }}</span></td>
                                <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis">{{ $row['attended_not_completed'] }}</span></td>
                                <td class="text-center fw-semibold">{{ $row['total_ppms'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No countywise PPM records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif(in_array($ppmStatus, ['due', 'overdue'], true))
        <!-- Due / Overdue PPM Contracts -->
        <div class="rp-card p-3 mb-4">
            <h6 class="fw-bold mb-3">
                <i class="bi {{ $ppmStatus === 'overdue' ? 'bi-exclamation-triangle-fill text-danger' : 'bi-calendar-event text-primary' }} me-1"></i>
                {{ $ppmStatus === 'overdue' ? 'Overdue PPMs' : 'Due PPMs (Next 30 Days)' }}
                <span class="badge {{ $ppmStatus === 'overdue' ? 'bg-danger' : 'bg-primary' }} ms-1">{{ $filteredContracts->count() }}</span>
            </h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Contract Ref</th>
                            <th>Customer</th>
                            <th>Site</th>
                            <th>County / Region</th>
                            <th>Frequency</th>
                            <th>Next PPM Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($filteredContracts as $contract)
                            <tr>
                                <td class="fw-semibold">{{ $contract->contract_ref }}</td>
                                <td>
                                    @if($contract->customer)
                                        <a href="{{ route('customers.show', $contract->customer) }}" class="text-decoration-none">{{ $contract->customer->name }}</a>
                                    @else
                                        {{ $contract->customer_name ?? '—' }}
                                    @endif
                                </td>
                                <td>{{ $contract->site?->site_name ?? $contract->site_name ?? '—' }}</td>
                                <td>{{ $contract->region?->name ?? $contract->area ?? '—' }}</td>
                                <td>{{ $contract->frequency ?: '—' }}</td>
                                <td class="fw-semibold {{ $ppmStatus === 'overdue' ? 'text-danger' : 'text-primary' }}">
                                    {{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($contract->status ?? 'active') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No {{ $ppmStatus }} PPMs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif(in_array($ppmStatus, ['completed', 'attended_not_completed'], true))
        @php $ppmList = $filteredPpmReports ?? collect(); @endphp
        <!-- Completed / Attended but Not Completed (PPM Reports + Visits) -->
        <div class="rp-card p-3 mb-4">
            <h6 class="fw-bold mb-3">
                <i class="bi {{ $ppmStatus === 'completed' ? 'bi-check-circle-fill text-success' : 'bi-clock-history text-warning' }} me-1"></i>
                {{ $ppmStatus === 'completed' ? 'Completed PPM Reports' : 'Attended but Not Completed PPM Reports' }}
                <span class="badge {{ $ppmStatus === 'completed' ? 'bg-success' : 'bg-warning text-dark' }} ms-1">{{ $ppmList->count() }}</span>
            </h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Site</th>
                            <th>County / Region</th>
                            <th>Contract</th>
                            <th>Engineer</th>
                            <th>Summary</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($ppmList as $rep)
                            <tr>
                                <td class="fw-semibold">{{ optional($rep->completed_date)->format('d M Y') ?? '—' }}</td>
                                <td>
                                    @if($rep->customer)
                                        <a href="{{ route('customers.show', $rep->customer) }}#ppm-reports" class="text-decoration-none">{{ $rep->customer->name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $rep->site?->site_name ?? '—' }}</td>
                                <td>{{ $rep->site?->region?->name ?? '—' }}</td>
                                <td>{{ $rep->contract?->contract_ref ?? '—' }}</td>
                                <td>{{ $rep->engineer_name ?: '—' }}</td>
                                <td>{!! $rep->summary ? \Illuminate\Support\Str::limit(strip_tags($rep->summary), 60) : '—' !!}</td>
                                <td>
                                    <span class="badge {{ $rep->status === 'completed' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                        {{ $rep->status === 'completed' ? 'Completed' : 'Attended / Not Completed' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-3">No matching PPM reports found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h6 class="fw-bold mb-3">
                <i class="bi {{ $ppmStatus === 'completed' ? 'bi-check-circle-fill text-success' : 'bi-clock-history text-warning' }} me-1"></i>
                {{ $ppmStatus === 'completed' ? 'Completed Engineer Visits' : 'Attended but Not Completed Visits' }}
                <span class="badge {{ $ppmStatus === 'completed' ? 'bg-success' : 'bg-warning text-dark' }} ms-1">{{ $filteredServices->count() }}</span>
            </h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Job Ref</th>
                            <th>Customer</th>
                            <th>Site</th>
                            <th>County / Region</th>
                            <th>Engineer</th>
                            <th>Visit Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($filteredServices as $svc)
                            <tr>
                                <td class="fw-semibold">{{ $svc->job_ref }}</td>
                                <td>
                                    @if($svc->customer)
                                        <a href="{{ route('customers.show', $svc->customer) }}" class="text-decoration-none">{{ $svc->customer->name }}</a>
                                    @else
                                        {{ $svc->customer_name ?? '—' }}
                                    @endif
                                </td>
                                <td>{{ $svc->site?->site_name ?? $svc->site_installation ?? '—' }}</td>
                                <td>{{ $svc->region?->name ?? $svc->area ?? '—' }}</td>
                                <td>{{ $svc->engineer?->name ?? $svc->engineer_name ?? 'Unassigned' }}</td>
                                <td>{{ optional($svc->visit_date)->format('d M Y') ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $svc->status === 'completed' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                        {{ ucfirst(str_replace('-', ' ', $svc->status ?? 'scheduled')) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No matching visits found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <!-- Doors by Type -->
        <div class="col-lg-4">
            <div class="rp-card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-door-closed text-primary me-1"></i>Doors Installed by Type</h6>
                @forelse($doorTypes as $type => $count)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <span class="fw-semibold text-dark">{{ $type }}</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $count }}</span>
                    </div>
                @empty
                    <div class="small text-muted">No doors recorded for this filter.</div>
                @endforelse
            </div>
        </div>

        <!-- Customers Table -->
        <div class="col-lg-8">
            <div class="rp-card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-people text-primary me-1"></i>Customers & Doors Breakdown</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Customer</th>
                                <th>Region</th>
                                <th>Sites</th>
                                <th>Doors</th>
                                <th>Contracts</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($filteredCustomers as $c)
                                <tr>
                                    <td class="fw-bold">
                                        <a href="{{ route('customers.show', $c) }}" class="text-decoration-none">{{ $c->name }}</a>
                                    </td>
                                    <td>{{ $c->primaryRegion?->name ?? $c->region ?? '—' }}</td>
                                    <td>{{ $c->customerSites->count() }}</td>
                                    <td>{{ $c->customerSites->sum(fn ($s) => $s->doors->count()) }}</td>
                                    <td>{{ $c->contracts->count() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No customers found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Doors List -->
    <div class="rp-card p-3">
        <h6 class="fw-bold mb-3"><i class="bi bi-list-check text-primary me-1"></i>Installed Doors Detail</h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Door Name</th>
                        <th>Type</th>
                        <th>Location</th>
                        <th>Site</th>
                        <th>Customer</th>
                        <th>Region</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($filteredDoors as $d)
                        <tr>
                            <td class="fw-semibold">{{ $d->door_name }}</td>
                            <td>{{ $d->door_type ?: 'Unspecified' }}</td>
                            <td>{{ $d->location_details ?: '—' }}</td>
                            <td>{{ $d->customerSite?->site_name ?? '—' }}</td>
                            <td>{{ $d->customerSite?->customer?->name ?? '—' }}</td>
                            <td>{{ $d->customerSite?->region?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No doors match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</x-app-layout>
