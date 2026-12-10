<?php

namespace App\Services\Finance;

use App\Mail\PaymentConfirmationMail;
use App\Models\Finance\Receipt;
use App\Models\Invoice;
use App\Models\MpesaStkRequest;
use App\Models\Payment;
use App\Support\ModuleMail;
use App\Services\Sidebar\PortalSidebarBroadcastService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentService
{
    public function __construct(
        protected StudentAccountService $accounts,
        protected StudentFinanceService $studentFinance,
        protected LedgerService $ledger,
        protected MpesaSettingsService $mpesaSettings,
        protected MpesaDarajaService $mpesaDaraja,
        protected FinanceAuditService $audit,
        protected PortalSidebarBroadcastService $sidebarBroadcast,
    ) {}

    /**
     * @param  array{amount: float, payment_method: string, payment_reference?: string|null, transaction_channel_ref?: string|null, payment_date?: string|null, payment_account_code?: string|null}  $data
     */
    public function recordPayment(Invoice $invoice, array $data, int $recordedByStaffId, bool $sendConfirmation = true): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $recordedByStaffId, $sendConfirmation) {
            /** @var Invoice $invoice */
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $invoice->loadMissing(['studentAccount', 'student.applicant', 'student.user']);

            // Finance banks the money the student actually handed over. Anything above
            // this invoice's balance is kept as the student's excess payment, and the
            // next invoice raised deducts it before asking for cash again.
            $amount = round((float) $data['amount'], 2);
            abort_if($amount <= 0, 422, 'Payment amount must be greater than zero.');

            $applied = round(min($amount, max((float) $invoice->balance, 0)), 2);
            $excess = round($amount - $applied, 2);

            $method = (string) $data['payment_method'];
            $reference = $data['payment_reference'] ?? null;

            // Absorb rapid double-submits of the same payment.
            $recentDuplicate = Payment::query()
                ->where('invoice_id', $invoice->id)
                ->where('amount', $amount)
                ->where('payment_method', $method)
                ->where('status', 'SUCCESS')
                ->where('recorded_by', $recordedByStaffId)
                ->when($reference, fn ($q) => $q->where('payment_reference', $reference))
                ->where('created_at', '>=', now()->subSeconds(90))
                ->orderByDesc('id')
                ->first();

            if ($recentDuplicate) {
                return $recentDuplicate->loadMissing(['invoice', 'student.applicant', 'student.user']);
            }

            if (! empty($reference)) {
                $byReference = Payment::query()
                    ->where('payment_reference', $reference)
                    ->where('status', 'SUCCESS')
                    ->first();
                if ($byReference) {
                    return $byReference->loadMissing(['invoice', 'student.applicant', 'student.user']);
                }
            }

            $payment = Payment::query()->create([
                'payment_number' => $this->nextPaymentNumber(),
                'invoice_id' => $invoice->id,
                'student_account_id' => $invoice->student_account_id,
                'student_id' => $invoice->student_id,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'payment_method' => $method,
                'payment_reference' => $reference,
                'transaction_channel_ref' => $data['transaction_channel_ref'] ?? null,
                'status' => 'SUCCESS',
                'is_reconciled' => 1,
                'reconciled_by' => $recordedByStaffId,
                'reconciled_at' => now(),
                'recorded_by' => $recordedByStaffId,
            ]);

            $newPaid = round((float) $invoice->amount_paid + $applied, 2);
            $newBalance = round((float) $invoice->amount - $newPaid, 2);

            $invoice->update([
                'amount_paid' => $newPaid,
                'balance' => max($newBalance, 0),
                'status' => $newBalance <= 0 ? 'paid' : 'partial',
                'payment_gateway_ref' => $data['transaction_channel_ref'] ?? $invoice->payment_gateway_ref,
            ]);

            $this->ledger->postStudentPayment(
                $amount,
                $payment->payment_number,
                $payment->payment_method,
                $recordedByStaffId,
                $payment->payment_date,
                $data['payment_account_code'] ?? null,
            );
            $this->accounts->recalculate($invoice->studentAccount);

            $this->sidebarBroadcast->broadcastStudentFinance($invoice->student);

            if (! Receipt::where('payment_id', $payment->id)->exists()) {
                $receiptNumber = 'RCP-' . now()->format('Y') . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
                Receipt::create([
                    'receipt_number' => $receiptNumber,
                    'payment_id' => $payment->id,
                    'invoice_id' => $payment->invoice_id,
                    'student_account_id' => $payment->student_account_id,
                    'student_id' => $payment->student_id,
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'payment_reference' => $payment->payment_reference,
                    'issued_by' => $recordedByStaffId,
                ]);
            }

            try {
                $this->studentFinance->autoGenerateInstallmentPlan($payment, $recordedByStaffId);
            } catch (Throwable $e) {
                Log::warning('Failed to auto-generate installment plan for payment '.$payment->payment_number.': '.$e->getMessage());
            }

            if ($sendConfirmation) {
                try {
                    $this->sendConfirmation($payment->fresh(['invoice', 'student.applicant', 'student.user']));
                } catch (Throwable $e) {
                    Log::warning('Payment recorded but confirmation email failed: '.$e->getMessage(), [
                        'payment_id' => $payment->id,
                    ]);
                }
            }

            $this->audit->log('finance.payment.recorded', 'payments', $payment->id, null, [
                'payment_number' => $payment->payment_number,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'applied_to_invoice' => $applied,
                'excess_to_student_account' => $excess,
                'payment_method' => $payment->payment_method,
            ]);

            if ($invoice->status === 'paid' || $invoice->invoice_type === 'application') {
                try {
                    app(\App\Services\ApplicationFeeService::class)->syncFromInvoice(
                        $invoice->fresh(),
                        $payment->payment_reference ?: $payment->payment_number
                    );
                } catch (Throwable $e) {
                    Log::warning('Payment recorded but application fee sync failed: '.$e->getMessage(), [
                        'payment_id' => $payment->id,
                        'invoice_id' => $invoice->id,
                    ]);
                }
            }

            return $payment;
        }, 3);
    }

    /**
     * Correct a payment Finance already recorded. The money stays the student's: the
     * bill re-opens or closes to match the new figure, the ledger follows the
     * difference, and the account is recalculated so the excess still reads right.
     *
     * @param  array{amount: float, payment_method: string, payment_reference?: string|null, payment_date?: string|null}  $data
     */
    public function amendPayment(Payment $payment, array $data, int $recordedByStaffId): Payment
    {
        return DB::transaction(function () use ($payment, $data, $recordedByStaffId) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);
            abort_if($amount <= 0, 422, 'Payment amount must be greater than zero.');

            $previous = [
                'amount' => round((float) $locked->amount, 2),
                'payment_method' => (string) $locked->payment_method,
                'payment_reference' => $locked->payment_reference,
                'payment_date' => $locked->payment_date?->toDateString(),
            ];

            $invoice = $locked->invoice_id
                ? Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail()
                : null;

            $locked->update([
                'amount' => $amount,
                'payment_method' => (string) $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'payment_date' => $data['payment_date'] ?? $previous['payment_date'] ?? now()->toDateString(),
            ]);

            if ($invoice) {
                // A bill's paid total is the cash in plus any excess the invoice absorbed
                // when it was raised, so that credit is kept and only this payment moves.
                $others = round((float) Payment::query()
                    ->where('invoice_id', $invoice->id)
                    ->where('id', '!=', $locked->id)
                    ->where('status', 'SUCCESS')
                    ->sum('amount'), 2);
                $creditApplied = round(max((float) $invoice->amount_paid - round($others + $previous['amount'], 2), 0), 2);
                $applied = round(min($amount, max((float) $invoice->amount - $creditApplied - $others, 0)), 2);
                $paid = round($creditApplied + $others + $applied, 2);
                $balance = round((float) $invoice->amount - $paid, 2);

                $invoice->update([
                    'amount_paid' => $paid,
                    'balance' => max($balance, 0),
                    'status' => match (true) {
                        $balance <= 0 => 'paid',
                        $paid > 0 => 'partial',
                        default => 'issued',
                    },
                ]);

                $this->accounts->recalculate($invoice->studentAccount ?? $locked->studentAccount);
                $this->sidebarBroadcast->broadcastStudentFinance($locked->student);
            } elseif ($locked->studentAccount) {
                $this->accounts->recalculate($locked->studentAccount);
                $this->sidebarBroadcast->broadcastStudentFinance($locked->student);
            }

            $delta = round($amount - $previous['amount'], 2);
            if (strtolower($previous['payment_method']) !== strtolower((string) $locked->payment_method)) {
                // The money lands in a different till, so move the whole entry and post
                // the corrected figure rather than only the difference.
                $this->ledger->postPaymentAmendment(-$previous['amount'], $locked->payment_number, $previous['payment_method'], $recordedByStaffId);
                $this->ledger->postPaymentAmendment($amount, $locked->payment_number, $locked->payment_method, $recordedByStaffId);
            } elseif (abs($delta) >= 0.01) {
                $this->ledger->postPaymentAmendment($delta, $locked->payment_number, $locked->payment_method, $recordedByStaffId);
            }

            Receipt::query()->where('payment_id', $locked->id)->update([
                'amount' => $amount,
                'payment_method' => $locked->payment_method,
                'payment_reference' => $locked->payment_reference,
            ]);

            $this->audit->log('finance.payment.amended', 'payments', $locked->id, $previous, [
                'payment_number' => $locked->payment_number,
                'amount' => $amount,
                'payment_method' => $locked->payment_method,
                'payment_reference' => $locked->payment_reference,
                'payment_date' => $locked->payment_date?->toDateString(),
            ]);

            return $locked->fresh(['invoice', 'student.applicant', 'student.user']);
        }, 3);
    }

    public function initiateMpesaPayment(Invoice $invoice, float $amount, string $phoneNumber, int $studentId): MpesaStkRequest
    {
        abort_unless($invoice->isPayable(), 422, 'This invoice is not open for payment.');
        abort_unless($this->mpesaSettings->isEnabled(), 422, 'M-Pesa payments are not enabled. Configure them under Finance → M-Pesa settings.');
        $this->ledger->validateStudentPaymentAccounts('mpesa');

        $payAmount = round(min($amount, (float) $invoice->balance), 2);
        abort_if($payAmount <= 0, 422, 'Nothing left to pay on this invoice.');

        $normalizedPhone = $this->mpesaDaraja->normalizePhone($phoneNumber);

        $recentPending = MpesaStkRequest::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', MpesaStkRequest::STATUS_PENDING)
            ->where('created_at', '>=', now()->subMinutes(3))
            ->exists();

        abort_if($recentPending, 422, 'An M-Pesa prompt is already pending for this invoice. Check your phone or wait a moment.');

        $accountReference = substr($this->mpesaSettings->accountReferencePrefix().'-'.$invoice->invoice_number, 0, 12);
        $description = 'TICH '.str_replace('_', ' ', $invoice->invoice_type);

        $stkRequest = MpesaStkRequest::query()->create([
            'invoice_id' => $invoice->id,
            'student_id' => $studentId,
            'amount' => $payAmount,
            'phone' => $normalizedPhone,
            'account_reference' => $accountReference,
            'status' => MpesaStkRequest::STATUS_PENDING,
        ]);

        try {
            $response = $this->mpesaDaraja->stkPush(
                $payAmount,
                $normalizedPhone,
                $accountReference,
                $description,
            );

            $stkRequest->update([
                'merchant_request_id' => $response['merchant_request_id'],
                'checkout_request_id' => $response['checkout_request_id'],
            ]);

            $invoice->update([
                'payment_gateway_ref' => $response['checkout_request_id'],
            ]);
        } catch (Throwable $e) {
            $stkRequest->update([
                'status' => MpesaStkRequest::STATUS_FAILED,
                'result_desc' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }

        return $stkRequest->fresh(['invoice']);
    }

    private function sendConfirmation(Payment $payment): void
    {
        $email = $payment->student?->applicant?->email
            ?? $payment->student?->user?->email;

        if (! $email) {
            return;
        }

        try {
            ModuleMail::send(ModuleMail::FINANCE, $email, new PaymentConfirmationMail($payment));
        } catch (Throwable $e) {
            Log::error('Failed to send payment confirmation email', [
                'payment_id' => $payment->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function nextPaymentNumber(): string
    {
        $latestId = (int) Payment::query()->max('id');

        return 'PAY-'.now()->format('Ymd').'-'.str_pad((string) ($latestId + 1), 5, '0', STR_PAD_LEFT);
    }
}
