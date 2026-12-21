<x-app-layout>
@php
    $regions = \App\Models\Region::orderBy('name')->get();
@endphp

<style>
    .ce-wrap { max-width: 920px; margin: 0 auto; }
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
</div>
</x-app-layout>
