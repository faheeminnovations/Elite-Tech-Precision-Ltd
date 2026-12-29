<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PpmReport;
use App\Models\PpmReportAttachment;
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
            'completed_time' => ['nullable', 'string', 'max:20'],
            'engineer_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:completed,attended_not_completed'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'operative_name' => ['nullable', 'string', 'max:255'],
            'operative_signature' => ['nullable', 'string'],
            'customer_signer_name' => ['nullable', 'string', 'max:255'],
            'customer_signature' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,doc,docx,txt,csv,xls,xlsx', 'max:512000'],
        ]);

        $data = [
            'customer_id' => $customer->id,
            'site_id' => $validated['site_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'completed_date' => $validated['completed_date'],
            'completed_time' => $validated['completed_time'] ?? null,
            'engineer_name' => $validated['engineer_name'] ?? null,
            'status' => $validated['status'],
            'summary' => $validated['summary'] ?? null,
            'operative_name' => $validated['operative_name'] ?? null,
            'operative_signature' => $validated['operative_signature'] ?? null,
            'customer_signer_name' => $validated['customer_signer_name'] ?? null,
            'customer_signature' => $validated['customer_signature'] ?? null,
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
        $uploadedCount = $this->saveMultipleAttachments($request, $report);

        $names = [];
        if ($report->attachment_name) {
            $names[] = $report->attachment_name;
        }
        if ($uploadedCount > 0) {
            $names[] = "{$uploadedCount} file(s)";
        }

        $msg = ! empty($names)
            ? 'PPM report saved with attachment: ' . implode(', ', $names)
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
            'completed_time' => ['nullable', 'string', 'max:20'],
            'engineer_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:completed,attended_not_completed'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'operative_name' => ['nullable', 'string', 'max:255'],
            'operative_signature' => ['nullable', 'string'],
            'customer_signer_name' => ['nullable', 'string', 'max:255'],
            'customer_signature' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,doc,docx,txt,csv,xls,xlsx', 'max:512000'],
        ]);

        $data = [
            'site_id' => $validated['site_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'completed_date' => $validated['completed_date'],
            'completed_time' => $validated['completed_time'] ?? null,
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
        $this->saveMultipleAttachments($request, $ppmReport);

        return redirect()
            ->to(route('customers.show', $ppmReport->customer_id) . '#ppm-reports')
            ->with('success', 'PPM report updated successfully.');
    }

    public function downloadAttachment(PpmReportAttachment $attachment)
    {
        $fullPath = storage_path('app/public/' . $attachment->file_path);
        if (! file_exists($fullPath)) {
            return back()->with('error', 'Attachment file not found.');
        }

        return response()->download($fullPath, $attachment->file_name ?: basename($fullPath));
    }

    public function destroyAttachment(PpmReportAttachment $attachment): RedirectResponse
    {
        $fullPath = storage_path('app/public/' . $attachment->file_path);
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
        $customerId = $attachment->report?->customer_id;
        $attachment->delete();

        return redirect()
            ->to(($customerId ? route('customers.show', $customerId) : url()->previous()) . '#ppm-reports')
            ->with('success', 'Attachment deleted successfully.');
    }

    private function saveMultipleAttachments(Request $request, PpmReport $report): int
    {
        $dir = storage_path('app/public/ppm-reports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $count = 0;
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'txt', 'csv', 'xls', 'xlsx'];

        // Standard multipart multiple files: attachments[]
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $originalName = $file->getClientOriginalName();
                $ext = strtolower($file->getClientOriginalExtension());
                if (! in_array($ext, $allowed, true)) {
                    continue;
                }
                $safeFilename = uniqid('ppm_', true) . '.' . $ext;
                $file->move($dir, $safeFilename);
                $report->attachments()->create([
                    'file_path' => 'ppm-reports/' . $safeFilename,
                    'file_name' => $originalName,
                ]);
                $count++;
            }
        }

        // Base64 fallback for multiple files (when server/proxy strips $_FILES)
        $b64List = (array) $request->input('attachments_base64', []);
        $nameList = (array) $request->input('attachments_names', []);
        foreach ($b64List as $idx => $raw) {
            if (! $raw || ! isset($nameList[$idx])) {
                continue;
            }
            $originalName = basename((string) $nameList[$idx]);
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (! in_array($ext, $allowed, true)) {
                continue;
            }
            if (str_contains($raw, ',')) {
                $raw = explode(',', $raw, 2)[1];
            }
            $binary = base64_decode($raw, true);
            if ($binary === false || strlen($binary) === 0) {
                continue;
            }
            $safeFilename = uniqid('ppm_', true) . '.' . $ext;
            file_put_contents($dir . DIRECTORY_SEPARATOR . $safeFilename, $binary);
            $report->attachments()->create([
                'file_path' => 'ppm-reports/' . $safeFilename,
                'file_name' => $originalName,
            ]);
            $count++;
        }

        return $count;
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
