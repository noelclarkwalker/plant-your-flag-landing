<?php
/**
 * Offline Mail Room private themes checks (no WordPress / no MySQL).
 *
 * Distinguishes pure PHP / static verification from runtime WP+DB verification.
 * Usage: php tests/mail-room-themes/run-offline-checks.php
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

echo "=== Offline vs runtime boundary ===\n";
echo "These checks are OFFLINE (syntax, static, pure helpers).\n";
echo "They do NOT prove WordPress/MySQL runtime behavior.\n\n";

echo "=== PHP syntax ===\n";
$files = array(
    $root . '/inc/mail-room/schema-themes-pending.php',
    $root . '/inc/mail-room/themes.php',
    $root . '/inc/mail-room/admin-themes.php',
    $root . '/inc/mail-room/admin-read.php',
    $root . '/inc/mail-room/admin-inbox.php',
    $root . '/functions.php',
);
foreach ($files as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . str_replace($root . '/', '', $file));
}

echo "\n=== Load pure theme helpers with stubs ===\n";
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

function add_action($hook, $cb, $priority = 10) {
}
function get_option($key, $default = false) {
    return isset($GLOBALS['nc_options'][$key]) ? $GLOBALS['nc_options'][$key] : $default;
}
function update_option($key, $value, $autoload = true) {
    $GLOBALS['nc_options'][$key] = $value;
    return true;
}
function current_time($type, $gmt = false) {
    return gmdate('Y-m-d H:i:s');
}
function noelclark_v1_mail_room_table($suffix) {
    return 'wp_nc_' . $suffix;
}
function noelclark_v1_mail_room_generate_opaque_ref() {
    return str_repeat('ab', 16);
}

$GLOBALS['nc_options'] = array();

require $root . '/inc/mail-room/schema-themes-pending.php';
require $root . '/inc/mail-room/themes.php';

assert_true(defined('NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION'), 'themes feature schema version constant defined');
assert_true(NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION === 1, 'themes feature schema version is 1');
assert_true(
    defined('NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION')
    && NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION === 'noelclark_v1_mail_room_themes_schema_version',
    'themes schema option key is feature-scoped'
);

echo "\n=== Label normalize / sanitize / duplicate key ===\n";
assert_true(
    noelclark_v1_mail_room_theme_normalize_label('  Grief   Journey ') === 'grief journey',
    'normalize collapses whitespace and lowercases'
);
assert_true(
    noelclark_v1_mail_room_theme_normalize_label('Grief Journey')
    === noelclark_v1_mail_room_theme_normalize_label('grief journey'),
    'normalized duplicate labels collide'
);
assert_true(noelclark_v1_mail_room_theme_sanitize_label('') === null, 'empty label rejected');
assert_true(noelclark_v1_mail_room_theme_sanitize_label('   ') === null, 'whitespace-only label rejected');
assert_true(noelclark_v1_mail_room_theme_sanitize_label('Hope') === 'Hope', 'valid label preserved');
$long = str_repeat('a', NOELCLARK_V1_MAIL_ROOM_THEME_LABEL_MAX + 1);
assert_true(noelclark_v1_mail_room_theme_sanitize_label($long) === null, 'oversized label rejected');

echo "\n=== Soft consolidation planning ===\n";
$by_id = array(
    1 => array('id' => 1, 'merged_into_id' => null),
    2 => array('id' => 2, 'merged_into_id' => null),
    3 => array('id' => 3, 'merged_into_id' => 1),
    4 => array('id' => 4, 'merged_into_id' => 5),
    5 => array('id' => 5, 'merged_into_id' => 4),
);

$ok_merge = noelclark_v1_mail_room_theme_plan_merge(2, 1, $by_id);
assert_true(!empty($ok_merge['ok']) && (int) $ok_merge['target_id'] === 1, 'canonical merge plan accepted');

$same = noelclark_v1_mail_room_theme_plan_merge(1, 1, $by_id);
assert_true(empty($same['ok']) && $same['code'] === 'same_theme', 'same-theme merge rejected');

$already = noelclark_v1_mail_room_theme_plan_merge(3, 2, $by_id);
assert_true(empty($already['ok']) && $already['code'] === 'source_already_merged', 'already-merged source rejected');

$into_merged = noelclark_v1_mail_room_theme_plan_merge(2, 3, $by_id);
assert_true(!empty($into_merged['ok']) && (int) $into_merged['target_id'] === 1, 'merge into soft-merged target resolves to canonical');

$cycle = noelclark_v1_mail_room_theme_plan_merge(1, 3, $by_id);
assert_true(empty($cycle['ok']) && $cycle['code'] === 'merge_cycle', 'circular merge into descendant rejected');

$missing = noelclark_v1_mail_room_theme_plan_merge(1, 99, $by_id);
assert_true(empty($missing['ok']) && $missing['code'] === 'theme_missing', 'missing target rejected');

$resolve_cycle = noelclark_v1_mail_room_theme_resolve_canonical_id(4, $by_id);
assert_true(empty($resolve_cycle['ok']) && $resolve_cycle['code'] === 'merge_cycle', 'existing merge cycle detected');

echo "\n=== Association dedupe during consolidation ===\n";
$link_plan = noelclark_v1_mail_room_theme_merge_link_plan(array(10, 20, 30), array(20, 40));
assert_true($link_plan['move'] === array(10, 30), 'overlapping links move only unique mr_ids');
assert_true($link_plan['skip'] === array(20), 'duplicate associations skipped safely');

echo "\n=== Locked merge decision (idempotent / invalid) ===\n";
$locked_ok = noelclark_v1_mail_room_theme_locked_merge_decision(2, 1, $by_id);
assert_true(!empty($locked_ok['ok']) && $locked_ok['status'] === 'proceed', 'locked decision proceeds for canonical merge');

$locked_done = noelclark_v1_mail_room_theme_locked_merge_decision(3, 1, $by_id);
assert_true(
    !empty($locked_done['ok']) && $locked_done['status'] === 'already_consolidated',
    'repeated consolidation into same canonical target is idempotent'
);

$locked_conflict = noelclark_v1_mail_room_theme_locked_merge_decision(3, 2, $by_id);
assert_true(
    empty($locked_conflict['ok']) && $locked_conflict['code'] === 'source_already_merged',
    'already-merged source cannot consolidate into a different theme'
);

$locked_cycle = noelclark_v1_mail_room_theme_locked_merge_decision(1, 3, $by_id);
assert_true(empty($locked_cycle['ok']) && $locked_cycle['code'] === 'merge_cycle', 'locked decision rejects circular merge');

$locked_missing = noelclark_v1_mail_room_theme_locked_merge_decision(1, 99, $by_id);
assert_true(empty($locked_missing['ok']) && $locked_missing['code'] === 'theme_missing', 'locked decision rejects missing target');

echo "\n=== Simulated consolidation write failures ===\n";
$log = array();
$fail_insert = noelclark_v1_mail_room_theme_apply_consolidation_writes(
    array(10, 20),
    static function ($mr_id) use (&$log) {
        $log[] = 'insert:' . $mr_id;
        return $mr_id === 20 ? false : true;
    },
    static function () use (&$log) {
        $log[] = 'delete';
        return true;
    },
    static function () use (&$log) {
        $log[] = 'mark';
        return true;
    }
);
assert_true(empty($fail_insert['ok']) && $fail_insert['phase'] === 'insert', 'insert failure stops before delete/mark');
assert_true(!in_array('delete', $log, true) && !in_array('mark', $log, true), 'insert failure never deletes or marks merged');

$log = array();
$fail_delete = noelclark_v1_mail_room_theme_apply_consolidation_writes(
    array(10),
    static function ($mr_id) use (&$log) {
        $log[] = 'insert:' . $mr_id;
        return true;
    },
    static function () use (&$log) {
        $log[] = 'delete';
        return false;
    },
    static function () use (&$log) {
        $log[] = 'mark';
        return true;
    }
);
assert_true(empty($fail_delete['ok']) && $fail_delete['phase'] === 'delete', 'delete failure stops before mark');
assert_true(!in_array('mark', $log, true), 'delete failure never marks source merged');

$log = array();
$fail_mark = noelclark_v1_mail_room_theme_apply_consolidation_writes(
    array(10),
    static function ($mr_id) use (&$log) {
        $log[] = 'insert:' . $mr_id;
        return true;
    },
    static function () use (&$log) {
        $log[] = 'delete';
        return true;
    },
    static function () use (&$log) {
        $log[] = 'mark';
        return false;
    }
);
assert_true(empty($fail_mark['ok']) && $fail_mark['phase'] === 'mark', 'mark failure reported without success');

$dup_ok = noelclark_v1_mail_room_theme_apply_consolidation_writes(
    array(10, 20),
    static function ($mr_id) {
        return $mr_id === 20 ? 'duplicate' : true;
    },
    static function () {
        return true;
    },
    static function () {
        return true;
    }
);
assert_true(
    !empty($dup_ok['ok']) && (int) $dup_ok['moved'] === 1 && (int) $dup_ok['skipped_duplicates'] === 1,
    'duplicate association during move is skipped safely'
);

echo "\n=== Search sanitize (pure) ===\n";
// Minimal stub of sanitize search from admin-read without loading full admin stack.
function noelclark_v1_mail_room_admin_sanitize_search_query($raw) {
    if (!is_string($raw)) {
        return '';
    }
    $query = trim(preg_replace('/\s+/u', ' ', $raw));
    if ($query === '') {
        return '';
    }
    $length = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
    if ($length < 2) {
        return '';
    }
    if ($length > 200) {
        $query = function_exists('mb_substr') ? mb_substr($query, 0, 200) : substr($query, 0, 200);
    }
    return $query;
}

assert_true(noelclark_v1_mail_room_admin_sanitize_search_query('a') === '', 'single-char search rejected');
assert_true(noelclark_v1_mail_room_admin_sanitize_search_query('  ab  ') === 'ab', 'search trimmed');
assert_true(strlen(noelclark_v1_mail_room_admin_sanitize_search_query(str_repeat('x', 250))) === 200, 'search truncated to 200');

echo "\n=== Migration sequencing / schema safety (static) ===\n";
$schema = file_get_contents($root . '/inc/mail-room/schema.php');
$install = file_get_contents($root . '/inc/mail-room/install.php');
$themes_schema = file_get_contents($root . '/inc/mail-room/schema-themes-pending.php');
$v5 = file_get_contents($root . '/inc/mail-room/schema-v5-pending.php');
$functions = file_get_contents($root . '/functions.php');

assert_true(
    preg_match('/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/', $schema) === 1,
    'main SCHEMA_VERSION remains 4'
);
assert_true(
    strpos($themes_schema, 'NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION') !== false,
    'themes use feature-scoped option, not main SCHEMA_VERSION'
);
assert_true(
    strpos($themes_schema, 'SCHEMA_VERSION to 6') !== false
    || strpos($themes_schema, 'bump SCHEMA_VERSION to 6') !== false,
    'themes schema documents not advancing to 6'
);
assert_true(
    strpos($themes_schema, 'Not auto-executed') !== false
    || strpos($themes_schema, 'NOT wired to auto-install') !== false,
    'themes installer is not auto-wired'
);
assert_true(
    strpos($install, 'noelclark_v1_mail_room_themes_install_schema') === false,
    'main install.php does not call themes installer'
);
assert_true(
    strpos($functions, 'schema-themes-pending.php') !== false
    && strpos($functions, 'themes.php') !== false
    && strpos($functions, 'admin-themes.php') !== false,
    'functions.php requires themes modules'
);
$admin_block = '';
if (preg_match('/if\s*\(\s*is_admin\s*\(\s*\)\s*\)\s*\{(.*?)\n\}/s', $functions, $m) === 1) {
    $admin_block = $m[1];
}
assert_true(
    strpos($admin_block, 'admin-themes.php') !== false
    && substr_count($functions, 'admin-themes.php') === 1,
    'admin-themes.php loads only in admin'
);
assert_true(
    strpos($v5, 'SCHEMA_VERSION_PENDING') !== false
    && file_exists($root . '/inc/mail-room/schema-v5-pending.php'),
    'pending schema-5 file preserved'
);
assert_true(
    strpos($schema, 'mr_themes') === false
    && strpos($schema, 'mr_theme_links') === false,
    'main schema statements do not create themes tables'
);
assert_true(
    strpos($themes_schema, 'ENGINE=InnoDB') !== false,
    'themes CREATE TABLE requires InnoDB for transactions'
);
assert_true(
    function_exists('noelclark_v1_mail_room_themes_install_verification_ok')
    && noelclark_v1_mail_room_themes_install_verification_ok(true, true, true) === true
    && noelclark_v1_mail_room_themes_install_verification_ok(true, true, false) === false
    && noelclark_v1_mail_room_themes_install_verification_ok(true, false, true) === false
    && noelclark_v1_mail_room_themes_install_verification_ok(false, true, true) === false,
    'installer records version only when tables+indexes+InnoDB verify'
);
assert_true(
    strpos($themes_schema, 'update_option') !== false
    && strpos($themes_schema, 'noelclark_v1_mail_room_themes_verify_storage') !== false
    && preg_match('/verify_storage\(\);\s*\n\s*if\s*\(\s*empty\(\s*\$verified\s*\[\s*[\'"]ok[\'"]\s*\]/s', $themes_schema) === 1,
    'installer verifies storage before recording feature schema version'
);
assert_true(
    preg_match('/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/', $schema) === 1
    && strpos($themes_schema, 'SCHEMA_VERSION') !== false
    && strpos($functions, 'schema-v5-pending.php') !== false
    && strpos($v5, 'does NOT hook init') !== false
    && !preg_match('/add_action\s*\(\s*[\'"]init[\'"]/', $v5),
    'schema-4 baseline preserved; schema-5 helpers load without auto-migrate'
);

echo "\n=== Capability / nonce / privacy static guards ===\n";
$admin_themes = file_get_contents($root . '/inc/mail-room/admin-themes.php');
$themes_php = file_get_contents($root . '/inc/mail-room/themes.php');
$inbox = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$read = file_get_contents($root . '/inc/mail-room/admin-read.php');
$feed = file_get_contents($root . '/inc/mail-room/public-feed.php');

assert_true(
    strpos($admin_themes, 'NOELCLARK_V1_MAIL_ROOM_CAPABILITY') !== false
    || strpos($admin_themes, 'noelclark_v1_mail_room_admin_can_read') !== false,
    'themes admin UI gated by Mail Room capability helpers'
);
assert_true(
    strpos($admin_themes, 'check_admin_referer') !== false
    && strpos($admin_themes, 'admin_post_nopriv_noelclark_v1_mail_room_theme_assign') !== false,
    'theme posts use nonces and nopriv rejection'
);
assert_true(
    strpos($admin_themes, 'wp_ajax') === false
    && strpos($themes_php, 'register_rest_route') === false,
    'no public AJAX/REST theme endpoints in themes modules'
);
assert_true(
    strpos($feed, "'tags'           => array()") !== false
    || strpos($feed, "'tags' => array()") !== false,
    'public feed still empties tags'
);
assert_true(
    strpos($feed, 'psConnection') !== false
    && (strpos($feed, 'mr_theme') === false),
    'public feed does not reference theme tables'
);
assert_true(
    strpos($read, 'letter_body LIKE') !== false
    && strpos($read, 'private_note LIKE') !== false,
    'admin search covers letter_body and private_note'
);
assert_true(
    strpos($read, 'theme_ref') !== false
    && strpos($inbox, "name=\"theme\"") !== false
    && strpos($inbox, "name=\"q\"") !== false,
    'inbox theme filter and free-text search wired'
);
assert_true(
    strpos($inbox, 'noelclark_v1_mail_room_admin_render_letter_themes') !== false,
    'letter detail renders themes block'
);
assert_true(
    strpos($read, 's.id AS mr_id') !== false
    || strpos($read, 's.id AS mr_id,') !== false
    || preg_match("/SELECT s\\.id AS mr_id/", $read) === 1,
    'letter detail load_submission selects mr_id for theme assignment'
);
assert_true(
    strpos($themes_php !== '' ? $admin_themes : $admin_themes, 'themes_mr_id_from_ref') !== false
    || strpos($admin_themes, 'noelclark_v1_mail_room_themes_mr_id_from_ref') !== false,
    'themes renderer can resolve mr_id from opaque ref as fallback'
);
assert_true(
    strpos($inbox, 'noelclark_v1_mail_room_admin_render_editorial_workspace') !== false
    && strpos($inbox, 'noelclark_v1_mail_room_admin_render_sharing_reference') !== false
    && strpos($inbox, 'noelclark_v1_mail_room_admin_render_letter_information') !== false,
    'letter detail uses A–D editorial hierarchy helpers'
);
// Order: verdict/letter before editorial workspace before letter information before sharing reference.
$detail_pos = strpos($inbox, 'function noelclark_v1_mail_room_admin_render_detail');
$detail_slice = $detail_pos === false ? '' : substr($inbox, $detail_pos, 8000);
$pos_verdict = strpos($detail_slice, 'noelclark_v1_mail_room_admin_render_verdict');
$pos_letter = strpos($detail_slice, 'noelclark_v1_mail_room_admin_render_letter($row, $view)');
$pos_workspace = strpos($detail_slice, 'noelclark_v1_mail_room_admin_render_editorial_workspace');
$pos_info = strpos($detail_slice, 'noelclark_v1_mail_room_admin_render_letter_information');
$pos_ref = strpos($detail_slice, 'noelclark_v1_mail_room_admin_render_sharing_reference');
assert_true(
    $pos_verdict !== false
    && $pos_letter !== false
    && $pos_workspace !== false
    && $pos_info !== false
    && $pos_ref !== false
    && $pos_verdict < $pos_letter
    && $pos_letter < $pos_workspace
    && $pos_workspace < $pos_info
    && $pos_info < $pos_ref,
    'detail render order: correspondence → editorial work → letter info → reference'
);
assert_true(
    strpos($inbox, "private_note") !== false
    && strpos($admin_themes, 'Private note') === false,
    'reuses existing private_note UI; themes panel does not replace notes'
);

echo "\n=== Consolidation transaction static guards ===\n";
assert_true(
    strpos($themes_php, "START TRANSACTION") !== false
    && strpos($themes_php, 'noelclark_v1_mail_room_themes_rollback') !== false
    && strpos($themes_php, 'COMMIT') !== false
    && strpos($themes_php, 'FOR UPDATE') !== false,
    'consolidation uses transaction, locks, commit, and rollback'
);
assert_true(
    strpos($themes_php, 'noelclark_v1_mail_room_theme_apply_consolidation_writes') !== false
    && substr_count($themes_php, 'noelclark_v1_mail_room_themes_rollback()') >= 3,
    'write failures route through rollback helper'
);

echo "\n=== Organic vocabulary (no seed library) ===\n";
assert_true(
    strpos($themes_php, 'INSERT INTO') === false
    && !preg_match('/seed.*(theme|grief|hope|loss)/i', $themes_schema),
    'no predetermined theme seed library'
);

echo "\n=== CSS present ===\n";
$css = file_get_contents($root . '/assets/css/mail-room-admin.css');
assert_true(
    strpos($css, '.nc-mr-admin__theme-chip') !== false
    && strpos($css, '.nc-mr-admin__themes-table') !== false,
    'admin CSS includes theme chips and management table'
);
assert_true(
    strpos($css, '.nc-mr-admin__themes-panel') !== false
    && strpos($css, 'overflow: hidden') !== false
    && strpos($css, 'table-layout: fixed') !== false
    && strpos($css, '.nc-mr-admin__theme-edit') !== false
    && strpos($css, '.nc-mr-admin__theme-section--combine') !== false
    && strpos($css, 'max-height: 44px') !== false
    && strpos($css, 'flex: none') !== false,
    'themes management CSS contains panel, sections, and single-line control height fix'
);
assert_true(
    strpos($css, '.nc-mr-admin__reference-fold') !== false
    && strpos($css, 'border-radius: 0') !== false
    && strpos($css, '.nc-mr-admin__rules--nested') !== false
    && preg_match('/\.nc-mr-admin__rules--nested\s*\{\s*gap:\s*12px;/s', $css) === 1,
    'sharing reference CSS restores panel breathing room (full-bleed steps, nested gap 12px)'
);
assert_true(
    strpos($css, 'overflow: visible !important') !== false,
    'administrative preview scroll unlock CSS preserved'
);

echo "\n=== Theme form submission contract (request lifecycle) ===\n";
echo "OFFLINE contract simulation — not authenticated WordPress/MySQL runtime.\n";

// Reproduce the GET-vs-POST contract that caused "Invalid reference ID."
if (!defined('NOELCLARK_V1_MAIL_ROOM_REF_LENGTH')) {
    define('NOELCLARK_V1_MAIL_ROOM_REF_LENGTH', 32);
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        return is_string($value) ? stripslashes($value) : $value;
    }
}
if (!function_exists('noelclark_v1_mail_room_admin_normalize_ref')) {
    function noelclark_v1_mail_room_admin_normalize_ref($raw) {
        if (!is_string($raw)) {
            return null;
        }
        $ref = strtolower((string) preg_replace('/\s+/', '', $raw));
        $len = (int) NOELCLARK_V1_MAIL_ROOM_REF_LENGTH;
        if (!preg_match('/^[0-9a-f]{' . $len . '}$/', $ref)) {
            return null;
        }
        return $ref;
    }
}
if (!function_exists('noelclark_v1_mail_room_admin_request_string')) {
    function noelclark_v1_mail_room_admin_request_string($key) {
        if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
            return '';
        }
        return trim(wp_unslash($_GET[$key]));
    }
}
if (!function_exists('noelclark_v1_mail_room_admin_post_string')) {
    function noelclark_v1_mail_room_admin_post_string($key) {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return '';
        }
        return trim(wp_unslash($_POST[$key]));
    }
}

$valid_ref = str_repeat('a1', 16); // 32 hex chars
$invalid_ref = 'not-a-ref';

$_GET = array();
$_POST = array(
    'action'      => 'noelclark_v1_mail_room_theme_assign',
    'mr'          => $valid_ref,
    'theme_label' => 'Grief Journey',
    '_wpnonce'    => 'test-nonce',
);

$from_get  = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_request_string('mr'));
$from_post = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));
assert_true($from_get === null, 'GET-only request_string yields null mr on admin-post body (historical bug)');
assert_true($from_post === $valid_ref, 'POST body mr normalizes to opaque letter ref');

$_POST['mr'] = $invalid_ref;
assert_true(
    noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr')) === null,
    'invalid submission reference rejected by normalize_ref'
);

$_POST['mr'] = '';
assert_true(
    noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr')) === null,
    'empty submission reference rejected'
);

$_POST['mr'] = $valid_ref;
$_GET['mr'] = 'deadbeefdeadbeefdeadbeefdeadbeef';
assert_true(
    noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr')) === $valid_ref,
    'POST mr wins for letter theme actions even when a GET mr is present'
);

// Static handler/form contract — handlers must read POST, matching rendered fields.
$assign_fn = 'function noelclark_v1_mail_room_admin_handle_theme_assign';
$unassign_fn = 'function noelclark_v1_mail_room_admin_handle_theme_unassign';
$assign_pos = strpos($admin_themes, $assign_fn);
$unassign_pos = strpos($admin_themes, $unassign_fn);
$assign_slice = $assign_pos === false ? '' : substr($admin_themes, $assign_pos, 1800);
$unassign_slice = $unassign_pos === false ? '' : substr($admin_themes, $unassign_pos, 1400);

assert_true(
    strpos($assign_slice, "noelclark_v1_mail_room_admin_post_string('mr')") !== false
    && strpos($assign_slice, "noelclark_v1_mail_room_admin_request_string('mr')") === false,
    'theme assign handler reads mr via post_string, not request_string'
);
assert_true(
    strpos($unassign_slice, "noelclark_v1_mail_room_admin_post_string('mr')") !== false
    && strpos($unassign_slice, "noelclark_v1_mail_room_admin_request_string('mr')") === false,
    'theme unassign handler reads mr via post_string, not request_string'
);
assert_true(
    strpos($assign_slice, "check_admin_referer('noelclark_v1_mail_room_theme_assign_'") !== false
    && strpos($unassign_slice, "check_admin_referer('noelclark_v1_mail_room_theme_unassign_'") !== false,
    'assign/unassign verify letter-scoped nonces after mr normalization'
);
assert_true(
    strpos($assign_slice, 'noelclark_v1_mail_room_themes_find_or_create') !== false
    && strpos($assign_slice, 'noelclark_v1_mail_room_themes_mr_id_from_ref') !== false
    && strpos($assign_slice, 'noelclark_v1_mail_room_themes_assign') !== false,
    'assign lifecycle: find-or-create → resolve mr_id → associate'
);
assert_true(
    strpos($admin_themes, "name=\"action\" value=\"noelclark_v1_mail_room_theme_assign\"") !== false
    && strpos($admin_themes, "name=\"action\" value=\"noelclark_v1_mail_room_theme_unassign\"") !== false
    && strpos($admin_themes, "name=\"mr\"") !== false
    && strpos($admin_themes, "name=\"theme_label\"") !== false
    && strpos($admin_themes, "method=\"post\"") !== false
    && strpos($admin_themes, "admin_url('admin-post.php')") !== false,
    'letter theme forms POST action+mr+label to admin-post.php'
);
assert_true(
    strpos($admin_themes, "wp_nonce_field('noelclark_v1_mail_room_theme_assign_'") !== false
    && strpos($admin_themes, "wp_nonce_field('noelclark_v1_mail_room_theme_unassign_'") !== false,
    'rendered forms emit assign/unassign nonces scoped to mr_ref'
);
assert_true(
    strpos($admin_themes, 'admin_post_noelclark_v1_mail_room_theme_assign') !== false
    && strpos($admin_themes, 'admin_post_nopriv_noelclark_v1_mail_room_theme_assign') !== false
    && strpos($admin_themes, 'noelclark_v1_mail_room_admin_reject_theme_post') !== false,
    'admin-post routing registered; unauthenticated posts rejected'
);
assert_true(
    strpos($admin_themes, 'noelclark_v1_mail_room_admin_can_read') !== false,
    'theme handlers require Mail Room administrative capability'
);

// Sharing permission must not gate private themes (RED/YELLOW/GREEN all allowed).
$render_themes = 'function noelclark_v1_mail_room_admin_render_letter_themes';
$render_pos = strpos($admin_themes, $render_themes);
$render_slice = $render_pos === false ? '' : substr($admin_themes, $render_pos, 2500);
assert_true(
    strpos($render_slice, 'sharing_choice') === false
    && strpos($render_slice, 'operative_treatment') === false
    && strpos($render_slice, 'verdict') === false,
    'letter themes UI is not gated by RED/YELLOW/GREEN sharing permission'
);

// Inbox filter still uses opaque theme_ref (normalize_ref shape), not numeric ids.
assert_true(
    strpos($read, 'tt.theme_ref = %s') !== false
    && strpos($inbox, "name=\"theme\"") !== false,
    'main inbox theme filter joins on theme_ref'
);

// Hierarchy preserved (approved organization).
assert_true(
    strpos($inbox, 'noelclark_v1_mail_room_admin_render_sharing_reference') !== false
    && strpos($inbox, '<details class="card fold nc-mr-admin__reference-fold">') !== false
    && strpos($inbox, 'Sharing reference') !== false,
    'collapsed Sharing reference markup preserved'
);

echo "\n=== Themes management usability contract ===\n";
assert_true(
    strpos($admin_themes, '<th scope="col">Theme</th>') !== false
    && strpos($admin_themes, '<th scope="col">Letters</th>') !== false
    && strpos($admin_themes, '<th scope="col">Manage</th>') !== false
    && strpos($admin_themes, 'Consolidate into') === false
    && strpos($admin_themes, 'Combine With Another') === false
    && strpos($admin_themes, 'Which would you like to keep?') === false
    && strpos($admin_themes, 'Change Name') === false
    && strpos($admin_themes, '>Rename</button>') === false
    && strpos($admin_themes, '>Consolidate</button>') === false,
    'default columns Theme/Letters/Manage; superseded action labels absent'
);
assert_true(
    strpos($admin_themes, 'nc-mr-admin__theme-edit') !== false
    && strpos($admin_themes, 'Edit</summary>') !== false
    && strpos($admin_themes, 'nc-mr-admin__theme-section--rename') !== false
    && strpos($admin_themes, 'nc-mr-admin__theme-section--combine') !== false
    && strpos($admin_themes, 'New Name:</h3>') !== false
    && strpos($admin_themes, '>Combine</h3>') !== false
    && strpos($admin_themes, '>Save</button>') !== false
    && strpos($admin_themes, 'Combine \' . esc_html($label) . \' With:') !== false
    && strpos($admin_themes, 'Combine</summary>') === false
    && strpos($admin_themes, 'nc-mr-admin__theme-combine-summary') === false
    && strpos($admin_themes, 'nc-mr-admin__theme-combine-cancel') !== false
    && strpos($admin_themes, 'nc-mr-admin__theme-combine-submit" disabled>') !== false,
    'Edit reveals distinct New Name and Combine sections; no Combine disclosure button'
);
assert_true(
    strpos($admin_themes, 'function noelclark_v1_mail_room_admin_themes_combine_explanation') !== false
    && strpos($admin_themes, 'will be added to ') !== false
    && strpos($admin_themes, 'will no longer be a separate tag') !== false
    && strpos($admin_themes, 'No letters will be deleted.') !== false,
    'combine explanation helper uses owner-approved direction copy'
);

$sim = static function ($source_label, $dest_label) {
    $source_label = is_string($source_label) ? trim($source_label) : '';
    $dest_label = is_string($dest_label) ? trim($dest_label) : '';
    if ($source_label === '' || $dest_label === '') {
        return '';
    }
    return 'All letters tagged ' . $source_label . ' will be added to ' . $dest_label
        . '. ' . $source_label . ' will no longer be a separate tag. No letters will be deleted.';
};
assert_true(
    $sim('Reflections', 'Memories')
    === 'All letters tagged Reflections will be added to Memories. Reflections will no longer be a separate tag. No letters will be deleted.',
    'combine direction: source Reflections into destination Memories'
);
assert_true($sim('', 'Memories') === '', 'combine explanation rejects empty source');

assert_true(
    strpos($admin_themes, 'nc-mr-admin__theme-combine-select') !== false
    && strpos($admin_themes, 'nc-mr-admin__theme-combine-explain') !== false
    && strpos($admin_themes, 'nc-mr-admin__theme-combine-actions') !== false
    && strpos($admin_themes, "name=\"action\" value=\"noelclark_v1_mail_room_theme_merge\"") !== false
    && strpos($admin_themes, 'theme-combine-explain" hidden>') !== false
    && strpos($admin_themes, 'submit.disabled=false') !== false
    && strpos($admin_themes, 'submit.disabled=true') !== false,
    'destination dropdown visible with Edit; final Combine stays disabled until selection'
);
assert_true(
    strpos($admin_themes, 'Canonical list already excludes soft-merged tags') !== false
    || strpos($admin_themes, 'soft-merged') !== false,
    'destination list documents exclusion of merged tags'
);
assert_true(
    strpos($admin_themes, "check_admin_referer('noelclark_v1_mail_room_theme_rename_'") !== false
    && strpos($admin_themes, "check_admin_referer('noelclark_v1_mail_room_theme_merge_'") !== false
    && strpos($admin_themes, 'noelclark_v1_mail_room_themes_consolidate') !== false
    && strpos($admin_themes, 'noelclark_v1_mail_room_themes_rename') !== false,
    'rename/merge handlers keep nonce + soft-consolidation backend'
);
assert_true(
    strpos($admin_themes, 'will be added to "+dest') !== false
    && strpos($admin_themes, 'addEventListener("change"') !== false
    && strpos($admin_themes, 'theme-combine-cancel') !== false
    && strpos($admin_themes, 'clear();') !== false,
    'minimal script updates named explanation, enables Combine, and Cancel clears destination'
);
assert_true(
    strpos($css, '.nc-mr-admin__theme-section-title') !== false
    && strpos($css, '.nc-mr-admin__themes-panel') !== false
    && strpos($css, 'table-layout: fixed') !== false
    && strpos($css, 'previously shared `flex: 1 1 12rem`') !== false,
    'management CSS covers section hierarchy and documents Safari select height root cause'
);
// Letter-detail assign workflow still uses POST mr.
assert_true(
    strpos($admin_themes, "admin_post_string('mr')") !== false
    && substr_count($admin_themes, "admin_post_string('mr')") >= 2
    && strpos($admin_themes, "admin_request_string('mr')") === false,
    'letter-detail assign/unassign POST mr contract preserved'
);

echo "\n=== Summary ===\n";
if ($fail === 0) {
    echo "All offline checks passed ({$fail} failures).\n";
    echo "RUNTIME NOT VERIFIED: WordPress/MySQL create/assign/rename/merge/filter/search/pagination/auth,\n";
    echo "including live InnoDB transaction rollback under injected DB failures,\n";
    echo "and authenticated admin-post theme assign/unassign/end-to-end persistence.\n";
    exit(0);
}

echo "{$fail} offline check(s) failed.\n";
exit(1);
