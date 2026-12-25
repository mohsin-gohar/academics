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

    public static function outstanding(int $schoolId, ?array $students = null): float
    {
        $open = static::where('school_id', $schoolId)->whereIn('status', ['unpaid', 'overdue'])
            ->when($students !== null, fn ($query) => $query->whereIn('student_id', $students));
        $paid = Payment::where('school_id', $schoolId)->whereIn('invoice_id', (clone $open)->select('id'))
            ->sum('amount');

        return round((float) $open->sum('amount') - (float) $paid, 2);
    }

    public function getBalanceAttribute(): float
    {
        $paid = array_key_exists('payments_sum_amount', $this->attributes)
            ? $this->payments_sum_amount : $this->payments->sum('amount');

        return max(0, round((float) $this->amount - (float) $paid, 2));
    }

    public const STATUSES = ['unpaid', 'paid', 'overdue', 'cancelled'];
}
