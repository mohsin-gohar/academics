<?php
/** Regression tests for real legacy PHP HTTP routes. Run only against disposable fixtures. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !in_array(strtolower((string)getenv('APP_ENV')), ['test','testing'], true)) {
    fwrite(STDERR, "Run only in APP_ENV=test using an allowlisted fixture database.\n");
    exit(1);
}
$base = rtrim((string)getenv('ACADEMICS_BASE'), '/');
$host = parse_url($base, PHP_URL_HOST);
if (!in_array($host, ['127.0.0.1','localhost','::1'], true) || parse_url($base, PHP_URL_SCHEME) !== 'http') {
    fwrite(STDERR, "Use a loopback HTTP fixture server.\n");
    exit(1);
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/saas.php';
require_once __DIR__ . '/fixtures.php';

$passes = $failures = 0;
$jars = [];
function newJar(): string {
    global $jars;
    $jar = tempnam(sys_get_temp_dir(), 'academics_fixture_');
    $jars[] = $jar;
    return $jar;
}
register_shutdown_function(static function () use (&$jars) {
    foreach ($jars as $jar) @unlink($jar);
});
function request(string $path, string $jar, ?array $fields = null): array {
    global $base;
    $ch = curl_init($base . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
    ]);
    if ($fields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $response = curl_exec($ch);
    if ($response === false) throw new RuntimeException('HTTP transport failed: ' . curl_error($ch));
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $size);
    $body = substr($response, $size);
    preg_match('/^Location:\s*(.+)$/mi', $header, $m);
    return ['status'=>$status, 'body'=>$body, 'location'=>trim($m[1] ?? '')];
}
function check(string $note, bool $condition): void {
    global $passes, $failures;
    if ($condition) { $passes++; echo "PASS $note\n"; }
    else { $failures++; echo "FAIL $note\n"; }
}
function cleanPage(array $result, int $status): bool {
    return $result['status'] === $status && !preg_match('/(?:Fatal error|Parse error|Uncaught (?:Error|Exception)|Warning:|Notice:|Deprecated:)/i', $result['body']);
}
$jar = newJar();
$contact = request('contact.php', $jar);
check('Contact renders HTTP 200 without PHP warnings', cleanPage($contact, 200) && str_contains($contact['body'], 'Contact us'));
preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $contact['body'], $m);
$csrf = $m[1] ?? '';
check('Contact has session-backed CSRF token', strlen($csrf) === 64);
$rejected = request('contact_process.php', $jar, ['csrf_token'=>'invalid','redirect'=>'contact']);
check('Bad CSRF is rejected', $rejected['status'] === 302 && str_contains($rejected['location'], 'contact_error='));
$flash = request('contact.php?contact_error=' . rawurlencode('<script>fixture</script>'), $jar);
check('Contact error is rendered with HTML escaping', cleanPage($flash, 200) && str_contains($flash['body'], '&lt;script&gt;fixture&lt;/script&gt;') && !str_contains($flash['body'], '<script>fixture</script>'));
$msgEmail = 'portal-regression-' . bin2hex(random_bytes(8)) . '@example.invalid';
$sent = request('contact_process.php', $jar, [
    'csrf_token'=>$csrf, 'redirect'=>'contact', 'name'=>'Synthetic QA Sender',
    'email'=>$msgEmail, 'subject'=>'QA test', 'message'=>'Synthetic regression fixture, no outbound mail.',
]);
check('Valid contact request redirects to success', $sent['status'] === 302 && str_contains($sent['location'], 'contact_success=1'));
$st = $pdo->prepare('SELECT COUNT(*) FROM contact_messages WHERE email=?');
$st->execute([$msgEmail]);
check('Contact creates exactly one synthetic row', (int)$st->fetchColumn() === 1);
$st = $pdo->prepare('DELETE FROM contact_messages WHERE email=?');
$st->execute([$msgEmail]);

$generic = request('public_events.php', newJar());
check('Generic calendar safely requests school selection', cleanPage($generic, 200) && str_contains($generic['body'], 'Select a school') && !str_contains($generic['body'], 'Second School Event'));
$events = request('public_events.php?code=SCH001', newJar());
check('Calendar shows school-owned fixture only', cleanPage($events, 200) && str_contains($events['body'], 'Test School Event') && !str_contains($events['body'], 'Second School Event'));
$events2 = request('public_events.php?code=SCH002&type=Function', newJar());
check('Calendar filter preserves selected school', cleanPage($events2, 200) && str_contains($events2['body'], 'Second School Event') && !str_contains($events2['body'], 'Test School Event'));
$holiday = request('public_events.php?code=SCH001&type=Holiday', newJar());
check('Calendar category filter excludes other categories', cleanPage($holiday, 200) && !str_contains($holiday['body'], 'Test School Event'));
$invalid = request('public_events.php?code=INVALID-FIXTURE', newJar());
check('Unknown school returns safe 404', cleanPage($invalid, 404) && !str_contains($invalid['body'], 'Test School Event'));
$invalidArray = request('public_events.php?code[]=SCH001', newJar());
check('Malformed school parameter returns safe 404', cleanPage($invalidArray, 404));

$user = $pdo->query("SELECT * FROM users WHERE email='parent@sch001.com'")->fetch();
if (!$user) throw new RuntimeException('Expected synthetic parent is missing.');
$parentId = (int)$user['id'];
$version = (int)$user['session_version'];
$oldSetting = (int)$pdo->query('SELECT allow_parent_auto_login FROM school_settings WHERE school_id=1')->fetchColumn();
try {
    $pdo->exec('UPDATE school_settings SET allow_parent_auto_login=1 WHERE school_id=1');
    $pdo->prepare('UPDATE users SET session_version=? WHERE id=?')->execute([$version + 5, $parentId]);
    tenant_user_cache_upsert($pdo, $user);
    $token = create_auto_login_token($pdo, $parentId, 300);
    if (!is_string($token)) throw new RuntimeException('Unable to issue synthetic token.');
    $parentJar = newJar();
    $authed = request('auth/auto_login.php?token=' . urlencode($token), $parentJar);
    check('Parent auto-login redirects to parent dashboard', $authed['status'] === 302 && str_contains($authed['location'], 'parent/dashboard.php'));
    $dashboard = request('parent/dashboard.php', $parentJar);
    check('Parent session uses live session_version and linked child', cleanPage($dashboard, 200) && str_contains($dashboard['body'], 'Test Student') && !str_contains($dashboard['body'], 'Second School Student'));
    $replay = request('auth/auto_login.php?token=' . urlencode($token), newJar());
    check('Auto-login token replay fails', $replay['status'] === 302 && str_contains($replay['location'], 'login.php'));
    $pdo->prepare('UPDATE users SET session_version=session_version+1 WHERE id=?')->execute([$parentId]);
    $revoked = request('parent/dashboard.php', $parentJar);
    check('Session revision change still revokes old parent session', $revoked['status'] === 302 && str_contains($revoked['location'], 'session_revoked'));
    $pdo->exec('UPDATE school_settings SET allow_parent_auto_login=0 WHERE school_id=1');
    $disabledToken = create_auto_login_token($pdo, $parentId, 300);
    if (!is_string($disabledToken)) throw new RuntimeException('Unable to issue synthetic disabled-school token.');
    $disabled = request('auth/auto_login.php?token=' . urlencode($disabledToken), newJar());
    check('School setting disables parent auto-login', $disabled['status'] === 302 && str_contains($disabled['location'], 'Auto-login+is+disabled'));
    $malformedToken = request('auth/auto_login.php?token[]=abc', newJar());
    check('Malformed token is rejected without PHP TypeError', $malformedToken['status'] === 302 && str_contains($malformedToken['location'], 'Invalid+auto-login+token'));
} finally {
    $pdo->prepare('UPDATE users SET session_version=? WHERE id=?')->execute([$version, $parentId]);
    $pdo->prepare('UPDATE school_settings SET allow_parent_auto_login=? WHERE school_id=1')->execute([$oldSetting]);
    $pdo->prepare('UPDATE user_redis_cache SET token_hash=NULL, token_expires_at=NULL WHERE user_id=?')->execute([$parentId]);
}
echo "$passes passed, $failures failed\n";
exit($failures ? 1 : 0);
