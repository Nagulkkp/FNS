<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_no' => $this->transaction_no,
            'ledger_id' => $this->ledger_id,
            'transaction_type' => $this->transaction_type,
            'amount' => (float) $this->amount,
            'payment_method' => $this->payment_method,
            'transaction_date' => $this->transaction_date?->format('Y-m-d'),
            'collected_at' => $this->collected_at?->toIso8601String(),
            'collector_lat' => $this->collector_lat !== null ? (float) $this->collector_lat : null,
            'collector_lng' => $this->collector_lng !== null ? (float) $this->collector_lng : null,
            'note' => $this->note,
            'created_at' => $this->created_at,
        ];
    }
}
