<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Tenant isolation for every model that carries a school_id column.
 *
 * Applying this trait adds a global query scope that restricts all reads to
 * the tenant bound to the current context (container binding
 * 'tenant.school_id', set by the EnforceSession middleware; falls back to the
 * authenticated user's school). When no tenant is bound — guests, platform
 * super admins, CLI workers — nothing is filtered, matching the previous
 * explicit-scoping behaviour while closing forgotten query sites.
 *
 * A new model inherits the current school. Existing models keep their
 * original ownership, and instance writes require matching ownership.
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('tenantSchool', function (Builder $builder) {
            $schoolId = static::boundSchoolId();

            if ($schoolId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('school_id'), $schoolId);
            }
        });

        static::saving(function (Model $model) {
            $schoolId = static::boundSchoolId();
            if ($schoolId === null) {
                return;
            }

            if (! $model->exists && $model->school_id === null) {
                $model->school_id = $schoolId;
            }

            if ((int) $model->school_id !== $schoolId
                || ($model->exists && (int) $model->getRawOriginal('school_id') !== $schoolId)) {
                throw new AuthorizationException('The record belongs to another school.');
            }
        });

        static::deleting(function (Model $model) {
            $schoolId = static::boundSchoolId();
            if ($schoolId !== null && (int) $model->getRawOriginal('school_id') !== $schoolId) {
                throw new AuthorizationException('The record belongs to another school.');
            }
        });
    }

    /**
     * Find a record across all tenants, for explicit authorization checks.
     *
     * Resolvers and form-request authorize() steps must see records from any
     * school so they can answer 403 for a cross-tenant id instead of a 404
     * caused by the global scope. Nothing found this way may be written to
     * without passing the saving/deleting ownership checks above.
     */
    public static function findForAuthorization(mixed $id): ?static
    {
        return static::query()->withoutGlobalScope('tenantSchool')->find($id);
    }

    /**
     * The tenant this request belongs to, or null when unscoped (guest,
     * platform super admin, console context without a binding).
     */
    public static function boundSchoolId(): ?int
    {
        if (app()->bound('tenant.school_id')) {
            $bound = app('tenant.school_id');

            if ($bound !== null && $bound !== '') {
                return (int) $bound;
            }

            return null;
        }

        $user = auth()->user();

        if ($user !== null && ! $user->isSuperAdmin() && $user->school_id !== null) {
            return (int) $user->school_id;
        }

        return null;
    }
}
