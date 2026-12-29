<x-app-layout>
    <div class="card ef p-3">
        <div class="section-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2>Deleted Items</h2>
                <div class="section-sub">Individual deleted records are kept here for 6 months before automatic permanent removal.</div>
            </div>
            <ul class="nav nav-pills gap-1">
                <li class="nav-item">
                    <a class="nav-link btn-sm py-1 px-3 border text-dark" href="{{ route('settings') }}">
                        <i class="bi bi-gear me-1"></i>General Settings
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active btn-sm py-1 px-3" href="{{ route('settings.deleted-items') }}">
                        <i class="bi bi-trash3 me-1"></i>Deleted Items
                        @if($counts['all'] > 0)
                            <span class="badge bg-white text-primary ms-1">{{ $counts['all'] }}</span>
                        @endif
                    </a>
                </li>
            </ul>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-3 mt-3 mb-2 d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill"></i>
                <span class="fw-semibold">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Filters -->
        <form method="GET" action="{{ route('settings.deleted-items') }}" class="row g-2 align-items-end mt-2 mb-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Search Deleted Records</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search by name, email, ref, county, address...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Record Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="all" @selected($type === 'all')>All Types ({{ $counts['all'] }})</option>
                    <option value="customer" @selected($type === 'customer')>Customers ({{ $counts['customer'] }})</option>
                    <option value="site" @selected($type === 'site')>Sites / Branches ({{ $counts['site'] }})</option>
                    <option value="door" @selected($type === 'door')>Doors / Assets ({{ $counts['door'] }})</option>
                    <option value="contract" @selected($type === 'contract')>Contracts / PPM ({{ $counts['contract'] }})</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1 fw-semibold">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="{{ route('settings.deleted-items') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>

        <!-- Quick Type Pills -->
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('settings.deleted-items', array_filter(['search' => $search])) }}"
               class="btn btn-sm rounded-pill {{ $type === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}">
                All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] }}</span>
            </a>
            <a href="{{ route('settings.deleted-items', array_filter(['type' => 'customer', 'search' => $search])) }}"
               class="btn btn-sm rounded-pill {{ $type === 'customer' ? 'btn-primary' : 'btn-outline-primary' }}">
                Customers <span class="badge bg-white text-primary ms-1">{{ $counts['customer'] }}</span>
            </a>
            <a href="{{ route('settings.deleted-items', array_filter(['type' => 'site', 'search' => $search])) }}"
               class="btn btn-sm rounded-pill {{ $type === 'site' ? 'btn-info text-dark' : 'btn-outline-info text-dark' }}">
                Sites <span class="badge bg-white text-dark ms-1">{{ $counts['site'] }}</span>
            </a>
            <a href="{{ route('settings.deleted-items', array_filter(['type' => 'door', 'search' => $search])) }}"
               class="btn btn-sm rounded-pill {{ $type === 'door' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                Doors / Assets <span class="badge bg-white text-dark ms-1">{{ $counts['door'] }}</span>
            </a>
            <a href="{{ route('settings.deleted-items', array_filter(['type' => 'contract', 'search' => $search])) }}"
               class="btn btn-sm rounded-pill {{ $type === 'contract' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }}">
                Contracts / PPM <span class="badge bg-white text-dark ms-1">{{ $counts['contract'] }}</span>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Type</th>
                        <th>Record</th>
                        <th>Details</th>
                        <th>Deleted On</th>
                        <th>Auto-Delete In</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($items as $item)
                        @php
                            $purgeAt = $item['deleted_at'] ? $item['deleted_at']->copy()->addMonths(6) : null;
                            $daysLeft = $purgeAt ? max(0, (int) now()->diffInDays($purgeAt, false)) : null;
                        @endphp
                        <tr>
                            <td>
                                <span class="badge bg-{{ $item['badge'] }}-subtle text-{{ $item['badge'] === 'warning' ? 'warning-emphasis' : $item['badge'] }}">
                                    {{ $item['type_label'] }}
                                </span>
                            </td>
                            <td class="fw-bold text-dark">{{ $item['title'] }}</td>
                            <td class="text-muted">{{ $item['subtitle'] ?: '—' }}</td>
                            <td>{{ $item['deleted_at'] ? $item['deleted_at']->format('d M Y, H:i') : '—' }}</td>
                            <td>
                                @if($daysLeft !== null)
                                    <span class="badge {{ $daysLeft <= 14 ? 'bg-danger-subtle text-danger' : 'bg-light text-secondary border' }}">
                                        {{ $daysLeft }} day(s)
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('settings.deleted-items.restore', [$item['type'], $item['id']]) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Restore this {{ strtolower($item['type_label']) }}?');">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm py-0 px-2 fw-semibold">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Revert / Restore
                                    </button>
                                </form>
                                <form action="{{ route('settings.deleted-items.destroy', [$item['type'], $item['id']]) }}" method="POST" class="d-inline ms-1"
                                      onsubmit="return confirm('Permanently delete this record? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                        <i class="bi bi-trash3"></i> Delete Permanently
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-trash3 fs-4 d-block mb-1 opacity-50"></i>
                                No deleted items found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="mt-3">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
