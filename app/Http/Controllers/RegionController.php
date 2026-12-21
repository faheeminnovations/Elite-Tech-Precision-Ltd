<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegionRequest;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(): View
    {
        $regions = Region::withCount(['customers', 'customerSites', 'contracts', 'services'])
            ->orderBy('name')
            ->get();

        return view('regions.index', compact('regions'));
    }

    public function store(RegionRequest $request): RedirectResponse
    {
        Region::create($request->validated());

        return back()->with('success', 'Region created successfully.');
    }

    public function update(RegionRequest $request, Region $region): RedirectResponse
    {
        $region->update($request->validated());

        return back()->with('success', 'Region updated successfully.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        $region->delete();

        return back()->with('success', 'Region deleted successfully.');
    }
}
