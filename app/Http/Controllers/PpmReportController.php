<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PpmReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpmReportController extends Controller
{
    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'exists:customer_sites,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'completed_date' => ['required', 'date'],
            'engineer_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:completed,attended_not_completed'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,txt,csv,xls,xlsx', 'max:10240'],
        ]);

        $data = [
            'customer_id' => $customer->id,
            'site_id' => $validated['site_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'completed_date' => $validated['completed_date'],
            'engineer_name' => $validated['engineer_name'] ?? null,
            'status' => $validated['status'],
            'summary' => $validated['summary'] ?? null,
            'created_by' => auth()->id(),
        ];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $data['attachment_path'] = $file->store('ppm-reports', 'public');
            $data['attachment_name'] = $file->getClientOriginalName();
        }

        PpmReport::create($data);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'PPM completed report recorded successfully.');
    }

    public function download(PpmReport $ppmReport): StreamedResponse|RedirectResponse
    {
        if (! $ppmReport->attachment_path || ! Storage::disk('public')->exists($ppmReport->attachment_path)) {
            return back()->with('error', 'Attachment file not found.');
        }

        return Storage::disk('public')->download(
            $ppmReport->attachment_path,
            $ppmReport->attachment_name ?: basename($ppmReport->attachment_path)
        );
    }

    public function destroy(PpmReport $ppmReport): RedirectResponse
    {
        if ($ppmReport->attachment_path && Storage::disk('public')->exists($ppmReport->attachment_path)) {
            Storage::disk('public')->delete($ppmReport->attachment_path);
        }

        $ppmReport->delete();

        return back()->with('success', 'PPM report deleted successfully.');
    }
}
