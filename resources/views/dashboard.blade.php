<x-app-layout>
<style>
    .db-hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #0b1120 0%, #172554 55%, #1e3a8a 100%);
        border-radius: 20px;
        color: #fff;
        padding: 1.75rem 2rem;
        box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.35);
    }
    .db-hero::after {
        content: "";
        position: absolute;
        top: -60px;
        right: -60px;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 107, 53, 0.32) 0%, rgba(255, 107, 53, 0) 70%);
        pointer-events: none;
    }
    .db-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 20px -12px rgba(15, 23, 42, 0.12);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        height: 100%;
    }
    .db-kpi:hover {
        transform: translateY(-3px);
        border-color: #cbd5e1;
        box-shadow: 0 16px 32px -16px rgba(15, 23, 42, 0.2);
    }
    .db-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    .db-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 12px 28px -18px rgba(15, 23, 42, 0.16);
        overflow: hidden;
        height: 100%;
    }
    .db-card-header {
        padding: 1.05rem 1.35rem;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .db-stat-link {
        transition: background-color 0.16s ease, transform 0.16s ease, border-color 0.16s ease;
        border: 1px solid transparent;
    }
    .db-stat-link:hover {
        background-color: #eef2ff !important;
        border-color: #c7d2fe;
        transform: translateX(3px);
    }
</style>

<div class="container-fluid py-2">
    <!-- Hero -->
    <div class="db-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="small text-uppercase fw-semibold opacity-75 mb-1" style="letter-spacing: 0.08em;">
                <i class="bi bi-speedometer2 text-warning me-1"></i>PPM App · Live Operations Dashboard
            </div>
            <h3 class="fw-bold mb-1">Welcome back, {{ auth()->user()->name ?? 'Admin' }}</h3>
            <p class="mb-0 small opacity-75">Real-time overview of customers, sites, assets, PPM schedules, and automated reminders.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('quick-entry.create') }}" class="btn btn-warning btn-sm fw-bold px-3 text-dark">
                <i class="bi bi-plus-circle-fill me-1"></i>Quick Entry
            </a>
            <a href="{{ route('schedule.index') }}" class="btn btn-light btn-sm fw-semibold px-3">
                <i class="bi bi-calendar-check me-1"></i>Schedule & Reminders
            </a>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-people me-1"></i>Customers
            </a>
        </div>
    </div>

    <!-- Global Dashboard Filter Bar -->
    <form method="GET" action="{{ route('dashboard') }}" class="db-card mb-4">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small fw-bold text-uppercase text-muted" style="letter-spacing: 0.06em;">
                <i class="bi bi-funnel-fill text-primary me-1"></i>Filter Dashboard
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select name="region_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">All Regions</option>
                    @foreach($regions as $r)
                        <option value="{{ $r->id }}" @selected($selectedRegion == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="all" @selected($selectedStatus === 'all')>All Statuses</option>
                    <option value="overdue" @selected($selectedStatus === 'overdue')>Overdue PPMs</option>
                    <option value="due_30" @selected($selectedStatus === 'due_30')>Due Next 30 Days</option>
                    <option value="expiring" @selected($selectedStatus === 'expiring')>Expiring (30 Days)</option>
                </select>
                @if($selectedRegion || $selectedStatus !== 'all')
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Live KPI Grid -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('customers.index') }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-building"></i></span>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $totalCustomers }}</div>
                    <div class="small text-muted fw-semibold">Customers</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('sites.index') }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-info-subtle text-info"><i class="bi bi-geo-alt"></i></span>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $totalSites }}</div>
                    <div class="small text-muted fw-semibold">Sites / Branches</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('doors.index') }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-secondary-subtle text-secondary"><i class="bi bi-door-closed"></i></span>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $totalDoors }}</div>
                    <div class="small text-muted fw-semibold">Doors / Assets</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('schedule.index') }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-success-subtle text-success"><i class="bi bi-file-earmark-check"></i></span>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $totalContracts }}</div>
                    <div class="small text-muted fw-semibold">Active Contracts</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('schedule.index', ['type' => 'overdue']) }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></span>
                    </div>
                    <div class="fs-3 fw-bold {{ $overduePpms > 0 ? 'text-danger' : 'text-dark' }}">{{ $overduePpms }}</div>
                    <div class="small text-muted fw-semibold">Overdue PPMs</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('schedule.index', ['type' => 'ppm']) }}" class="text-decoration-none">
                <div class="db-kpi">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="db-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-clock-history"></i></span>
                    </div>
                    <div class="fs-3 fw-bold text-dark">{{ $upcomingPpms }}</div>
                    <div class="small text-muted fw-semibold">Due Next 30 Days</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="db-card">
                <div class="db-card-header flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Sites & Contracts by Region</h6>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" id="regionChartFilters">
                        <button type="button" class="btn btn-dark active" data-filter="all">All</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="sites">Sites</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="contracts">Contracts</button>
                    </div>
                </div>
                <div class="p-3" style="height: 290px;">
                    <canvas id="regionChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="db-card">
                <div class="db-card-header flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-warning me-2"></i>PPM Schedule Breakdown</h6>
                    </div>
                    <select class="form-select form-select-sm w-auto" id="ppmChartFilter" aria-label="Filter PPM Schedule Breakdown">
                        <option value="all">All Statuses</option>
                        <option value="0">Overdue</option>
                        <option value="1">Due Next 30 Days</option>
                        <option value="2">On Track</option>
                        <option value="3">Expiring Soon</option>
                    </select>
                </div>
                <div class="p-3 d-flex align-items-center justify-content-center" style="height: 290px;">
                    <canvas id="ppmStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Operational Tables Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="db-card">
                <div class="db-card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-week text-primary me-2"></i>Upcoming & Overdue PPM Schedules</h6>
                    <a href="{{ route('schedule.index') }}" class="btn btn-outline-primary btn-sm py-0 px-2">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Customer / Site</th>
                                <th>Ref</th>
                                <th>PPM Freq</th>
                                <th>Next PPM Due</th>
                                <th>Reminder</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($upcomingContracts as $c)
                                @php
                                    $isOverdue = $c->next_ppm_due && $c->next_ppm_due->isPast();
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $c->customer?->name ?? '—' }}</div>
                                        <div class="text-muted">{{ $c->site?->site_name ?? '—' }}@if($c->region) · {{ $c->region->name }}@endif</div>
                                    </td>
                                    <td class="fw-semibold">{{ $c->contract_ref }}</td>
                                    <td>{{ $c->frequency ?: '—' }}</td>
                                    <td>
                                        <span class="badge {{ $isOverdue ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                                            {{ optional($c->next_ppm_due)->format('d M Y') ?? '—' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($c->mailing_enabled)
                                            <span class="badge bg-info-subtle text-info">{{ ucfirst($c->mailing_frequency ?: 'monthly') }}</span>
                                        @else
                                            <span class="text-muted">Off</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($c->customer)
                                            <a href="{{ route('customers.edit', $c->customer) }}" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                <i class="bi bi-pencil"></i> Manage
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No PPM schedules added yet. Use <strong>Quick Entry</strong> to create your first contract.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="db-card">
                <div class="db-card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bell-fill text-success me-2"></i>Automated Reminder Stats</h6>
                    <span class="badge bg-success-subtle text-success">Live</span>
                </div>
                <div class="p-3">
                    <a href="{{ route('reports') }}" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light mb-2 text-decoration-none text-dark">
                        <span class="small fw-semibold"><i class="bi bi-send-check text-success me-2"></i>Emails Sent</span>
                        <span class="fw-bold">{{ $reminderSent }} <i class="bi bi-chevron-right small text-muted ms-1"></i></span>
                    </a>
                    <a href="{{ route('schedule.index') }}" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light mb-2 text-decoration-none text-dark">
                        <span class="small fw-semibold"><i class="bi bi-hourglass-split text-warning me-2"></i>Pending Emails</span>
                        <span class="fw-bold">{{ $reminderPending }} <i class="bi bi-chevron-right small text-muted ms-1"></i></span>
                    </a>
                    <a href="{{ route('responses.index') }}" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light mb-2 text-decoration-none text-dark">
                        <span class="small fw-semibold"><i class="bi bi-reply-all text-primary me-2"></i>Customer Responses</span>
                        <span class="fw-bold">{{ $reminderResponded }} <i class="bi bi-chevron-right small text-muted ms-1"></i></span>
                    </a>
                    <a href="{{ route('contracts.index') }}" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light mb-2 text-decoration-none text-dark">
                        <span class="small fw-semibold"><i class="bi bi-calendar-x text-danger me-2"></i>Expiring (30 Days)</span>
                        <span class="fw-bold">{{ $expiringContracts }} <i class="bi bi-chevron-right small text-muted ms-1"></i></span>
                    </a>
                    <a href="{{ route('customers.index') }}" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light text-decoration-none text-dark">
                        <span class="small fw-semibold"><i class="bi bi-person-exclamation text-secondary me-2"></i>Customers w/o Contract</span>
                        <span class="fw-bold">{{ $noContract }} <i class="bi bi-chevron-right small text-muted ms-1"></i></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.color = '#64748b';

    const modernTooltip = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#e2e8f0',
        borderColor: 'rgba(148, 163, 184, 0.2)',
        borderWidth: 1,
        padding: 12,
        cornerRadius: 10,
        displayColors: true,
        boxPadding: 6,
        usePointStyle: true
    };

    // 1. Smooth Area + Dashed Line Chart (Regions) with Filter
    const regionLabels = @json($regionStats->pluck('name'));
    const regionSites = @json($regionStats->pluck('sites_count'));
    const regionContracts = @json($regionStats->pluck('contracts_count'));

    const regionCtx = document.getElementById('regionChart');
    if (regionCtx) {
        const ctx = regionCtx.getContext('2d');
        const areaGradient = ctx.createLinearGradient(0, 0, 0, 260);
        areaGradient.addColorStop(0, 'rgba(59, 130, 246, 0.28)');
        areaGradient.addColorStop(1, 'rgba(59, 130, 246, 0.01)');

        const regionChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: regionLabels.length ? regionLabels : ['No Data'],
                datasets: [
                    {
                        label: 'Sites',
                        data: regionSites.length ? regionSites : [0],
                        borderColor: '#3b82f6',
                        backgroundColor: areaGradient,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.42,
                        pointRadius: 4,
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#3b82f6',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Contracts',
                        data: regionContracts.length ? regionContracts : [0],
                        borderColor: '#0f172a',
                        backgroundColor: 'transparent',
                        borderWidth: 2.5,
                        borderDash: [6, 5],
                        fill: false,
                        tension: 0.42,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#ff6b35',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'line',
                            boxWidth: 18,
                            padding: 16,
                            font: { size: 12, weight: '600' }
                        }
                    },
                    tooltip: modernTooltip
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { size: 11, weight: '500' }, color: '#475569' }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#e2e8f0', tickLength: 0 },
                        ticks: { precision: 0, padding: 8, font: { size: 11 }, color: '#64748b' }
                    }
                }
            }
        });

        document.querySelectorAll('#regionChartFilters button').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#regionChartFilters button').forEach(b => {
                    b.classList.remove('btn-dark', 'active');
                    b.classList.add('btn-outline-secondary');
                });
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-dark', 'active');

                const filter = btn.dataset.filter;
                regionChart.data.datasets[0].hidden = (filter === 'contracts');
                regionChart.data.datasets[1].hidden = (filter === 'sites');
                regionChart.update();
            });
        });
    }

    // 2. Thick Ring Chart with Percentage Labels, Center 100% & Filter
    const onTrack = Math.max(0, {{ $totalContracts }} - {{ $overduePpms }} - {{ $upcomingPpms }});
    const ppmBaseLabels = ['Overdue', 'Due Next 30 Days', 'On Track', 'Expiring Soon'];
    const ppmBaseData = [{{ $overduePpms }}, {{ $upcomingPpms }}, onTrack, {{ $expiringContracts }}];
    const ppmBaseColors = ['#ef4444', '#f59e0b', '#10b981', '#0f172a'];
    const ppmTotal = ppmBaseData.reduce((a, b) => a + b, 0) || 1;
    let centerLabelTop = '100%';
    let centerLabelSub = 'ALL STATUSES';

    const centerTextPlugin = {
        id: 'centerText',
        afterDraw(chart) {
            const { ctx, chartArea } = chart;
            if (!chartArea) return;
            const cx = (chartArea.left + chartArea.right) / 2;
            const cy = (chartArea.top + chartArea.bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '800 28px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
            ctx.fillStyle = '#0f172a';
            ctx.fillText(centerLabelTop, cx, cy - 6);
            ctx.font = '600 10px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
            ctx.fillStyle = '#64748b';
            ctx.fillText(centerLabelSub, cx, cy + 16);
            ctx.restore();
        }
    };

    const ppmCtx = document.getElementById('ppmStatusChart');
    if (ppmCtx) {
        const ppmChart = new Chart(ppmCtx, {
            type: 'doughnut',
            data: {
                labels: ppmBaseLabels.map((l, i) => `${l} (${((ppmBaseData[i] / ppmTotal) * 100).toFixed(0)}%)`),
                datasets: [{
                    data: [...ppmBaseData],
                    backgroundColor: [...ppmBaseColors],
                    hoverBackgroundColor: ['#dc2626', '#d97706', '#059669', '#1e293b'],
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    borderRadius: 6,
                    hoverOffset: 8
                }]
            },
            plugins: [centerTextPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            font: { size: 11, weight: '600' },
                            color: '#334155'
                        }
                    },
                    tooltip: {
                        ...modernTooltip,
                        callbacks: {
                            label(context) {
                                const value = context.raw || 0;
                                const pct = ((value / ppmTotal) * 100).toFixed(1);
                                return ` ${ppmBaseLabels[context.dataIndex] ?? context.label}: ${value} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });

        const ppmFilter = document.getElementById('ppmChartFilter');
        if (ppmFilter) {
            ppmFilter.addEventListener('change', () => {
                const val = ppmFilter.value;
                if (val === 'all') {
                    ppmChart.data.datasets[0].backgroundColor = [...ppmBaseColors];
                    centerLabelTop = '100%';
                    centerLabelSub = 'ALL STATUSES';
                } else {
                    const idx = parseInt(val, 10);
                    ppmChart.data.datasets[0].backgroundColor = ppmBaseColors.map((c, i) => i === idx ? c : '#e2e8f0');
                    centerLabelTop = `${((ppmBaseData[idx] / ppmTotal) * 100).toFixed(0)}%`;
                    centerLabelSub = ppmBaseLabels[idx].toUpperCase();
                }
                ppmChart.update();
            });
        }
    }
});
</script>
</x-app-layout>
