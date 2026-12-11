<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Support\AppCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerToSupplierService
{
    public function __construct(private LedgerService $ledgerService) {}

    /**
     * Move an existing Customer (and all of its ledgers/transactions) into a
     * Supplier record atomically, consolidating transactions onto a single
     * primary non-loan supplier ledger and deleting the obsolete customer row.
     *
     * Idempotent: if the customer no longer exists and a Supplier with that
     * name already exists, returns `already_migrated` without error.
     *
     * @return array{
     *   status: string,
     *   supplier_id: int|null,
     *   supplier_code: string|null,
     *   supplier_ledger_id: int|null,
     *   customer_id: int|null,
     *   transactions_moved: int,
     *   ledgers_removed: int,
     *   current_balance: float|null
     * }
     */
    public function migrate(string $customerName = 'Muthu An'): array
    {
        $normalized = Str::lower(trim(preg_replace('/\s+/', ' ', $customerName)));

        $result = DB::transaction(function () use ($normalized) {
            $customer = Customer::whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
                ->orderBy('id')
                ->first();

            $existingSupplier = Supplier::whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
                ->orderBy('id')
                ->first();

            if (! $customer) {
                return [
                    'status'             => $existingSupplier ? 'already_migrated' : 'not_found',
                    'supplier_id'        => $existingSupplier?->id,
                    'supplier_code'      => $existingSupplier?->supplier_code,
                    'supplier_ledger_id' => null,
                    'customer_id'        => null,
                    'transactions_moved' => 0,
                    'ledgers_removed'    => 0,
                    'current_balance'    => $existingSupplier ? (float) $existingSupplier->current_balance : null,
                ];
            }

            if ($existingSupplier) {
                $supplier = $existingSupplier;
                if ((float) $supplier->opening_balance == 0.0 && (float) $customer->opening_balance != 0.0) {
                    $supplier->opening_balance = $customer->opening_balance;
                    $supplier->save();
                }
            } else {
                $nextNum = (int) Supplier::count() + 1;
                do {
                    $code = 'SUPP-' . str_pad((string) $nextNum, 5, '0', STR_PAD_LEFT);
                    $nextNum++;
                } while (Supplier::where('supplier_code', $code)->exists());

                $supplier = Supplier::create([
                    'supplier_code'   => $code,
                    'name'            => trim($customer->name),
                    'phone'           => $customer->phone ?: '0000000000',
                    'email'           => $customer->email,
                    'address'         => $customer->address,
                    'opening_balance' => (float) $customer->opening_balance,
                    'current_balance' => 0,
                    'status'          => 'active',
                    'created_by'      => $customer->created_by,
                ]);
            }

            $supplierLedger = $this->ledgerService->primaryLedgerFor('supplier', $supplier->id);
            if ($supplierLedger->is_loan) {
                $supplierLedger->is_loan = false;
                $supplierLedger->save();
            }

            $oldLedgerIds = Ledger::where('customer_id', $customer->id)->pluck('id')->all();
            $movedCount   = 0;

            if (! empty($oldLedgerIds)) {
                $movedCount = Transaction::whereIn('ledger_id', $oldLedgerIds)
                    ->update(['ledger_id' => $supplierLedger->id]);

                Ledger::whereIn('id', $oldLedgerIds)->delete();
            }

            // Re-point any reminders belonging to this customer safely? Reminders only have customer_id (nullable=false cascade),
            // so deleting the customer removes only empty/customer-scoped rows cleanly.
            $customer->delete();

            $this->ledgerService->recalculate($supplierLedger);
            $supplier->refresh();

            return [
                'status'             => 'migrated',
                'supplier_id'        => $supplier->id,
                'supplier_code'      => $supplier->supplier_code,
                'supplier_ledger_id' => $supplierLedger->id,
                'customer_id'        => $customer->id,
                'transactions_moved' => $movedCount,
                'ledgers_removed'    => count($oldLedgerIds),
                'current_balance'    => (float) $supplier->current_balance,
            ];
        });

        AppCache::bump();

        return $result;
    }
}
