<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/public_calendar.php';
require_once __DIR__ . '/../includes/tenant.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$passed = $failed = 0;
function verify(string $name, bool $condition): void {
    global $passed, $failed;
    echo ($condition ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $condition ? $passed++ : $failed++;
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE school_events (id INTEGER PRIMARY KEY, school_id INTEGER, title TEXT,
            event_type TEXT, description TEXT, event_date TEXT, end_date TEXT,
            is_holiday INTEGER, status TEXT)");
$db->exec("INSERT INTO school_events VALUES
    (1, 1, 'First show', 'Function', 'A', '2090-01-01', NULL, 0, 'Upcoming'),
    (2, 1, 'First holiday', 'Holiday', NULL, '2090-01-02', NULL, 0, 'Upcoming'),
    (3, 1, 'First exam', 'Exam', NULL, '2090-01-03', NULL, 0, 'Upcoming'),
    (4, 1, 'Cancelled event', 'Function', NULL, '2090-01-04', NULL, 0, 'Cancelled'),
    (5, 2, 'Second school secret', 'Function', NULL, '2090-01-01', NULL, 0, 'Upcoming')");
$a = public_calendar_data($db, 1);
verify('Calendar scopes rows to the selected school; excludes cancelled', array_column($a['events'], 'title') === ['First show','First holiday','First exam']);
verify('Counts reflect the scoped published records', [$a['totalCount'],$a['holidayCount'],$a['functionCount'],$a['examCount']] === [3,1,1,1]);
$b = public_calendar_data($db, 1, 'Holiday');
verify('Holiday filter includes holiday-type records even when the marker is unset', array_column($b['events'], 'title') === ['First holiday']);
verify('Filter preserves total counts', [$b['totalCount'],$b['examCount']] === [3,1]);
verify('No selected school means no event disclosure', public_calendar_data($db, null)['events'] === []);
verify('Invalid zero school means no event disclosure', public_calendar_data($db, 0)['events'] === []);
verify('Different school sees only its records', array_column(public_calendar_data($db, 2)['events'],'title') === ['Second school secret']);
verify('Generic filter URL keeps query syntax valid', public_calendar_filter_url(null, 'Exam') === 'public_events.php?type=Exam');
verify('Selected filter URL preserves school', public_calendar_filter_url(['school_code'=>'SCH001'], 'Exam') === 'public_events.php?code=SCH001&type=Exam');
verify('Filter URL safely encodes special characters', public_calendar_filter_url(['school_code'=>'A&B'], 'Exam') === 'public_events.php?code=A%26B&type=Exam');
$session = auto_login_session_data([
    'user_id'=>7, 'full_name'=>'Synthetic parent', 'email'=>'qa@example.invalid',
    'role'=>'parent', 'school_id'=>1, 'session_version'=>23, 'must_change_password'=>1
]);
verify('Auto-login hydrates live non-default session revision', $session['session_version'] === 23);
verify('Auto-login restores tenant and actor identity', $session['school_id'] === 1 && $session['user_role'] === 'parent' && $session['user_id'] === 7);
verify('Password change requirement is preserved', $session['must_change_password'] === true);
verify('Fresh authentication resets attempts and sets activity', $session['auto_login_attempts'] === 0 && $session['last_activity'] > 0 && $session['logged_in']);
verify('Fresh session does not carry old actor-specific security state', !isset($session['csrf_token'], $session['old_user_id']));
echo "$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
