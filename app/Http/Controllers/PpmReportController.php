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
            'summary' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,doc,docx,txt,csv,xls,xlsx', 'max:512000'],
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
            if (! $file->isValid()) {
                return back()
                    ->withInput()
                    ->withErrors(['attachment' => 'File upload failed: ' . $file->getErrorMessage()]);
            }

            $dir = storage_path('app/public/ppm-reports');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            $safeFilename = uniqid('ppm_', true) . ($ext ? '.' . $ext : '');

            $file->move($dir, $safeFilename);
            $data['attachment_path'] = 'ppm-reports/' . $safeFilename;
            $data['attachment_name'] = $originalName;
        } elseif ($request->filled('attachment_base64') && $request->filled('attachment_original_name')) {
            $originalName = basename((string) $request->input('attachment_original_name'));
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'txt', 'csv', 'xls', 'xlsx'];
            if (! in_array($ext, $allowed, true)) {
                return back()->withInput()->withErrors(['attachment' => 'Invalid file type.']);
            }

            $raw = (string) $request->input('attachment_base64');
            if (str_contains($raw, ',')) {
                $raw = explode(',', $raw, 2)[1];
            }
            $binary = base64_decode($raw, true);
            if ($binary === false || strlen($binary) === 0) {
                return back()->withInput()->withErrors(['attachment' => 'Could not decode uploaded file.']);
            }

            $dir = storage_path('app/public/ppm-reports');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $safeFilename = uniqid('ppm_', true) . '.' . $ext;
            file_put_contents($dir . DIRECTORY_SEPARATOR . $safeFilename, $binary);
            $data['attachment_path'] = 'ppm-reports/' . $safeFilename;
            $data['attachment_name'] = $originalName;
        }

        $report = PpmReport::create($data);

        $msg = $report->attachment_name
            ? "PPM report saved with attachment: {$report->attachment_name}"
            : 'PPM report saved (no file was attached/received by server — FILES=' . json_encode(array_keys($_FILES)) . ', err=' . ($_FILES['attachment']['error'] ?? 'none') . ').';

        return redirect()
            ->to(route('customers.show', $customer) . '#ppm-reports')
            ->with('success', $msg);
    }

    public function update(Request $request, PpmReport $ppmReport): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'exists:customer_sites,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'completed_date' => ['required', 'date'],
            'engineer_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:completed,attended_not_completed'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,doc,docx,txt,csv,xls,xlsx', 'max:512000'],
        ]);

        $data = [
            'site_id' => $validated['site_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'completed_date' => $validated['completed_date'],
            'engineer_name' => $validated['engineer_name'] ?? null,
            'status' => $validated['status'],
            'summary' => $validated['summary'] ?? null,
        ];

        $dir = storage_path('app/public/ppm-reports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            if ($file->isValid()) {
                $originalName = $file->getClientOriginalName();
                $ext = strtolower($file->getClientOriginalExtension());
                $safeFilename = uniqid('ppm_', true) . ($ext ? '.' . $ext : '');
                $file->move($dir, $safeFilename);
                $data['attachment_path'] = 'ppm-reports/' . $safeFilename;
                $data['attachment_name'] = $originalName;
            }
        } elseif ($request->filled('attachment_base64') && $request->filled('attachment_original_name')) {
            $originalName = basename((string) $request->input('attachment_original_name'));
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'txt', 'csv', 'xls', 'xlsx'];
            if (in_array($ext, $allowed, true)) {
                $raw = (string) $request->input('attachment_base64');
                if (str_contains($raw, ',')) {
                    $raw = explode(',', $raw, 2)[1];
                }
                $binary = base64_decode($raw, true);
                if ($binary !== false && strlen($binary) > 0) {
                    $safeFilename = uniqid('ppm_', true) . '.' . $ext;
                    file_put_contents($dir . DIRECTORY_SEPARATOR . $safeFilename, $binary);
                    $data['attachment_path'] = 'ppm-reports/' . $safeFilename;
                    $data['attachment_name'] = $originalName;
                }
            }
        }

        $ppmReport->update($data);

        return redirect()
            ->to(route('customers.show', $ppmReport->customer_id) . '#ppm-reports')
            ->with('success', 'PPM report updated successfully.');
    }

    public function download(PpmReport $ppmReport)
    {
        $fullPath = $ppmReport->attachment_path ? storage_path('app/public/' . $ppmReport->attachment_path) : null;
        if (! $fullPath || ! file_exists($fullPath)) {
            return back()->with('error', 'Attachment file not found.');
        }

        return response()->download(
            $fullPath,
            $ppmReport->attachment_name ?: basename($fullPath)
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
