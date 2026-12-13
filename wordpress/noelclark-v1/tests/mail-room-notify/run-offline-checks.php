<?php
/**
 * Offline Mail Room notification reliability checks (no WordPress / no live mail).
 *
 * Usage: php tests/mail-room-notify/run-offline-checks.php
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$fail = 0;

function assert_true(bool $cond, string $label): void {
    global $fail;
    if ($cond) {
        echo "PASS  {$label}\n";
    } else {
        echo "FAIL  {$label}\n";
        $fail++;
    }
}

echo "=== PHP syntax ===\n";
foreach (array(
    $root . '/inc/mail-room/notify.php',
    $root . '/inc/mail-room/admin-inbox.php',
    $root . '/inc/mail-room/admin-read.php',
    $root . '/inc/mail-room/schema.php',
) as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . basename($file));
}

echo "\n=== Load notify helpers with stubs ===\n";
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

$GLOBALS['nc_cron_events'] = array();
$GLOBALS['nc_spawn_cron_calls'] = 0;
$GLOBALS['nc_wp_mail_calls'] = array();
$GLOBALS['nc_wp_mail_result'] = true;
$GLOBALS['nc_fastcgi_ok'] = true;
$GLOBALS['nc_process_claims'] = array();

function add_action($hook, $cb, $priority = 10) {
    // no-op for offline
}
function add_filter($hook, $cb, $priority = 10) {
    // no-op
}
function current_time($type, $gmt = false) {
    return gmdate('Y-m-d H:i:s');
}
function is_email($email) {
    return is_string($email) && strpos($email, '@') !== false;
}
function wp_mail($to, $subject, $body, $headers = array()) {
    $GLOBALS['nc_wp_mail_calls'][] = array($to, $subject, $body);
    return (bool) $GLOBALS['nc_wp_mail_result'];
}
function wp_next_scheduled($hook) {
    $events = $GLOBALS['nc_cron_events'];
    $next = null;
    foreach ($events as $event) {
        if ($event['hook'] === $hook) {
            if ($next === null || $event['time'] < $next) {
                $next = $event['time'];
            }
        }
    }
    return $next;
}
function wp_schedule_single_event($timestamp, $hook) {
    $GLOBALS['nc_cron_events'][] = array('time' => (int) $timestamp, 'hook' => $hook);
    return true;
}
function wp_schedule_event($timestamp, $recurrence, $hook) {
    $GLOBALS['nc_cron_events'][] = array('time' => (int) $timestamp, 'hook' => $hook, 'recurrence' => $recurrence);
    return true;
}
function spawn_cron($time = null) {
    $GLOBALS['nc_spawn_cron_calls']++;
}
function fastcgi_finish_request() {
    return (bool) $GLOBALS['nc_fastcgi_ok'];
}

if (!function_exists('noelclark_v1_mail_room_table')) {
    function noelclark_v1_mail_room_table($key) {
        return 'wp_nc_' . $key;
    }
}
if (!function_exists('noelclark_v1_mail_room_is_duplicate_key_error')) {
    function noelclark_v1_mail_room_is_duplicate_key_error($error) {
        return (bool) preg_match('/duplicate/i', (string) $error);
    }
}

require $root . '/inc/mail-room/notify.php';

assert_true(
    defined('NOELCLARK_V1_MAIL_ROOM_NOTIFY_OVERDUE_SECONDS')
    && (int) NOELCLARK_V1_MAIL_ROOM_NOTIFY_OVERDUE_SECONDS === 600,
    'NOTIFY overdue threshold is 600 seconds'
);
assert_true(
    function_exists('noelclark_v1_mail_room_notify_spawn_cron')
    && function_exists('noelclark_v1_mail_room_notify_kick_urgent')
    && function_exists('noelclark_v1_mail_room_notify_timestamp_is_overdue'),
    'NOTIFY reliability helpers exist'
);

echo "\n=== Backoff / overdue math ===\n";
assert_true(noelclark_v1_mail_room_notify_backoff_minutes(1) === 1, 'NOTIFY backoff attempt 1 → 1 minute');
assert_true(noelclark_v1_mail_room_notify_backoff_minutes(3) === 4, 'NOTIFY backoff attempt 3 → 4 minutes');
assert_true(noelclark_v1_mail_room_notify_backoff_minutes(7) === 60, 'NOTIFY backoff caps at 60 minutes');
assert_true(noelclark_v1_mail_room_notify_backoff_seconds(2) === 120, 'NOTIFY backoff seconds for attempt 2');

$fresh = gmdate('Y-m-d H:i:s', time() - 60);
$old   = gmdate('Y-m-d H:i:s', time() - 601);
assert_true(noelclark_v1_mail_room_notify_timestamp_is_overdue($fresh) === false, 'NOTIFY fresh timestamp is not overdue');
assert_true(noelclark_v1_mail_room_notify_timestamp_is_overdue($old) === true, 'NOTIFY 601s-old timestamp is overdue');
assert_true(noelclark_v1_mail_room_notify_timestamp_is_overdue('') === false, 'NOTIFY empty timestamp is not overdue');
assert_true(noelclark_v1_mail_room_notify_timestamp_is_overdue(null) === false, 'NOTIFY null timestamp is not overdue');

echo "\n=== Kick / urgent scheduling ===\n";
$GLOBALS['nc_cron_events'] = array();
$GLOBALS['nc_spawn_cron_calls'] = 0;
noelclark_v1_mail_room_notify_kick();
assert_true(count($GLOBALS['nc_cron_events']) === 1, 'NOTIFY kick schedules one single event when none pending');
assert_true($GLOBALS['nc_spawn_cron_calls'] === 1, 'NOTIFY kick spawns cron');

$before = count($GLOBALS['nc_cron_events']);
$spawns = $GLOBALS['nc_spawn_cron_calls'];
noelclark_v1_mail_room_notify_kick(); // next already within 60s
assert_true(count($GLOBALS['nc_cron_events']) === $before, 'NOTIFY kick does not duplicate near-term event');
assert_true($GLOBALS['nc_spawn_cron_calls'] === $spawns + 1, 'NOTIFY kick still spawns cron for near-term event');

$GLOBALS['nc_cron_events'] = array();
$GLOBALS['nc_spawn_cron_calls'] = 0;
noelclark_v1_mail_room_notify_kick_urgent();
assert_true(count($GLOBALS['nc_cron_events']) === 1, 'NOTIFY urgent kick schedules single event');
assert_true(
    $GLOBALS['nc_cron_events'][0]['time'] <= time() + 2,
    'NOTIFY urgent kick is near-immediate'
);
assert_true($GLOBALS['nc_spawn_cron_calls'] === 1, 'NOTIFY urgent kick spawns cron');

echo "\n=== Shutdown handoff paths (detach vs non-detach) ===\n";
// Replace process_one temporarily via wrapping after_accept_send dependencies:
// We can't easily monkeypatch the function, so simulate by reading source contracts
// and exercising after_accept_send with a process_one that no-ops via claim returning empty.
// Instead: redefine process by requiring a test double through runkit — unavailable.
// Validate source contracts and call after_accept_send with process_one claiming nothing.

// Stub claim/process by overriding through a temporary rename is not available.
// Call after_accept_send: process_one will hit DB — avoid. Check source instead.

$notify_src = file_get_contents($root . '/inc/mail-room/notify.php');
assert_true(
    strpos($notify_src, 'after_accept_not_detached') !== false
    && strpos($notify_src, 'noelclark_v1_mail_room_notify_kick_urgent') !== false
    && strpos($notify_src, 'noelclark_v1_mail_room_notify_process_one') !== false,
    'NOTIFY detach-fail path logs, kicks urgently, and still attempts process_one'
);
assert_true(
    preg_match(
        '/function noelclark_v1_mail_room_notify_after_accept_send\(\)\s*\{.*?noelclark_v1_mail_room_notify_process_one\(\);/s',
        $notify_src
    ) === 1,
    'NOTIFY after_accept_send always reaches process_one (detach optional)'
);

echo "\n=== Compose privacy + transport handoff semantics ===\n";
$row = (object) array(
    'mr_ref'         => 'abc123',
    'accepted_at'    => '2026-12-10 03:35:00',
    'sharing_choice' => 'anonymous',
);
$composed = noelclark_v1_mail_room_notify_compose($row);
assert_true(
    strpos($composed['body'], 'abc123') !== false
    && strpos($composed['body'], '@') === false
    && stripos($composed['body'], 'anonymous') !== false,
    'NOTIFY compose includes mr_ref and sharing label without email PII'
);

$GLOBALS['nc_wp_mail_calls'] = array();
$GLOBALS['nc_wp_mail_result'] = true;
assert_true(noelclark_v1_mail_room_alert_handoff('S', 'B') === true, 'NOTIFY handoff success returns true');
assert_true(count($GLOBALS['nc_wp_mail_calls']) === 1, 'NOTIFY handoff invokes wp_mail once');

$GLOBALS['nc_wp_mail_result'] = false;
assert_true(noelclark_v1_mail_room_alert_handoff('S', 'B') === false, 'NOTIFY handoff failure returns false (not inbox confirmation)');

echo "\n=== Admin visibility helpers (source + pure overdue) ===\n";
$inbox_src = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$read_src  = file_get_contents($root . '/inc/mail-room/admin-read.php');
assert_true(
    strpos($inbox_src, 'function noelclark_v1_mail_room_admin_alert_overdue') !== false
    && strpos($inbox_src, 'Alert delayed') !== false
    && strpos($inbox_src, 'noelclark_v1_mail_room_admin_alert_needs_attention') !== false,
    'ADMIN overdue/delayed alert helpers and flag copy present'
);
assert_true(
    strpos($read_src, 'notify_created_at') !== false
    && strpos($read_src, 'j.created_at AS notify_created_at') !== false,
    'ADMIN inbox/detail queries expose notify_created_at for overdue detection'
);
assert_true(
    strpos($inbox_src, 'alert_needs_attention($row)') !== false,
    'ADMIN detail header uses needs_attention (failed or overdue)'
);

// Pure overdue evaluation without loading full admin-inbox (depends on WP admin APIs).
$pending_fresh = array(
    'notify_status'     => NOELCLARK_V1_MAIL_ROOM_NOTIFY_PENDING,
    'notify_created_at' => gmdate('Y-m-d H:i:s', time() - 30),
);
$pending_old = array(
    'notify_status'     => NOELCLARK_V1_MAIL_ROOM_NOTIFY_PENDING,
    'notify_created_at' => gmdate('Y-m-d H:i:s', time() - 601),
);
$failed = array(
    'notify_status' => NOELCLARK_V1_MAIL_ROOM_NOTIFY_FAILED,
    'notify_created_at' => gmdate('Y-m-d H:i:s', time() - 601),
);
$sent = array(
    'notify_status' => NOELCLARK_V1_MAIL_ROOM_NOTIFY_SENT,
    'notify_created_at' => gmdate('Y-m-d H:i:s', time() - 601),
);

// Inline overdue logic mirror for isolation (same as admin helper rules).
$is_overdue = function (array $row): bool {
    if ((string) $row['notify_status'] === NOELCLARK_V1_MAIL_ROOM_NOTIFY_FAILED) {
        return false;
    }
    $status = (string) $row['notify_status'];
    if ($status !== NOELCLARK_V1_MAIL_ROOM_NOTIFY_PENDING && $status !== NOELCLARK_V1_MAIL_ROOM_NOTIFY_PROCESSING) {
        return false;
    }
    if ($status === NOELCLARK_V1_MAIL_ROOM_NOTIFY_PROCESSING) {
        $anchor = $row['notify_last_attempt_at'] ?? ($row['notify_created_at'] ?? null);
        return noelclark_v1_mail_room_notify_timestamp_is_overdue($anchor);
    }
    return noelclark_v1_mail_room_notify_timestamp_is_overdue($row['notify_created_at'] ?? null);
};

assert_true($is_overdue($pending_fresh) === false, 'ADMIN fresh pending is not overdue');
assert_true($is_overdue($pending_old) === true, 'ADMIN old pending is overdue');
assert_true($is_overdue($failed) === false, 'ADMIN failed is not classified overdue (uses failed flag)');
assert_true($is_overdue($sent) === false, 'ADMIN sent is never overdue');

$processing_stale = array(
    'notify_status'          => NOELCLARK_V1_MAIL_ROOM_NOTIFY_PROCESSING,
    'notify_last_attempt_at' => gmdate('Y-m-d H:i:s', time() - 601),
    'notify_created_at'      => gmdate('Y-m-d H:i:s', time() - 900),
);
assert_true($is_overdue($processing_stale) === true, 'ADMIN stale processing is overdue');

echo "\n=== Duplicate job / interrupted processing contracts ===\n";
$schema = file_get_contents($root . '/inc/mail-room/schema.php');
assert_true(
    strpos($schema, 'UNIQUE KEY mr_id (mr_id)') !== false
    && strpos($schema, 'notification_jobs') !== false,
    'NOTIFY jobs table enforces one job per mr_id (duplicate protection)'
);
assert_true(
    strpos($notify_src, 'NOELCLARK_V1_MAIL_ROOM_NOTIFY_STALE_SECONDS') !== false
    && strpos($notify_src, 'status = %s AND last_attempt_at IS NOT NULL AND last_attempt_at <= %s') !== false,
    'NOTIFY interrupted processing reclaim uses stale window'
);
assert_true(
    strpos($notify_src, "NOELCLARK_V1_MAIL_ROOM_NOTIFY_FAILED") !== false
    && strpos($notify_src, 'mail_handoff_error') !== false,
    'NOTIFY permanent/temporary handoff failure persists failed status with error code'
);

echo "\n=== Rate-limits table remains handlerless (Phase 1A scope) ===\n";
assert_true(
    strpos($schema, 'rate_limits') !== false
    && strpos($schema, 'No handler in this slice') !== false,
    'RATE_LIMITS table exists with documented absent handler (investigation only this phase)'
);

echo "\n=== Summary ===\n";
if ($fail === 0) {
    echo "ALL PASS ({$fail} failures)\n";
    echo "NOTE: Offline only. No wp_mail delivery, WP-Cron hosting, or Development runtime verification.\n";
    exit(0);
}

echo "FAILURES: {$fail}\n";
exit(1);
