<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToSchool;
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

    public function getBalanceAttribute(): float
    {
        $paid = array_key_exists('paid_total', $this->attributes)
            ? $this->paid_total
            : $this->payments->sum('amount');

        return max(0.0, round((float) $this->amount - (float) $paid, 2));
    }

    public static function outstandingForSchool(int $schoolId): float
    {
        $open = static::where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->select('amount')
            ->withSum('payments as paid_total', 'amount');

        $balance = \Illuminate\Support\Facades\DB::query()->fromSub($open, 'open_invoices')
            ->selectRaw('SUM(amount - COALESCE(paid_total, 0)) AS outstanding')
            ->value('outstanding');
        return round((float) $balance, 2);
    }

    public const STATUSES = ['unpaid', 'paid', 'overdue', 'cancelled'];
}
