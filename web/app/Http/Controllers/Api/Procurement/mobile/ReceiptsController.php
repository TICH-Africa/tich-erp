<?php

namespace App\Http\Controllers\Api\Procurement\mobile;

use App\Http\Controllers\Api\Procurement\mobile\Concerns\PaginatesMobileProcurementLists;
use App\Http\Controllers\Controller;
use App\Models\ProcurementReceipt;
use App\Models\Supplier;
use App\Services\Procurement\ProcurementMobilePortalService;
use App\Services\Procurement\ProcurementReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptsController extends Controller
{
    use PaginatesMobileProcurementLists;

    public function __construct(
        protected ProcurementMobilePortalService $portal,
        protected ProcurementReceiptService $receipts,
    ) {}

    public function formOptions(): JsonResponse
    {
        $suppliers = Supplier::query()
            ->orderBy('supplier_name')
            ->limit(120)
            ->get(['id', 'supplier_name'])
            ->map(fn (Supplier $s) => [
                'id' => $s->id,
                'name' => $s->supplier_name,
            ])
            ->values();

        return response()->json([
            'suppliers' => $suppliers,
            'payment_methods' => [
                ['value' => 'cash', 'label' => 'Cash'],
                ['value' => 'mpesa', 'label' => 'M-Pesa'],
                ['value' => 'card', 'label' => 'Card'],
                ['value' => 'bank', 'label' => 'Bank transfer'],
                ['value' => 'other', 'label' => 'Other'],
            ],
            'max_files' => ProcurementReceiptService::MAX_FILES,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->toString();

        $query = ProcurementReceipt::query()
            ->select(['id', 'receipt_number', 'vendor_name', 'receipt_date', 'amount', 'currency', 'payment_method', 'supplier_id', 'created_at'])
            ->with('supplier:id,supplier_name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('receipt_number', 'like', "%{$search}%")
                        ->orWhere('vendor_name', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at');

        return $this->paginatedItemsResponse(
            $request,
            $query,
            fn (ProcurementReceipt $r) => $this->portal->serializeReceiptListItem($r),
        );
    }

    public function show(ProcurementReceipt $receipt): JsonResponse
    {
        return response()->json($this->portal->serializeReceipt($receipt));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(array_merge(
            $this->receipts->detailValidationRules(),
            $this->receipts->fileValidationRules(),
        ));
        unset($validated['files']);

        $receipt = $this->receipts->createFromRequest($request, $validated);

        return response()->json(
            $this->portal->serializeReceipt($receipt->fresh(['supplier', 'recordedByStaff'])),
            201,
        );
    }

    public function update(Request $request, ProcurementReceipt $receipt): JsonResponse
    {
        $validated = $request->validate(array_merge(
            $this->receipts->detailValidationRules(),
            [
                'files' => ['nullable', 'array', 'max:'.ProcurementReceiptService::MAX_FILES],
                'files.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:10240'],
                'remove_file_paths' => ['nullable', 'array', 'max:'.ProcurementReceiptService::MAX_FILES],
                'remove_file_paths.*' => ['string', 'max:500'],
            ],
        ));
        unset($validated['files'], $validated['remove_file_paths']);

        $receipt = $this->receipts->updateFromRequest($request, $receipt, $validated);

        return response()->json($this->portal->serializeReceipt($receipt));
    }
}