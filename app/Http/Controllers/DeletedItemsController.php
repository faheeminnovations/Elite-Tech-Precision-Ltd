<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DeletedItemsController extends Controller
{
    private const MODEL_MAP = [
        'customer' => [
            'class' => Customer::class,
            'label' => 'Customer',
            'badge' => 'primary',
        ],
        'site' => [
            'class' => CustomerSite::class,
            'label' => 'Site / Branch',
            'badge' => 'info',
        ],
        'door' => [
            'class' => Door::class,
            'label' => 'Door / Asset',
            'badge' => 'secondary',
        ],
        'contract' => [
            'class' => Contract::class,
            'label' => 'Contract / PPM',
            'badge' => 'warning',
        ],
    ];

    public function index(Request $request): View
    {
        $type = $request->input('type', 'all');
        $search = trim((string) $request->input('search', ''));

        $counts = [
            'customer' => Customer::onlyTrashed()->count(),
            'site' => CustomerSite::onlyTrashed()->count(),
            'door' => Door::onlyTrashed()->count(),
            'contract' => Contract::onlyTrashed()->count(),
        ];
        $counts['all'] = array_sum($counts);

        $items = collect();

        if ($type === 'all' || $type === 'customer') {
            $q = Customer::onlyTrashed();
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('region', 'like', "%{$search}%");
                });
            }
            foreach ($q->latest('deleted_at')->get() as $m) {
                $items->push([
                    'type' => 'customer',
                    'type_label' => 'Customer',
                    'badge' => 'primary',
                    'id' => $m->id,
                    'title' => $m->name,
                    'subtitle' => trim(collect([$m->region, $m->email, $m->phone])->filter()->implode(' · ')),
                    'deleted_at' => $m->deleted_at,
                ]);
            }
        }

        if ($type === 'all' || $type === 'site') {
            $q = CustomerSite::onlyTrashed()->with(['customer' => fn ($c) => $c->withTrashed()]);
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('site_name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('area', 'like', "%{$search}%");
                });
            }
            foreach ($q->latest('deleted_at')->get() as $m) {
                $items->push([
                    'type' => 'site',
                    'type_label' => 'Site / Branch',
                    'badge' => 'info',
                    'id' => $m->id,
                    'title' => $m->site_name,
                    'subtitle' => trim(collect([$m->customer?->name, $m->area, $m->address])->filter()->implode(' · ')),
                    'deleted_at' => $m->deleted_at,
                ]);
            }
        }

        if ($type === 'all' || $type === 'door') {
            $q = Door::onlyTrashed()->with(['customerSite' => fn ($s) => $s->withTrashed()]);
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('door_name', 'like', "%{$search}%")
                        ->orWhere('door_type', 'like', "%{$search}%")
                        ->orWhere('location_details', 'like', "%{$search}%");
                });
            }
            foreach ($q->latest('deleted_at')->get() as $m) {
                $items->push([
                    'type' => 'door',
                    'type_label' => 'Door / Asset',
                    'badge' => 'secondary',
                    'id' => $m->id,
                    'title' => $m->door_name,
                    'subtitle' => trim(collect([$m->customerSite?->site_name, $m->door_type, $m->location_details])->filter()->implode(' · ')),
                    'deleted_at' => $m->deleted_at,
                ]);
            }
        }

        if ($type === 'all' || $type === 'contract') {
            $q = Contract::onlyTrashed()->with(['customer' => fn ($c) => $c->withTrashed()]);
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('contract_ref', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('site_name', 'like', "%{$search}%");
                });
            }
            foreach ($q->latest('deleted_at')->get() as $m) {
                $items->push([
                    'type' => 'contract',
                    'type_label' => 'Contract / PPM',
                    'badge' => 'warning',
                    'id' => $m->id,
                    'title' => $m->contract_ref ?: "Contract #{$m->id}",
                    'subtitle' => trim(collect([$m->customer?->name ?? $m->customer_name, $m->site_name, $m->frequency])->filter()->implode(' · ')),
                    'deleted_at' => $m->deleted_at,
                ]);
            }
        }

        $sorted = $items->sortByDesc('deleted_at')->values();

        $perPage = 25;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginated = new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('settings.deleted-items', [
            'items' => $paginated,
            'counts' => $counts,
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        if (! isset(self::MODEL_MAP[$type])) {
            abort(404);
        }

        $modelClass = self::MODEL_MAP[$type]['class'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $record->restore();

        return back()->with('success', self::MODEL_MAP[$type]['label'] . ' has been restored successfully.');
    }

    public function forceDelete(string $type, int $id): RedirectResponse
    {
        if (! isset(self::MODEL_MAP[$type])) {
            abort(404);
        }

        $modelClass = self::MODEL_MAP[$type]['class'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $record->forceDelete();

        return back()->with('success', self::MODEL_MAP[$type]['label'] . ' has been permanently deleted.');
    }
}
