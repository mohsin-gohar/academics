<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Explicit recognition of the verified historical Academics deployment ledger. */
final class HostedMigrationLineage
{
    public const PRIOR = [
        '2026_12_13_000001_add_messaging_columns_and_assignments',
        '2026_12_15_000001_add_must_change_password_and_session_version_default_to_users_table',
        '2026_12_15_000002_create_password_reset_tokens_table',
        '2026_12_15_000003_scope_students_email_unique_to_school',
        '2026_12_20_000001_add_payment_request_id',
    ];

    public const BRIDGE = '2026_12_25_000004_reconcile_known_hosted_lineage';

    public static function index(string $table, string $name, array $columns): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $name
            && $i['unique'] && $i['columns'] === $columns);
    }

    public static function hasScopedStudentNumber(): bool
    {
        return collect(Schema::getIndexes('students'))->contains(fn ($i) => $i['unique'] && $i['columns'] === ['school_id','student_number']);
    }

    public static function priorSchemaMatches(): bool
    {
        if (!Schema::hasColumns('users',['must_change_password','session_version'])
            || !Schema::hasColumns('messages',['subject','receiver_type'])
            || !Schema::hasTable('assignments') || !Schema::hasTable('assignment_submissions')
            || !Schema::hasColumns('password_reset_tokens',['email','token','created_at'])
            || !Schema::hasColumns('payments',['request_id','idempotency_key'])) return false;
        return self::index('students','students_school_id_email_unique',['school_id','email'])
            && self::index('payments','payments_school_id_request_id_unique',['school_id','request_id'])
            && self::index('payments','uq_payment_submission',['school_id','idempotency_key']);
    }

    public static function recognizedAndReconciled(array $extra, array $ran): bool
    {
        if (array_diff(self::PRIOR,$extra) || array_diff($extra,self::PRIOR) || !in_array(self::BRIDGE,$ran,true)) return false;
        return self::priorSchemaMatches() && self::hasScopedStudentNumber()
            && !self::index('students','students_student_number_unique',['student_number'])
            && !DB::table('payments')->whereNotNull('request_id')
                ->where(fn($q)=>$q->whereNull('idempotency_key')->orWhereColumn('idempotency_key','!=','request_id'))->exists();
    }
}
