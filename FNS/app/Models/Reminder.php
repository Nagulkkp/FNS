<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    /** @use HasFactory<\Database\Factories\ReminderFactory> */
    use BelongsToSheet, HasFactory;

    protected $fillable = [
        'sheet_id',
        'customer_id',
        'message',
        'reminder_date',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'reminder_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'pending')
            ->whereDate('reminder_date', '>=', today());
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
            ->whereDate('reminder_date', '<', today());
    }
}
