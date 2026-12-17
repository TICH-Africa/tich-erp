<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\ProcurementReceipt;
use App\Models\Supplier;
use App\Services\Procurement\ProcurementReceiptService;
use App\Services\StoredFileService;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProcurementReceiptController extends Controller
{
    public function __construct(
        protected ProcurementReceiptService $receipts,
        protected StoredFileService $files,
    ) {}

    public function index(Request $request): View
    {
        $query = ProcurementReceipt::query()->with(['supplier', 'recordedByStaff']);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('vendor_name', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $receipts = $query->orderByDesc('created_at')->paginate(Pagination::perPage($request))->withQueryString();

        return view('procurement.receipts.index', compact('receipts'));
    }

    public function create(): View
    {
        return view('procurement.receipts.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(array_merge(
            $this->receipts->detailValidationRules(),
            $this->receipts->fileValidationRules(),
        ));
        unset($validated['files']);

        $receipt = $this->receipts->createFromRequest($request, $validated);

        return redirect()
            ->route('procurement.receipts.show', $receipt)
            ->with('status', 'Receipt saved successfully.');
    }

    public function show(ProcurementReceipt $receipt): View
    {
        $receipt->load(['supplier', 'recordedByStaff']);

        $fileUrls = [];
        foreach ($receipt->file_paths ?? [] as $path) {
            $fileUrls[] = [
                'path' => $path,
                'url' => $this->files->url($path),
                'is_pdf' => str_ends_with(strtolower($path), '.pdf'),
            ];
        }

        return view('procurement.receipts.show', compact('receipt', 'fileUrls'));
    }

    public function edit(ProcurementReceipt $receipt): View
    {
        $receipt->load(['supplier']);

        return view('procurement.receipts.edit', array_merge(
            $this->formOptions(),
            compact('receipt'),
        ));
    }

    public function update(Request $request, ProcurementReceipt $receipt): RedirectResponse
    {
        $rules = array_merge(
            $this->receipts->detailValidationRules(),
            [
                'files' => ['nullable', 'array', 'max:'.ProcurementReceiptService::MAX_FILES],
                'files.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:10240'],
            ],
            [
                'remove_file_paths' => ['nullable', 'array', 'max:'.ProcurementReceiptService::MAX_FILES],
                'remove_file_paths.*' => ['string', 'max:500'],
            ],
        );

        $validated = $request->validate($rules);
        unset($validated['files'], $validated['remove_file_paths']);

        $this->receipts->updateFromRequest($request, $receipt, $validated);

        return redirect()
            ->route('procurement.receipts.show', $receipt)
            ->with('status', 'Receipt updated successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'suppliers' => Supplier::query()->orderBy('supplier_name')->get(['id', 'supplier_name']),
            'paymentMethods' => [
                'cash' => 'Cash',
                'mpesa' => 'M-Pesa',
                'card' => 'Card',
                'bank' => 'Bank transfer',
                'other' => 'Other',
            ],
        ];
    }
}