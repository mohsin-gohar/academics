<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'fee_structure_id',
        'invoice_number',
        'title',
        'amount',
        'discount_amount',
        'discount_reason',
        'due_date',
        'status',
        'issued_at',
        'paid_at',
        'payment_method',
        'transaction_ref',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'due_date' => 'date',
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(InvoiceInstallment::class)->orderBy('installment_number');
    }

    public function getNetAmountAttribute(): float
    {
        $gross = (int) round((float) $this->amount * 100);
        $discount = (int) round((float) ($this->discount_amount ?? 0) * 100);

        return max(0, $gross - $discount) / 100;
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (int) round($this->net_amount * 100) - (int) round((float) $this->payments->sum('amount') * 100)) / 100;
    }

    public const STATUSES = ['unpaid', 'paid', 'overdue', 'cancelled'];
}
