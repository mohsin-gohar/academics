<?php
/**
 * Academics Multi-Tenant Core
 * ---------------------------
 * School context, cross-tenant isolation guards, role helpers,
 * database-backed cache and secure auto-login tokens.
 */

require_once __DIR__ . '/functions.php';

/* -------------------------------------------------------------------------
 * School context
 * ---------------------------------------------------------------------- */

function tenant_pdo(): ?PDO {
    global $pdo;
    return $pdo instanceof PDO ? $pdo : null;
}

function currentSchoolId(): ?int {
    startSecureSession();
    if (!empty($_SESSION['school_id'])) {
        return (int)$_SESSION['school_id'];
    }
    return null;
}

function currentSchool(?PDO $pdo = null): ?array {
    static $cache = [];
    $pdo = $pdo ?: tenant_pdo();
    $sid = currentSchoolId();
    if (!$pdo || !$sid) return null;
    if (!array_key_exists($sid, $cache)) {
        $st = $pdo->prepare("SELECT s.*, ss.public_page_title, ss.public_page_description, ss.allow_parent_auto_login, ss.session_timeout_minutes
                             FROM schools s LEFT JOIN school_settings ss ON ss.school_id = s.id
                             WHERE s.id = ? LIMIT 1");
        $st->execute([$sid]);
        $cache[$sid] = $st->fetch() ?: null;
    }
    return $cache[$sid];
}

function school_by_id(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function school_by_code(PDO $pdo, string $code, bool $activeOnly = true): ?array {
    $sql = "SELECT s.*, ss.public_page_title, ss.public_page_description
            FROM schools s LEFT JOIN school_settings ss ON ss.school_id = s.id
            WHERE s.school_code = ?" . ($activeOnly ? " AND s.is_active = 1" : "") . " LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute([$code]);
    return $st->fetch() ?: null;
}

function isParent(): bool {
    return hasRole('parent');
}

function isTenantUser(): bool {
    return isLoggedIn() && !isSuperAdmin() && currentSchoolId() !== null;
}

function requireParent(): void {
    requireAuth();
    if (!isParent()) {
        http_response_code(403);
        header('Location: ' . getBasePath() . 'errors/403.php');
        exit;
    }
}

/** Roles that are scoped to a single school. */
function tenant_scoped_roles(): array {
    return ['school_admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager', 'teacher', 'student', 'parent', 'admin'];
}

/**
 * Build a SQL scope fragment for a school-owned column.
 * No signed-in school means no rows. Platform admins do not inherit every tenant.
 *
 * @return array{0:string,1:array}
 */
function school_scope(string $column, ?PDO $pdo = null): array {
    $sid = currentSchoolId();
    if ($sid === null || (int)$sid <= 0) {
        return ['1=0', []];
    }
    return ["$column = ?", [(int)$sid]];
}

/**
 * Append school scope to an existing WHERE array.
 */
function apply_school_scope(array &$where, array &$params, string $column, ?PDO $pdo = null): void {
    [$frag, $bind] = school_scope($column, $pdo);
    $where[] = $frag;
    foreach ($bind as $b) $params[] = $b;
}

/**
 * Stop cross-school access to a single record.
 */
function require_record_school(array $record, string $column = 'school_id'): void {
    $recordSchool = isset($record[$column]) ? (int)$record[$column] : 0;
    if (!can_access_school($recordSchool > 0 ? $recordSchool : null)) {
        http_response_code(403);
        header('Location: ' . getBasePath() . 'errors/403.php');
        exit;
    }
}

/** True when the record belongs to the current actor's school. */
function can_access_school(?int $schoolId): bool {
    $sid = currentSchoolId();
    return $schoolId !== null && $sid !== null && (int)$schoolId === (int)$sid;
}

/** Role-aware post-login destination. */
function tenant_home_for_role(string $role): string {
    switch ($role) {
        case 'super_admin':
            return 'dashboard.php';
        case 'school_admin':
        case 'admin':
            return 'school-admin/dashboard.php';
        case 'principal':
            return 'dashboard/principal.php';
        case 'accountant':
            return 'dashboard/accountant.php';
        case 'hr_manager':
            return 'dashboard/hr-manager.php';
        case 'librarian':
            return 'dashboard/librarian.php';
        case 'transport_manager':
            return 'dashboard/transport-manager.php';
        case 'parent':
            return 'parent/dashboard.php';
        case 'teacher':
            return 'dashboard/teacher.php';
        case 'student':
            return 'dashboard/student.php';
        default:
            return 'dashboard.php';
    }
}

/** Validate a CSS hex colour from tenant input. */
function tenant_safe_color(?string $color, string $fallback = '#4f46e5'): string
{
    return ($color && preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) ? $color : $fallback;
}

function tenant_role_label(string $role): string {
    $map = [
        'super_admin' => 'Super Admin',
        'school_admin' => 'School Admin',
        'admin' => 'Administrator',
        'principal' => 'Principal',
        'accountant' => 'Accountant',
        'hr_manager' => 'HR Manager',
        'librarian' => 'Librarian',
        'transport_manager' => 'Transport Manager',
        'teacher' => 'Teacher',
        'student' => 'Student',
        'parent' => 'Parent / Guardian',
    ];
    return $map[$role] ?? ucfirst($role);
}

/* -------------------------------------------------------------------------
 * Database-backed cache for multi-instance deployments
 * ---------------------------------------------------------------------- */

require_once __DIR__ . '/tenant_cache.php';

function cache_set(string $key, $value, int $ttl = 604800): bool { return TenantCache::set($key, $value, $ttl); }
function cache_get(string $key) { return TenantCache::get($key); }
function cache_forget(string $key): void { TenantCache::forget($key); }

/* -------------------------------------------------------------------------
 * Auto-login tokens (single-use, hashed at rest, 7-day expiry)
 * ---------------------------------------------------------------------- */

function tenant_user_cache_upsert(PDO $pdo, array $user): void
{
    $cacheKey = 'user:' . (int)$user['id'];
    $st = $pdo->prepare("INSERT INTO user_redis_cache (user_id, school_id, email, role, cache_key, last_login)
                         VALUES (?,?,?,?,?,NOW())
                         ON DUPLICATE KEY UPDATE school_id = VALUES(school_id), email = VALUES(email),
                                                 role = VALUES(role), last_login = NOW()");
    $st->execute([
        (int)$user['id'],
        $user['school_id'] !== null ? (int)$user['school_id'] : null,
        $user['email'],
        $user['role'],
        $cacheKey,
    ]);

    $meta = [
        'user_id' => (int)$user['id'],
        'school_id' => $user['school_id'] !== null ? (int)$user['school_id'] : null,
        'role' => $user['role'],
        'email' => $user['email'],
        'name' => $user['full_name'],
        'last_login' => date('c'),
    ];
    cache_set($cacheKey, $meta, 604800);
}

/**
 * Create a single-use auto-login token. Only its SHA-256 hash is stored.
 */
function create_auto_login_token(PDO $pdo, int $userId, int $ttl = 604800): ?string
{
    $st = $pdo->prepare("SELECT id FROM user_redis_cache WHERE user_id = ? LIMIT 1");
    $st->execute([$userId]);
    if (!$st->fetchColumn()) return null;

    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $st = $pdo->prepare("UPDATE user_redis_cache SET token_hash = ?, token_expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE user_id = ?");
    $st->execute([$hash, $ttl, $userId]);
    return $token;
}

/**
 * Is auto-login permitted for this role at this school?
 *
 * `school_settings.allow_parent_auto_login` is an explicit school-admin
 * decision; when it is set to 0 a parent token must not create a session.
 * Other roles are not affected by that setting.
 */
function auto_login_allowed_for_role(PDO $pdo, ?int $schoolId, string $role): bool
{
    if ($role !== 'parent' || $schoolId === null) {
        return true;
    }
    try {
        $st = $pdo->prepare("SELECT allow_parent_auto_login FROM school_settings WHERE school_id = ? LIMIT 1");
        $st->execute([$schoolId]);
        $allowed = $st->fetchColumn();
        return $allowed === false || (int)$allowed === 1;
    } catch (Throwable $e) {
        // Fail closed for the optional feature when the setting cannot be read.
        error_log('auto-login setting lookup failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Validate + consume an auto-login token atomically.
 *
 * Returns the joined cache/user row, including the user's CURRENT
 * `session_version`, so the caller can never pin a stale version into the
 * new session. The token is invalidated in the same transaction.
 */
function consume_auto_login_token(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $hash = hash('sha256', $token);
    $hasVersion = dbTableHasColumn($pdo, 'users', 'session_version');

    $ownsTransaction = !$pdo->inTransaction();
    try {
        if ($ownsTransaction) $pdo->beginTransaction();

        $columns = 'c.*, u.full_name, u.is_active, u.must_change_password, u.school_id, u.role, u.email';
        if ($hasVersion) {
            $columns .= ', u.session_version';
        }
        $st = $pdo->prepare("SELECT {$columns}
                             FROM user_redis_cache c
                             JOIN users u ON u.id = c.user_id
                             WHERE c.token_hash = ? AND c.token_expires_at > NOW()
                             LIMIT 1 FOR UPDATE");
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if (!$row || (int)$row['is_active'] !== 1) {
            if ($ownsTransaction) $pdo->rollBack();
            return null;
        }

        $schoolId = $row['school_id'] !== null ? (int)$row['school_id'] : null;
        if ($schoolId !== null) {
            $school = school_by_id($pdo, $schoolId);
            $accessible = $school !== null && (function_exists('saas_school_is_accessible')
                ? saas_school_is_accessible($school)
                : ((int)($school['is_active'] ?? 1) === 1
                    && !in_array(strtolower((string)($school['status'] ?? 'active')), ['suspended', 'disabled', 'expired', 'cancelled', 'past_due'], true)));
            if (!$accessible || !auto_login_allowed_for_role($pdo, $schoolId, (string)$row['role'])) {
                if ($ownsTransaction) $pdo->rollBack();
                return null;
            }
        }

        // Single use: invalidate before the caller can act on the row.
        $pdo->prepare("UPDATE user_redis_cache SET token_hash = NULL, token_expires_at = NULL WHERE id = ?")
            ->execute([(int)$row['id']]);

        if ($ownsTransaction) $pdo->commit();
        return $row;
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        error_log('auto-login token consumption failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Turn a consumed auto-login row into an authenticated session.
 *
 * The session version always comes from the authoritative user row returned
 * by consume_auto_login_token(), never from the client. Session fixation
 * protection is preserved by regenerating the id first.
 */
function establish_auto_login_session(array $row): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    // CLI test runners may have produced output already; regeneration is only
    // meaningful (and possible) before headers are sent.
    if (!headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id']    = (int)$row['user_id'];
    $_SESSION['user_name']  = (string)$row['full_name'];
    $_SESSION['user_email'] = (string)$row['email'];
    $_SESSION['user_role']  = (string)$row['role'];
    $_SESSION['logged_in']  = true;
    $_SESSION['last_activity'] = time();
    $_SESSION['remember_me'] = true;
    $_SESSION['must_change_password'] = ((int)($row['must_change_password'] ?? 0) === 1);
    $_SESSION['session_version'] = (int)($row['session_version'] ?? 1);
    $_SESSION['auto_login_attempts'] = 0;

    if ($row['school_id'] !== null) {
        $_SESSION['school_id'] = (int)$row['school_id'];
    } else {
        unset($_SESSION['school_id']);
    }
}

/* -------------------------------------------------------------------------
 * Audit logging with tenant awareness
 * ---------------------------------------------------------------------- */

function tenant_log(PDO $pdo, string $action, ?string $entityType = null, ?int $entityId = null, ?string $description = null): void
{
    if (!isLoggedIn()) return;
    try {
        $st = $pdo->prepare("INSERT INTO activity_logs (user_id, school_id, action, entity_type, entity_id, description, ip_address, user_agent)
                             VALUES (?,?,?,?,?,?,?,?)");
        $st->execute([
            (int)$_SESSION['user_id'],
            currentSchoolId(),
            $action,
            $entityType,
            $entityId,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('tenant_log failed: ' . $e->getMessage());
    }
}
