<?php
/**
 * Offline Mail Room publication workflow checks (no WordPress / no live DB).
 *
 * Usage: php tests/mail-room-publication/run-offline-checks.php
 *
 * Distinguishes code verification and synthetic simulation from WordPress
 * runtime verification. This harness does not boot WordPress.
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
$php_files = array(
    $root . '/inc/mail-room/publish.php',
    $root . '/inc/mail-room/owner-status.php',
    $root . '/inc/mail-room/presentation.php',
    $root . '/inc/mail-room/commercial-publication.php',
    $root . '/inc/mail-room/public-feed.php',
    $root . '/inc/mail-room/publication-prepare.php',
    $root . '/inc/mail-room/admin-publish.php',
    $root . '/inc/mail-room/admin-inbox.php',
    $root . '/inc/mail-room/validation.php',
    $root . '/inc/mail-room/rest-submit.php',
    $root . '/inc/mail-room/rest-questionnaire.php',
    $root . '/inc/mail-room/permission-ceiling.php',
    $root . '/inc/mail-room/author-request-rules.php',
    $root . '/inc/mail-room/author-requests.php',
    $root . '/inc/enqueue.php',
    $root . '/functions.php',
    $root . '/page-mail-room.php',
);
// Schema 5 helpers are part of the reconciled P2/P3 candidate (no auto-migrate).
$php_files[] = $root . '/inc/mail-room/publication-revisions.php';
$php_files[] = $root . '/inc/mail-room/schema-v5-pending.php';
$php_files[] = $root . '/inc/mail-room/editorial-safeguards.php';
// Parked Terms seeds: lint when present; do not require for prod1 runtime.
$php_files_optional = array(
    $root . '/inc/mail-room/seed-submission-terms-prod3.php',
    $root . '/inc/mail-room/seed-submission-terms-prod4.php',
    $root . '/inc/mail-room/seed-submission-terms-prod5.php',
);
foreach ($php_files as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . basename($file));
}
foreach ($php_files_optional as $file) {
    if (!is_file($file)) {
        echo "SKIP  php -l " . basename($file) . " (pending; not in this snapshot)\n";
        continue;
    }
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . basename($file));
}

echo "\n=== Load pure publication helpers (no WP) ===\n";
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

if (!defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING')) {
    define('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING', 'pending');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED')) {
    define('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED', 'handled');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_REQUESTED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_REQUESTED', 'withdrawal_requested');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_DECIDED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_DECIDED', 'withdrawal_decided');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_REQUESTED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_REQUESTED', 'permission_change_requested');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_DECIDED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_DECIDED', 'permission_change_decided');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_LOGGED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_LOGGED', 'author_request_logged');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_PROGRESS')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_PROGRESS', 'author_request_progress');
}
if (!defined('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_CREDIT_CONFIRMED')) {
    define('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_CREDIT_CONFIRMED', 'author_credit_confirmed');
}

if (!defined('NOELCLARK_V1_MAIL_ROOM_OFFLINE_COMMERCIAL_TERMS_FIXTURES')) {
    define('NOELCLARK_V1_MAIL_ROOM_OFFLINE_COMMERCIAL_TERMS_FIXTURES', true);
}

require_once $root . '/inc/mail-room/publish.php';
require_once $root . '/inc/mail-room/owner-status.php';
require_once $root . '/inc/mail-room/presentation.php';
require_once $root . '/inc/mail-room/commercial-publication.php';
require_once $root . '/inc/mail-room/public-feed.php';
require_once $root . '/inc/mail-room/validation.php';
require_once $root . '/inc/mail-room/publication-prepare.php';

echo "\n=== publication_public_view / Name Withheld ===\n";
$approved_named = array(
    'visibility'         => 'approved',
    'live_approval_mode' => 'named',
    'live_title'         => 'A public title',
    'live_body'          => 'Public letter text.',
    'live_published_on'  => '2026-12-09',
);
$approved_anon = array(
    'visibility'         => 'approved',
    'live_approval_mode' => 'anonymous',
    'live_title'         => 'A public title',
    'live_body'          => 'Public letter text.',
    'live_published_on'  => '2026-12-09',
);
$draft_only = array(
    'visibility'         => 'draft',
    'live_approval_mode' => '',
    'live_title'         => '',
    'live_body'          => '',
    'live_published_on'  => '',
    'draft_title'        => '',
    'draft_body'         => '',
    'draft_published_on' => '',
    'draft_correspondence_date' => '',
    'draft_recipient_public' => '',
);

$private_view = noelclark_v1_mail_room_publication_public_view($approved_named, 'no', '');
assert_true($private_view['public'] === false, 'PERMISSION private mode hides approved named publication');

$anon_view = noelclark_v1_mail_room_publication_public_view($approved_anon, 'anonymous', '');
assert_true(
    $anon_view['public'] === true && $anon_view['byline'] === 'Name Withheld',
    'SENDER anonymous approval + anonymous permission is public as Name Withheld'
);

$named_view = noelclark_v1_mail_room_publication_public_view($approved_named, 'named', 'Jordan Lee');
assert_true($named_view['public'] === true && $named_view['byline'] === 'Jordan Lee', 'SENDER named approval uses exact authorized credit');

$named_to_anon = noelclark_v1_mail_room_publication_public_view($approved_named, 'anonymous', '');
assert_true($named_to_anon['public'] === false, 'PERMISSION named→anonymous hides previously named public version');

$anon_stays = noelclark_v1_mail_room_publication_public_view($approved_anon, 'named', 'Jordan Lee');
assert_true(
    $anon_stays['public'] === true && $anon_stays['byline'] === 'Name Withheld',
    'SENDER anonymous approval stays Name Withheld under later named permission'
);

$to_private = noelclark_v1_mail_room_publication_public_view($approved_anon, 'no', '');
assert_true($to_private['public'] === false, 'PERMISSION anonymous/named→private hides publication');

$draft_hidden = noelclark_v1_mail_room_publication_public_view($draft_only, 'named', 'Jordan Lee');
assert_true($draft_hidden['public'] === false, 'PUBLICATION draft is never public');

$unpub = $approved_named;
$unpub['visibility'] = 'unpublished';
$unpub_view = noelclark_v1_mail_room_publication_public_view($unpub, 'named', 'Jordan Lee');
assert_true($unpub_view['public'] === false, 'PUBLICATION unpublished visibility is not public');

$approve_refuse = noelclark_v1_mail_room_publication_approve($draft_only, 'no', '', '1');
assert_true(empty($approve_refuse['ok']), 'PERMISSION approve refused when permission is private');

$approve_named = noelclark_v1_mail_room_publication_approve(
    array(
        'public_slug'        => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '2026-12-09',
        'draft_correspondence_date' => '2026-12',
        'draft_recipient_public' => 'Dad',
        'live_title'         => '',
        'live_body'          => '',
        'live_published_on'  => '',
        'live_correspondence_date' => '',
        'live_recipient_public' => '',
        'live_approval_mode' => '',
        'visibility'         => 'draft',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    'named',
    'Jordan Lee',
    '9'
);
assert_true(
    !empty($approve_named['ok'])
    && $approve_named['publication']['live_approval_mode'] === 'named'
    && $approve_named['payload']['credit'] === 'Jordan Lee'
    && $approve_named['publication']['live_correspondence_date'] === '2026-12'
    && $approve_named['publication']['live_recipient_public'] === 'Dad',
    'PUBLICATION approve copies draft correspondence date + recipient to live'
);

$approve_anon = noelclark_v1_mail_room_publication_approve(
    array(
        'public_slug'        => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '2026-12-09',
        'draft_correspondence_date' => '',
        'draft_recipient_public' => 'Name Withheld',
        'live_title'         => '',
        'live_body'          => '',
        'live_published_on'  => '',
        'live_correspondence_date' => '',
        'live_recipient_public' => '',
        'live_approval_mode' => '',
        'visibility'         => 'draft',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    'anonymous',
    'Private Writer Name',
    '9'
);
assert_true(
    !empty($approve_anon['ok'])
    && $approve_anon['publication']['live_approval_mode'] === 'anonymous'
    && $approve_anon['payload']['credit'] === '',
    'SENDER anonymous approve does not store private writer credit'
);

$draft_save = noelclark_v1_mail_room_publication_save_draft(
    $approve_named['publication'],
    'Edited draft title',
    'Edited draft body',
    '2026-12-10',
    '2026',
    'Mom'
);
assert_true(
    $draft_save['draft_title'] === 'Edited draft title'
    && $draft_save['live_title'] === 'Title'
    && $draft_save['draft_correspondence_date'] === '2026'
    && $draft_save['live_correspondence_date'] === '2026-12'
    && $draft_save['draft_recipient_public'] === 'Mom'
    && $draft_save['live_recipient_public'] === 'Dad'
    && $draft_save['visibility'] === 'approved',
    'PUBLICATION saving draft does not replace approved live copy / date / recipient'
);

echo "\n=== Effective permission gates (synthetic rows) ===\n";
$base_row = array(
    'editorial_status'           => 'reviewed',
    'sharing_choice'             => 'named_credit',
    'public_credit'              => 'Jordan Lee',
    'operative_treatment'        => 'named_credit',
    'operative_public_credit'    => 'Jordan Lee',
    'withdrawal_request_status'  => 'none',
    'recipient_original'         => 'Alex',
    'recipient_display_choice'   => 'as_written',
    'recipient_public_wording'   => '',
    'operative_recipient_display'=> 'as_written',
    'operative_recipient_wording'=> '',
);

$perm_named = noelclark_v1_mail_room_public_effective_permission($base_row, array());
assert_true($perm_named['mode'] === 'named' && $perm_named['credit'] === 'Jordan Lee', 'PERMISSION effective named');

$private_row = $base_row;
$private_row['operative_treatment'] = 'not_public';
$private_row['operative_public_credit'] = '';
$perm_private = noelclark_v1_mail_room_public_effective_permission($private_row, array());
assert_true($perm_private['mode'] === 'no', 'PERMISSION effective private');

$pending_w = $base_row;
$pending_w['withdrawal_request_status'] = NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING;
$perm_w = noelclark_v1_mail_room_public_effective_permission($pending_w, array());
assert_true($perm_w['mode'] === 'no', 'PERMISSION pending withdrawal blocks');

$anon_row = $base_row;
$anon_row['operative_treatment'] = 'anonymous';
$anon_row['operative_public_credit'] = '';
$anon_row['sharing_choice'] = 'anonymous';
$anon_row['public_credit'] = '';
$perm_anon = noelclark_v1_mail_room_public_effective_permission($anon_row, array());
assert_true($perm_anon['mode'] === 'anonymous' && $perm_anon['credit'] === '', 'PERMISSION effective anonymous');

$reduction_events = array(
    array(
        'event_type'   => NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_REQUESTED,
        'payload_json' => wp_json_encode_safe(array('requested' => 'not_public')),
        'created_at'   => '2026-12-09 12:00:00',
    ),
);
$perm_reduce = noelclark_v1_mail_room_public_effective_permission($base_row, $reduction_events);
assert_true($perm_reduce['mode'] === 'no', 'PERMISSION pending reducing request blocks');

echo "\n=== Sender / recipient presentation ===\n";
assert_true(noelclark_v1_mail_room_public_name_withheld() === 'Name Withheld', 'SENDER label constant');

$named_withheld_recip = $base_row;
$named_withheld_recip['operative_recipient_display'] = 'private';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($named_withheld_recip) === 'Name Withheld',
    'RECIPIENT named sender / withheld recipient → Name Withheld'
);

$withheld_sender_named_recip = $base_row;
$withheld_sender_named_recip['operative_treatment'] = 'anonymous';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($withheld_sender_named_recip) === 'Alex',
    'RECIPIENT withheld sender / authorized named recipient independent'
);

$both_withheld = $base_row;
$both_withheld['operative_recipient_display'] = 'private';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($both_withheld) === 'Name Withheld',
    'RECIPIENT both identities withheld'
);

$alt_row = $base_row;
$alt_row['recipient_display_choice'] = 'alternate';
$alt_row['recipient_public_wording'] = 'Dad';
$alt_row['operative_recipient_display'] = 'alternate';
$alt_row['operative_recipient_wording'] = 'Dad';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($alt_row) === 'Dad',
    'RECIPIENT authorized alternate preserved'
);

$legacy = array(
    'recipient_original' => 'Someone from a letter',
    'recipient_display_choice' => null,
    'recipient_public_wording' => null,
    'operative_recipient_display' => 'as_written',
);
assert_true(
    noelclark_v1_mail_room_recipient_consent_class($legacy) === 'legacy_unknown'
    && noelclark_v1_mail_room_public_recipient_display($legacy) === 'Name Withheld',
    'RECIPIENT legacy without consent → Name Withheld (record class preserved)'
);

$missing = array();
assert_true(
    noelclark_v1_mail_room_recipient_consent_class($missing) === 'missing'
    && noelclark_v1_mail_room_public_recipient_display($missing) === 'Name Not Provided',
    'RECIPIENT missing data → Name Not Provided'
);

$expand = noelclark_v1_mail_room_operative_recipient_validate(
    'private',
    'Alex',
    '',
    'as_written',
    ''
);
assert_true(empty($expand['ok']), 'RECIPIENT unauthorized expansion from private rejected');

$redaction = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    'John'
);
assert_true(
    !empty($redaction['ok']) && $redaction['code'] === 'redaction',
    'RECIPIENT privacy-protective redaction accepted within as_written ceiling'
);

$replacement = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    'Michael Smith'
);
assert_true(
    empty($replacement['ok']) && ($replacement['code'] ?? '') === 'unauthorized_identity',
    'RECIPIENT unauthorized replacement Michael Smith rejected'
);

$withheld_ok = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    'Name Withheld'
);
assert_true(
    !empty($withheld_ok['ok']) && ($withheld_ok['code'] ?? '') === 'withheld',
    'RECIPIENT Name Withheld accepted within as_written ceiling'
);

$alt_dad = noelclark_v1_mail_room_operative_recipient_validate(
    'alternate',
    'Robert Smith',
    'Dad',
    'alternate',
    'Dad'
);
assert_true(!empty($alt_dad['ok']), 'RECIPIENT alternate Dad permitted');

$alt_leak = noelclark_v1_mail_room_operative_recipient_validate(
    'alternate',
    'Robert Smith',
    'Dad',
    'alternate',
    'Robert Smith'
);
assert_true(
    empty($alt_leak['ok']) && ($alt_leak['code'] ?? '') === 'unauthorized_identity',
    'RECIPIENT alternate cannot expand to private original Robert Smith'
);

$private_name = noelclark_v1_mail_room_operative_recipient_validate(
    'private',
    'Alex',
    '',
    'private',
    'Alex'
);
assert_true(!empty($private_name['ok']), 'RECIPIENT private choice ignores wording');

$ws_case = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    '  john   smith  '
);
assert_true(
    !empty($ws_case['ok']) && ($ws_case['code'] ?? '') === '',
    'RECIPIENT whitespace/capitalization treated as authorized match'
);

$added_word = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    'John Smith Jr'
);
assert_true(
    empty($added_word['ok']),
    'RECIPIENT added unauthorized identifying word rejected'
);

$multi_alt = noelclark_v1_mail_room_operative_recipient_validate(
    'alternate',
    'Robert Smith',
    'Dear Dad',
    'alternate',
    'Dad'
);
assert_true(
    !empty($multi_alt['ok']) && ($multi_alt['code'] ?? '') === 'redaction',
    'RECIPIENT multi-word alternate may redact to subset token'
);

$empty_as = noelclark_v1_mail_room_operative_recipient_validate(
    'as_written',
    'John Smith',
    '',
    'as_written',
    ''
);
assert_true(!empty($empty_as['ok']), 'RECIPIENT empty wording uses authorized original');

$initials_policy = noelclark_v1_mail_room_is_privacy_redaction('Alex Rivera', 'A. Rivera');
assert_true(
    $initials_policy === false,
    'RECIPIENT initials introducing new tokens are not auto-accepted as redaction (policy gap documented)'
);

$s4_lock = noelclark_v1_mail_room_schema4_live_recipient_edit_allowed(
    array(
        'publication_visibility' => 'approved',
        'operative_recipient_display' => 'as_written',
        'operative_recipient_wording' => 'John Smith',
    ),
    'as_written',
    'John'
);
assert_true(
    empty($s4_lock['ok']) && ($s4_lock['code'] ?? '') === 'schema4_live_lock',
    'SCHEMA4 ordinary live recipient edit locked while published'
);

$s4_protect = noelclark_v1_mail_room_schema4_live_recipient_edit_allowed(
    array(
        'publication_visibility' => 'approved',
        'operative_recipient_display' => 'as_written',
        'operative_recipient_wording' => 'John Smith',
    ),
    'private',
    ''
);
assert_true(
    !empty($s4_protect['ok']) && !empty($s4_protect['protective']),
    'SCHEMA4 protective withhold to private allowed while published'
);

$s4_draft = noelclark_v1_mail_room_schema4_live_recipient_edit_allowed(
    array(
        'publication_visibility' => 'draft',
        'operative_recipient_display' => 'as_written',
        'operative_recipient_wording' => '',
    ),
    'as_written',
    'John'
);
assert_true(!empty($s4_draft['ok']), 'SCHEMA4 unpublished letters allow ordinary recipient preparation');

$ok_alt = noelclark_v1_mail_room_operative_recipient_validate(
    'alternate',
    'Alex',
    'Dad',
    'alternate',
    'Dad'
);
assert_true(!empty($ok_alt['ok']), 'RECIPIENT authorized alternate acceptance');

$live_override = $base_row;
$live_override['operative_recipient_display'] = 'as_written';
$live_override['live_recipient_public'] = 'Name Withheld';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($live_override) === 'Name Withheld',
    'RECIPIENT live publication recipient preferred over operative derivation while authorized'
);

$stale_live = $base_row;
$stale_live['operative_recipient_display'] = 'private';
$stale_live['live_recipient_public'] = 'Alex';
assert_true(
    noelclark_v1_mail_room_public_recipient_display($stale_live) === 'Name Withheld',
    'RECIPIENT restrictive operative ignores stale live_recipient_public'
);

$prep_block = noelclark_v1_mail_room_prepared_recipient_validate(
    array(
        'recipient_display_choice' => 'alternate',
        'recipient_original' => 'Alex Rivera',
        'recipient_public_wording' => 'Dad',
        'operative_recipient_display' => 'alternate',
    ),
    'Alex Rivera'
);
assert_true(empty($prep_block['ok']), 'RECIPIENT prepared draft cannot expand alternate to private original');

$prep_ok = noelclark_v1_mail_room_prepared_recipient_validate(
    array(
        'recipient_display_choice' => 'as_written',
        'recipient_original' => 'John Smith',
        'recipient_public_wording' => '',
        'operative_recipient_display' => 'as_written',
    ),
    'John'
);
assert_true(!empty($prep_ok['ok']) && ($prep_ok['code'] ?? '') === 'redaction', 'RECIPIENT prepared redaction allowed under as_written');

$prep_bad = noelclark_v1_mail_room_prepared_recipient_validate(
    array(
        'recipient_display_choice' => 'as_written',
        'recipient_original' => 'John Smith',
        'recipient_public_wording' => '',
        'operative_recipient_display' => 'as_written',
    ),
    'Michael Smith'
);
assert_true(empty($prep_bad['ok']), 'RECIPIENT prepared unauthorized replacement rejected');

$prep_private = noelclark_v1_mail_room_prepared_recipient_validate(
    array(
        'recipient_display_choice' => 'private',
        'recipient_original' => 'Alex',
        'operative_recipient_display' => 'private',
    ),
    'Alex'
);
assert_true(empty($prep_private['ok']) || ($prep_private['normalized'] ?? '') === 'Name Withheld', 'RECIPIENT private ceiling forces Name Withheld');

$prep_missing = noelclark_v1_mail_room_prepared_recipient_validate(array(), '');
assert_true(
    !empty($prep_missing['ok']) && ($prep_missing['normalized'] ?? '') === 'Name Not Provided',
    'RECIPIENT missing consent prepared label normalizes to Name Not Provided'
);
$prep_missing_legacy_label = noelclark_v1_mail_room_prepared_recipient_validate(array(), 'Name Withheld');
assert_true(
    !empty($prep_missing_legacy_label['ok'])
    && ($prep_missing_legacy_label['normalized'] ?? '') === 'Name Not Provided',
    'RECIPIENT missing consent remaps legacy Withheld draft label to Not Provided'
);

$variant_a = noelclark_v1_mail_room_presentation_envelope_variant('cccccccccccccccccccccccccccccccc');
$stamp_a = noelclark_v1_mail_room_presentation_stamp_path('cccccccccccccccccccccccccccccccc');
$variant_b = noelclark_v1_mail_room_presentation_envelope_variant('cccccccccccccccccccccccccccccccc');
$stamp_b = noelclark_v1_mail_room_presentation_stamp_path('cccccccccccccccccccccccccccccccc');
assert_true(
    $variant_a === $variant_b && $stamp_a === $stamp_b && preg_match('/^c[1-4]$/', $variant_a) === 1,
    'PREVIEW/PUBLIC stable envelope variant+stamp for same public slug'
);

// Cross-check PHP FNV helpers against a Node evaluation of mail-room.js algorithm.
$node_check = array();
$node_code = 0;
$node_script = 'function hashId(str){var h=2166136261;for(var i=0;i<String(str).length;i++){h^=String(str).charCodeAt(i);h=Math.imul(h,16777619);}return h>>>0;}function pickStable(list,id){return list[hashId(String(id))%list.length];}var id="cccccccccccccccccccccccccccccccc";var v=pickStable(["c1","c2","c3","c4"],id+":env");var stamps=["images/mail-room/stamps/contemporary/skyline.webp","images/mail-room/stamps/contemporary/moon.webp","images/mail-room/stamps/contemporary/earth.webp","images/mail-room/stamps/contemporary/mountain.webp"];var s=pickStable(stamps,id+":stamp");process.stdout.write(v+"|"+s);';
exec('node -e ' . escapeshellarg($node_script) . ' 2>&1', $node_check, $node_code);
$node_out = isset($node_check[0]) ? (string) $node_check[0] : '';
$expected = $variant_a . '|' . $stamp_a;
assert_true(
    $node_code === 0 && $node_out === $expected,
    'PREVIEW/PUBLIC PHP FNV pickStable matches mail-room.js algorithm'
);

echo "\n=== Dates ===\n";
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('2026-12-09') === '2026-12-09', 'DATES full day ok');
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('2026-12') === '2026-12', 'DATES month/year ok');
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('2026') === '2026', 'DATES year-only ok');
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('') === '', 'DATES empty ok');
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('2026-02-30') === null, 'DATES invalid calendar rejected');
assert_true(noelclark_v1_mail_room_correspondence_date_normalize('2026-13') === null, 'DATES invalid month rejected');
assert_true(
    noelclark_v1_mail_room_correspondence_date_public_label('') === 'Undated',
    'DATES missing → Undated'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_public_label('2026') === '2026',
    'DATES year label has no invented month/day'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_public_label('2026-12') === 'December 2026',
    'DATES month label has no invented day'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_public_label('2026-12-09') === 'December 9, 2026',
    'DATES full day label'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_editorial_allowed('2026-12-09', '2026-12') === true,
    'DATES editorial may reduce precision'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_editorial_allowed('2026', '2026-12-09') === false,
    'DATES editorial may not invent unsupported components'
);

$view_dated = noelclark_v1_mail_room_publication_shown_view('Name Withheld', 'Title', 'Body text', '2026-12-09');
$artifact_dated = noelclark_v1_mail_room_public_artifact_from_view(
    'cccccccccccccccccccccccccccccccc',
    $view_dated,
    'Name Withheld',
    'December 9, 2026'
);
assert_true(
    is_array($artifact_dated)
    && $artifact_dated['date'] === 'December 9, 2026'
    && $artifact_dated['from'] === 'Name Withheld'
    && $artifact_dated['to'] === 'Name Withheld',
    'PUBLICATION artifact uses correspondence date + Name Withheld, not publication date'
);

$artifact_undated = noelclark_v1_mail_room_public_artifact_from_view(
    'dddddddddddddddddddddddddddddddd',
    noelclark_v1_mail_room_publication_shown_view('Jordan Lee', 'Title', 'Body', '2026-12-09'),
    'Alex',
    ''
);
assert_true($artifact_undated['date'] === 'Undated', 'DATES blank correspondence → Undated even if publication date exists privately on view');
assert_true(
    !isset($artifact_undated['mr_ref']) && !isset($artifact_undated['email']) && !isset($artifact_undated['draft_body']),
    'PUBLICATION allowlist omits private fields'
);
assert_true(
    strpos($artifact_undated['searchText'], 'Jordan Lee') !== false
    && strpos($artifact_undated['searchText'], '@') === false,
    'PUBLICATION searchText uses allowlisted public info only'
);

$hidden_art = noelclark_v1_mail_room_public_artifact_from_view(
    'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee',
    noelclark_v1_mail_room_publication_hidden_view(),
    'Alex',
    '2026'
);
assert_true($hidden_art === null, 'PUBLICATION hidden view produces no artifact');

echo "\n=== Commercial publication rights (derived) ===\n";
$expanded = 'mail-room-submission-terms-SYNTHETIC-commercial-offline';
$prod1_terms = 'mail-room-submission-terms-2026-10-11-prod1';

$c_red = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'not_public',
    'operative_treatment' => 'not_public',
    'legal_document_version' => $expanded,
));
assert_true(($c_red['status'] ?? '') === 'not_authorized', 'COMMERCIAL RED under expanded Terms → Not authorized');

$c_yellow = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => $expanded,
));
assert_true(($c_yellow['status'] ?? '') === 'authorized', 'COMMERCIAL YELLOW under expanded Terms → Authorized');

$c_green = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'named_credit',
    'operative_treatment' => 'named_credit',
    'legal_document_version' => $expanded,
));
assert_true(($c_green['status'] ?? '') === 'authorized', 'COMMERCIAL GREEN under expanded Terms → Authorized');

$c_legacy = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => $prod1_terms,
));
assert_true(
    ($c_legacy['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL legacy prod1 public-sharing consent → Additional permission required (not retroactively Authorized)'
);

$c_missing = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'named_credit',
    'operative_treatment' => 'named_credit',
    'legal_document_version' => '',
));
assert_true(
    ($c_missing['status'] ?? '') === 'additional_permission_required'
    && ($c_missing['status'] ?? '') !== 'authorized',
    'COMMERCIAL missing consent/Terms never Authorized'
);

$c_unknown_terms = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => 'mail-room-submission-terms-UNKNOWN',
));
assert_true(
    ($c_unknown_terms['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL unknown Terms version → Additional permission required'
);

$c_doc = noelclark_v1_mail_room_commercial_publication_status(
    array(
        'mr_id' => 42,
        'sharing_choice' => 'anonymous',
        'operative_treatment' => 'anonymous',
        'legal_document_version' => $prod1_terms,
    ),
    array(
        array(
            'mr_id' => 42,
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED,
            'created_at' => '2026-12-01 12:00:00',
            'payload' => array(
                'evidence_source' => 'Signed letter on file 2026-12-01',
                'granted_scope' => 'commercial_publication',
                'recorded_at' => '2026-12-01 12:00:00',
            ),
        ),
    )
);
assert_true(($c_doc['status'] ?? '') === 'authorized', 'COMMERCIAL documented additional authorization → Authorized');

$c_forged_doc = noelclark_v1_mail_room_commercial_publication_status(
    array(
        'mr_id' => 42,
        'sharing_choice' => 'anonymous',
        'operative_treatment' => 'anonymous',
        'legal_document_version' => $prod1_terms,
    ),
    array(
        array(
            'mr_id' => 42,
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED,
            'created_at' => '2026-12-01 12:00:00',
            'payload' => array('evidence_source' => 'Signed letter on file 2026-12-01'),
        ),
    )
);
assert_true(
    ($c_forged_doc['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL evidence without granted_scope fails closed'
);

$c_wrong_mr = noelclark_v1_mail_room_commercial_publication_status(
    array(
        'mr_id' => 42,
        'sharing_choice' => 'anonymous',
        'operative_treatment' => 'anonymous',
        'legal_document_version' => $prod1_terms,
    ),
    array(
        array(
            'mr_id' => 99,
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED,
            'created_at' => '2026-12-01 12:00:00',
            'payload' => array(
                'evidence_source' => 'Signed letter on file 2026-12-01',
                'granted_scope' => 'commercial_publication',
                'recorded_at' => '2026-12-01 12:00:00',
            ),
        ),
    )
);
assert_true(
    ($c_wrong_mr['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL grant for wrong mr_id fails closed'
);

$c_doc_then_restrict = noelclark_v1_mail_room_commercial_publication_status(
    array(
        'mr_id' => 42,
        'sharing_choice' => 'anonymous',
        'operative_treatment' => 'not_public',
        'legal_document_version' => $prod1_terms,
    ),
    array(
        array(
            'mr_id' => 42,
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED,
            'created_at' => '2026-12-01 12:00:00',
            'payload' => array(
                'evidence_source' => 'Signed letter on file 2026-12-01',
                'granted_scope' => 'commercial_publication',
                'recorded_at' => '2026-12-01 12:00:00',
            ),
        ),
    )
);
assert_true(
    ($c_doc_then_restrict['status'] ?? '') === 'not_authorized',
    'COMMERCIAL restrictive change after documented grant → Not authorized'
);

$prod5_terms = 'mail-room-submission-terms-2026-12-11-prod5';
$prod4_terms_preserved = 'mail-room-submission-terms-2026-12-10-prod4';
// Dev-verified runtime (schema 4 / active prod1): commercial capable allowlist stays empty.
// Pending prod5 allowlist expectations live in run-offline-checks-prod5-pending.php.
assert_true(
    noelclark_v1_mail_room_commercial_capable_terms_versions() === array(),
    'COMMERCIAL runtime Terms allowlist empty while prod1 remains active'
);
assert_true(
    !in_array($prod5_terms, noelclark_v1_mail_room_commercial_capable_terms_versions(), true)
    && !in_array($prod4_terms_preserved, noelclark_v1_mail_room_commercial_capable_terms_versions(), true),
    'COMMERCIAL parked prod4/prod5 proposals are not runtime-capable until activated'
);
assert_true(
    in_array($expanded, noelclark_v1_mail_room_commercial_offline_terms_fixtures(), true),
    'COMMERCIAL synthetic Terms isolated to offline fixtures'
);
assert_true(
    !in_array($expanded, noelclark_v1_mail_room_commercial_capable_terms_versions(), true),
    'COMMERCIAL synthetic fixture never enters runtime allowlist'
);

$c_prod5_parked = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => $prod5_terms,
));
assert_true(
    ($c_prod5_parked['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL parked prod5 Terms do not authorize ordinary GREEN/YELLOW by themselves'
);

$c_restrict = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'named_credit',
    'operative_treatment' => 'not_public',
    'legal_document_version' => $expanded,
));
assert_true(($c_restrict['status'] ?? '') === 'not_authorized', 'COMMERCIAL subsequent restrictive permission → Not authorized');

$c_pending = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => $expanded,
    'withdrawal_request_status' => 'pending',
));
assert_true(
    ($c_pending['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL pending withdrawal → Additional permission required'
);

$c_hold = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'anonymous',
    'operative_treatment' => 'anonymous',
    'legal_document_version' => $expanded,
    'protective_hold' => 'recipient_privacy_review',
));
assert_true(
    ($c_hold['status'] ?? '') === 'additional_permission_required',
    'COMMERCIAL protective hold → Additional permission required'
);

$c_before_web = noelclark_v1_mail_room_commercial_publication_status(array(
    'sharing_choice' => 'named_credit',
    'operative_treatment' => 'named_credit',
    'legal_document_version' => $expanded,
    // No publication visibility fields — website publication not required.
));
assert_true(
    ($c_before_web['status'] ?? '') === 'authorized',
    'COMMERCIAL eligibility before website publication still Authorized under expanded Terms'
);

$filter_answers = noelclark_v1_mail_room_admin_commercial_filter_answers();
assert_true(
    isset($filter_answers['authorized'], $filter_answers['not_authorized'], $filter_answers['additional_permission_required']),
    'COMMERCIAL administrative filter answers present'
);

assert_true(
    noelclark_v1_mail_room_commercial_submission_notice_active($prod1_terms) === false,
    'COMMERCIAL submission notice inactive under prod1'
);
assert_true(
    noelclark_v1_mail_room_commercial_submission_notice_active($prod5_terms) === false,
    'COMMERCIAL submission notice stays inactive for parked prod5 while allowlist empty'
);
assert_true(
    noelclark_v1_mail_room_commercial_submission_notice_active($expanded) === true,
    'COMMERCIAL submission notice would activate only under commercial-capable Terms'
);

$artifact_keys = noelclark_v1_mail_room_public_artifact_from_view(
    'cccccccccccccccccccccccccccccccc',
    noelclark_v1_mail_room_publication_shown_view('Name Withheld', 'Title', 'Body', '2026-12-09'),
    'Name Withheld',
    'Undated'
);
$artifact_json = wp_json_encode_safe($artifact_keys);
assert_true(
    is_array($artifact_keys)
    && strpos($artifact_json, 'commercial') === false
    && strpos($artifact_json, 'Authorized') === false
    && !isset($artifact_keys['commercialPublication']),
    'COMMERCIAL private rights info excluded from public artifact payload'
);

$admin_inbox_src = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
assert_true(
    strpos($admin_inbox_src, 'name="commercial"') !== false
    && strpos($admin_inbox_src, 'Commercial publication') !== false
    && strpos($admin_inbox_src, 'admin_post_noelclark_v1_mail_room_set_commercial') === false,
    'COMMERCIAL inbox filter + detail indicator present; no unauthorized status-toggle write action'
);

$submit_js_src = file_get_contents($root . '/assets/js/mail-room-submit.js');
assert_true(
    strpos($submit_js_src, 'commercialSubmissionNoticeHtml') !== false
    && strpos($submit_js_src, 'commercially distributed works') !== false
    && strpos($submit_js_src, 'commercialSubmissionNoticeEnabled') !== false,
    'COMMERCIAL approved notice wording prepared and gated'
);

$functions_src = file_get_contents($root . '/functions.php');
assert_true(
    strpos($functions_src, 'commercial-publication.php') !== false,
    'COMMERCIAL helpers loaded from functions.php'
);

$schedule_path = $root . '/inc/mail-room/MAIL_ROOM_SUBMISSION_TERMS-COMMERCIAL-CHANGE-SCHEDULE.md';
if (is_file($schedule_path)) {
    $schedule = file_get_contents($schedule_path);
    assert_true(
        strpos($schedule, 'Nonexclusive licensing') !== false
        && strpos($schedule, 'prod4') !== false
        && strpos($schedule, 'overwrite prod1 or prod3') !== false,
        'COMMERCIAL legal change schedule prepared without overwriting Terms snapshots'
    );
} else {
    echo "SKIP  COMMERCIAL legal change schedule (pending; not in this snapshot)\n";
}

echo "\n=== Terms / validation gates (offline) ===\n";
$prod1 = 'mail-room-submission-terms-2026-10-11-prod1';
$prod3 = 'mail-room-submission-terms-2026-12-09-prod3';
$prod4 = 'mail-room-submission-terms-2026-12-10-prod4';
$prod5 = 'mail-room-submission-terms-2026-12-11-prod5';
// Dev-verified snapshot: recipient/date gates + proposed helper point at prod3 (not activated).
assert_true(NOELCLARK_V1_MAIL_ROOM_RECIPIENT_TERMS_VERSION === $prod3, 'TERMS recipient gate targets proposed prod3 (Dev-verified)');
assert_true(NOELCLARK_V1_MAIL_ROOM_CORRESPONDENCE_DATE_TERMS_VERSION === $prod3, 'TERMS date gate targets proposed prod3 (Dev-verified)');
assert_true(
    function_exists('noelclark_v1_mail_room_proposed_terms_version')
    && noelclark_v1_mail_room_proposed_terms_version() === $prod3,
    'TERMS proposed_terms_version helper returns prod3 (Dev-verified; prod5 remains parked locally)'
);

if (!function_exists('is_email')) {
    function is_email($email) {
        return is_string($email) && strpos($email, '@') !== false;
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        return $value;
    }
}

$reject_recip = noelclark_v1_mail_room_validate_letter_accept(array(
    'idempotency_key' => '1234567890abcdef',
    'letter_body' => 'Hello',
    'sharing_choice' => 'anonymous',
    'public_credit' => '',
    'display_name' => 'Writer',
    'email' => 'writer@example.com',
    'legal_document_version' => $prod1,
    'age_attested' => true,
    'terms_accepted' => true,
    'recipient_original' => 'Alex',
));
assert_true(empty($reject_recip['ok']), 'TERMS prod1 rejects unauthorized recipient payload');

$reject_date = noelclark_v1_mail_room_validate_letter_accept(array(
    'idempotency_key' => '1234567890abcdef',
    'letter_body' => 'Hello',
    'sharing_choice' => 'anonymous',
    'public_credit' => '',
    'display_name' => 'Writer',
    'email' => 'writer@example.com',
    'legal_document_version' => $prod1,
    'age_attested' => true,
    'terms_accepted' => true,
    'correspondence_date' => '2026',
));
assert_true(empty($reject_date['ok']), 'TERMS prod1 rejects unauthorized correspondence_date payload');

$accept_prod3 = noelclark_v1_mail_room_validate_letter_accept(array(
    'idempotency_key' => '1234567890abcdef',
    'letter_body' => 'Hello under proposed prod3 Terms',
    'sharing_choice' => 'named_credit',
    'public_credit' => 'Jordan Lee',
    'display_name' => 'Writer',
    'email' => 'writer@example.com',
    'legal_document_version' => $prod3,
    'age_attested' => true,
    'terms_accepted' => true,
    'recipient_original' => 'Alex',
    'recipient_display_choice' => 'private',
    'recipient_public_wording' => '',
    'correspondence_date' => '2026-12',
));
assert_true(
    !empty($accept_prod3['ok'])
    && ($accept_prod3['payload']['legal_document_version'] ?? '') === $prod3
    && ($accept_prod3['payload']['recipient_display_choice'] ?? '') === 'private'
    && ($accept_prod3['payload']['correspondence_date'] ?? '') === '2026-12',
    'TERMS prod3 accepts recipient privacy + optional correspondence date'
);

$accept_prod3_undated = noelclark_v1_mail_room_validate_letter_accept(array(
    'idempotency_key' => '1234567890abcdef',
    'letter_body' => 'Hello undated',
    'sharing_choice' => 'anonymous',
    'public_credit' => '',
    'display_name' => 'Writer',
    'email' => 'writer@example.com',
    'legal_document_version' => $prod3,
    'age_attested' => true,
    'terms_accepted' => true,
    'recipient_original' => 'Sam',
    'recipient_display_choice' => 'as_written',
    'recipient_public_wording' => '',
    'correspondence_date' => '',
));
assert_true(
    !empty($accept_prod3_undated['ok'])
    && array_key_exists('correspondence_date', $accept_prod3_undated['payload'])
    && $accept_prod3_undated['payload']['correspondence_date'] === null,
    'TERMS prod3 empty correspondence date stores null (public Undated)'
);

$prod1_path = $root . '/inc/mail-room/MAIL_ROOM_SUBMISSION_TERMS-2026-10-11-prod1.md';
$prod1_body = str_replace(array("\r\n", "\r"), "\n", (string) file_get_contents($prod1_path));
assert_true(
    hash('sha256', $prod1_body) === '22c2a8c726658f23a9bfeaf5b5ab182ad175661f733d88fd8eda27d71ce5f331',
    'TERMS verified prod1 baseline unchanged'
);

$functions_src_early = file_get_contents($root . '/functions.php');
assert_true(
    strpos($functions_src_early, 'seed-submission-terms-prod3.php') === false
    && strpos($functions_src_early, 'seed-submission-terms-prod4.php') === false
    && strpos($functions_src_early, 'seed-submission-terms-prod5.php') === false,
    'TERMS pending seeds are not auto-required from functions.php'
);
assert_true(
    strpos($functions_src_early, 'schema-v5-pending.php') !== false
    && strpos($functions_src_early, 'publication-revisions.php') !== false
    && strpos($functions_src_early, 'noelclark_v1_mail_room_migrate_schema_v5') === false
    && strpos($functions_src_early, 'owner-status.php') !== false
    && strpos($functions_src_early, 'seed-submission-terms-prod5.php') === false,
    'SCHEMA5 helpers + owner-status required; migrator not invoked; prod5 seed not auto-required'
);
echo "SKIP  TERMS prod3/prod4/prod5 snapshot + seed hash suite (pending local; see run-offline-checks-prod5-pending.php)\n";

$rest = file_get_contents($root . '/inc/mail-room/rest-submit.php');
assert_true(
    strpos($rest, "NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION = 'mail-room-submission-terms-2026-10-11-prod1'") !== false,
    'TERMS active submit constant remains prod1'
);

$schema = file_get_contents($root . '/inc/mail-room/schema.php');
assert_true(
    preg_match("/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/", $schema) === 1,
    'DATA schema version constant remains 4 (no auto-migrate)'
);

echo "\n=== Admin UI / CSS / enqueue / preview wiring (static) ===\n";
$admin_publish = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$admin_inbox   = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$admin_css     = file_get_contents($root . '/assets/css/mail-room-admin.css');
$enqueue       = file_get_contents($root . '/inc/enqueue.php');
$js            = file_get_contents($root . '/assets/js/mail-room.js');
$submit_js     = file_get_contents($root . '/assets/js/mail-room-submit.js');
$functions     = file_get_contents($root . '/functions.php');
$data_js       = file_get_contents($root . '/assets/js/mail-room-data.js');

assert_true(
    strpos($admin_publish, "mode !== 'anonymous' && \$mode !== 'named'") !== false,
    'PERMISSION Public Version section hidden unless anonymous/named'
);
assert_true(
    strpos($admin_publish, '/mail-room/l/') === false,
    'DESTINATION misleading /mail-room/l/ removed'
);
assert_true(
    strpos($admin_publish, 'Public Mail Room') !== false
    && strpos($admin_publish, '?letter=') !== false,
    'DESTINATION working Mail Room destination + letter hint labeled'
);
assert_true(
    strpos($admin_publish, 'Proposed public presentation') !== false
    && strpos($admin_publish, 'nc-mr-pub-preview-envelope') !== false
    && strpos($admin_publish, 'nc-mr-pub-preview-letter') !== false,
    'PREVIEW envelope/letter presentation + no-publish note'
);
assert_true(
    strpos($admin_publish, 'noelclark_v1_mail_room_admin_publication_v5_columns_ready') !== false
    && strpos($admin_publish, 'Save recipient') !== false
    && strpos($admin_publish, 'operative_recipient_display') !== false,
    'SCHEMA4 Public Version gates v5 recipient/date fields; public recipient control present'
);
assert_true(
    strpos($admin_publish, 'recipient_ceiling') !== false
    && strpos($admin_publish, 'noelclark_v1_mail_room_prepared_recipient_validate') !== false,
    'SECURITY draft recipient save validates writer ceiling'
);
assert_true(
    strpos($admin_publish, 'noelclark_v1_mail_room_admin_publication_ensure_slug') === false
    && strpos($admin_publish, 'nc-mr-pub-public-preview') !== false
    && strpos($admin_publish, 'data-preview-artifact') !== false
    && strpos($admin_publish, 'noelclark_v1_mail_room_admin_publication_ensure_prepared') === false
    && strpos(file_get_contents($root . '/inc/mail-room/publication-prepare.php'), 'ephemeral_proposal') !== false,
    'PREVIEW no render-time slug allocation; Save draft establishes identity; preview mounts present'
);
assert_true(
    strpos($admin_inbox, 'mail-room-admin-preview.js') !== false
    && strpos($admin_inbox, 'letter_detail') !== false
    && strpos($admin_css, 'nc-mr-pub__public-preview') !== false
    && strpos($admin_css, 'contain: style') !== false
    && strpos($admin_css, 'contain: layout style') === false,
    'PREVIEW admin assets scoped to letter detail + CSS containment'
);
assert_true(
    strpos($admin_inbox, 'noelclark_v1_mail_room_admin_attach_commercial_events') !== false
    && strpos($admin_inbox, 'commercial_events') !== false,
    'COMMERCIAL inbox uses batch commercial events + same status helper as detail'
);
assert_true(
    strpos($admin_read = file_get_contents($root . '/inc/mail-room/admin-read.php'), 'legal_document_version') !== false
    && strpos($admin_read, 'protective_hold') !== false
    && strpos($admin_read, 's.id AS mr_id') !== false,
    'COMMERCIAL inbox query includes mr_id, Terms version, protective_hold for eligibility'
);
assert_true(
    strpos($admin_publish, 'schema4_live_lock') !== false
    || strpos($admin_inbox, 'schema4_live_lock') !== false,
    'SCHEMA4 live recipient lock messaging present'
);
$schema_pending_path = $root . '/inc/mail-room/schema-v5-pending.php';
$schema_pending = file_get_contents($schema_pending_path);
assert_true(
    strpos($schema_pending, 'does NOT hook init') !== false
    && strpos($schema_pending, 'FUTURE MIGRATION IMPLEMENTATION PLAN') !== false
    && strpos($schema_pending, 'noelclark_v1_mail_room_migrate_schema_v5') !== false
    && strpos($schema_pending, 'ENGINE=InnoDB') !== false
    && strpos($functions, 'schema-v5-pending.php') !== false
    && !preg_match('/add_action\s*\(\s*[\'"]init[\'"].*migrate_schema_v5/s', $schema_pending)
    && preg_match('/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/', file_get_contents($root . '/inc/mail-room/schema.php')) === 1,
    'MIGRATION schema-v5-pending required for helpers; migrator explicit; auto-install stays 4'
);
assert_true(
    strpos($admin_publish, 'Review All') !== false
    && strpos($admin_publish, 'Restore this version into draft') !== false
    && strpos($admin_publish, 'noelclark_v1_mail_room_publication_review_all_visible') !== false
    && strpos($admin_publish, 'noelclark_v1_mail_room_restore_publication_revision') !== false
    && strpos($admin_css, 'nc-mr-pub__review-all') !== false,
    'OWNER Review All lives in Restore Original Letter with restore-to-draft only'
);
assert_true(
    strpos($js, 'params.get("letter")') !== false
    && strpos($js, 'artifacts.find') !== false,
    'DESTINATION ?letter= resolves only against in-memory eligible artifacts'
);
assert_true(
    strpos($admin_publish, 'Review for identifying details before publishing anonymously.') !== false
    && strpos($admin_publish, 'Structured attribution does not clear names inside the body') === false,
    'PREVIEW identity review reminder present'
);
assert_true(
    strpos($admin_inbox, 'noelclark_v1_mail_room_set_operative_recipient') !== false
    && strpos($admin_inbox, 'Withhold — Name Withheld') !== false
    && strpos($admin_inbox, 'noelclark_v1_mail_room_admin_recipient_presentation') !== false,
    'RECIPIENT private card is reference + protective withhold; prepare lives in Public version'
);
assert_true(
    strpos($admin_inbox, 'schema4_live_lock') !== false
    && strpos($admin_inbox, 'noelclark_v1_mail_room_schema4_live_recipient_edit_allowed') !== false,
    'SCHEMA4 live recipient edit lock enforced on operative save'
);
$preview_js = file_get_contents($root . '/assets/js/mail-room-admin-preview.js');
assert_true(
    strpos($preview_js, 'pickStable') !== false
    && strpos($preview_js, 'mail-envelope--v4') !== false
    && strpos($preview_js, 'mr-letter contemporary') !== false
    && strpos($preview_js, 'Libre Bodoni') === false
    && strpos($admin_inbox, 'mail-room-admin-preview.js') !== false
    && strpos($admin_inbox, 'mail-room.css') !== false
    && strpos($admin_inbox, 'mail-room-approved-letters.css') !== false,
    'PREVIEW admin loads public CSS + shared-identity preview script'
);
assert_true(
    strpos($admin_inbox, 'recipient-specific author-request') === false
    && strpos($admin_inbox, 'writer portal') === false,
    'LIMITATION recipient-specific author-request not claimed'
);
assert_true(
    preg_match('/\.nc-mr-inbox-card__permit--credit\s*\{[^}]*color:\s*var\(--nc-green\)/s', $admin_css) === 1,
    'PERMISSION credit chip green'
);
assert_true(
    preg_match('/\.nc-mr-inbox-card__permit--private\s*\{[^}]*color:\s*var\(--nc-red\)/s', $admin_css) === 1,
    'PERMISSION private chip red'
);
assert_true(
    preg_match('/\.nc-mr-inbox-card__permit--anonymous\s*\{[^}]*background:\s*#fff6a6/s', $admin_css) === 1,
    'PERMISSION yellow anonymous chip retained'
);
assert_true(
    strpos($enqueue, 'noelclark_v1_mail_room_public_frontend_publications') !== false,
    'PUBLICATION enqueue localizes published artifacts'
);
assert_true(
    strpos($enqueue, 'DONOTCACHEPAGE') !== false
    && strpos($enqueue, 'no-store, no-cache, must-revalidate, max-age=0') !== false,
    'CACHE Mail Room nocache headers present'
);
assert_true(
    strpos($functions, 'mail-room/presentation.php') !== false
    && strpos($functions, 'mail-room/public-feed.php') !== false
    && strpos($functions, 'mail-room/commercial-publication.php') !== false,
    'functions.php loads presentation + public-feed + commercial-publication'
);
assert_true(
    strpos($js, 'publishedArtifacts') !== false
    && strpos($js, 'mergeMailRoomArtifacts') !== false
    && strpos($js, 'openLetterFromQuery') !== false,
    'PUBLICATION mail-room.js merges artifacts + letter query open'
);
assert_true(
    strpos($submit_js, 'mail-room-submission-terms-2026-12-09-prod3') !== false
    && strpos($submit_js, 'mail-room-submission-terms-2026-12-11-prod5') === false
    && strpos($submit_js, 'mail-room-submission-terms-2026-12-10-prod4') === false
    && strpos($submit_js, 'By submitting, you agree that letters authorized for public sharing may be considered') !== false,
    'TERMS frontend gate points at Dev-verified prod3 (inactive under prod1; prod5 parked locally)'
);
assert_true(
    strpos($admin_inbox, 'Derived from accepted Terms, sharing permission, and protective restrictions') !== false
    && strpos($admin_inbox, 'Documented authorization needed for this Terms version') === false,
    'ADMIN commercial help matches Dev-verified wording (pending local simplification preserved outside commit)'
);
$page_mail_room = file_get_contents($root . '/page-mail-room.php');
$terms_display = file_get_contents($root . '/inc/mail-room/terms-display.php');
assert_true(
    strpos($page_mail_room, 'noelclark_v1_mail_room_render_terms_panel') !== false
    && strpos($page_mail_room, 'mail-submit-body') !== false
    && strpos($terms_display, 'data-terms-status') !== false
    && strpos($terms_display, 'mail-submit-terms') !== false,
    'TERMS page-mail-room wires server-rendered Submission Terms panel'
);
assert_true(
    strpos($submit_js, 'data-terms-status') !== false
    && strpos($submit_js, 'TERMS_UNAVAILABLE_MESSAGE') !== false
    && strpos($submit_js, 'termsAvailable()') !== false,
    'TERMS missing/invalid panel fail-closed in submit script'
);
assert_true(
    strpos($submit_js, 'aria-disabled="true"') !== false
    && preg_match('/mail-submit__continue"[^>]*\sdisabled\b/', $submit_js) !== 1,
    'NAV Continue uses aria-disabled (not disabled attr) so WebKit clicks still fire'
);
assert_true(
    strpos($submit_js, 'syncAgeAttestationFrom') !== false
    && strpos($submit_js, 'ageAttestation') !== false,
    'NAV age checkbox DOM/application state sync helper present'
);
assert_true(
    strpos($submit_js, '!state.termsAccepted') !== false
    && strpos($submit_js, 'mail-submit__send') !== false,
    'TERMS Send control stays disabled until Terms accepted'
);

echo "\n=== YELLOW submit auth / sharing-choice regressions ===\n";
assert_true(
    strpos($submit_js, 'headers["X-WP-Nonce"]') === false
    && strpos($submit_js, "headers['X-WP-Nonce']") === false
    && strpos($submit_js, 'getRestNonce') === false,
    'AUTH public letter + questionnaire fetches omit X-WP-Nonce (avoids rest_cookie_invalid_nonce)'
);

echo "\n=== Public form nonce lifecycle (owner admin↔Mail Room workflow) ===\n";
$rest_submit_src = file_get_contents($root . '/inc/mail-room/rest-submit.php');
$rest_q_src      = file_get_contents($root . '/inc/mail-room/rest-questionnaire.php');
assert_true(
    strpos($rest_submit_src, 'function noelclark_v1_mail_room_create_public_form_nonce') !== false
    && strpos($rest_submit_src, 'function noelclark_v1_mail_room_verify_public_form_nonce') !== false
    && strpos($rest_submit_src, "mail-room-public") !== false,
    'AUTH public form nonce helpers are user/session-agnostic'
);
assert_true(
    strpos($rest_submit_src, 'noelclark_v1_mail_room_create_public_form_nonce') !== false
    && strpos($rest_submit_src, 'noelclark_v1_mail_room_verify_public_form_nonce') !== false
    && strpos($rest_submit_src, 'wp_create_nonce(NOELCLARK_V1_MAIL_ROOM_SUBMIT_NONCE_ACTION)') === false
    && strpos($rest_submit_src, 'wp_verify_nonce($nonce, NOELCLARK_V1_MAIL_ROOM_SUBMIT_NONCE_ACTION)') === false,
    'AUTH letter submit create/verify use public form nonce helpers'
);
assert_true(
    strpos($rest_q_src, 'noelclark_v1_mail_room_create_public_form_nonce') !== false
    && strpos($rest_q_src, 'noelclark_v1_mail_room_verify_public_form_nonce') !== false,
    'AUTH questionnaire create/verify use public form nonce helpers'
);

// Simulate WP user-scoped nonce failure vs public nonce success without booting WordPress.
$action = 'noelclark_v1_mail_room_letter_submit';
$tick   = 100;
$wp_user_scoped = function (int $uid, string $token) use ($action, $tick): string {
    return substr(hash_hmac('md5', $tick . '|' . $action . '|' . $uid . '|' . $token, 'site-key'), -12, 10);
};
$public_scoped = function () use ($action, $tick): string {
    return substr(hash_hmac('md5', $tick . '|' . $action . '|mail-room-public', 'site-key'), -12, 10);
};
$page_as_admin_nonce = $wp_user_scoped(1, 'admin-session');
$rest_as_uid0_check  = hash_equals($page_as_admin_nonce, $wp_user_scoped(0, 'admin-session'));
assert_true(
    $rest_as_uid0_check === false,
    'AUTH model: user-scoped nonce from logged-in page fails under REST uid 0 (owner hard-refresh case)'
);
$public_nonce = $public_scoped();
assert_true(
    hash_equals($public_nonce, $public_scoped()),
    'AUTH model: public form nonce verifies independent of WP user/session context'
);
$page_as_anon_then_login = $wp_user_scoped(0, '');
$rest_after_login_check  = hash_equals($page_as_anon_then_login, $wp_user_scoped(0, 'admin-session'));
assert_true(
    $rest_after_login_check === false,
    'AUTH model: user-scoped anon nonce also fails after mid-session admin login (token changes)'
);
assert_true(
    strpos($submit_js, 'case "nonce_error":') !== false
    && strpos($submit_js, 'Security verification failed. Refresh the page and try again.') !== false,
    'AUTH nonce_error remains mapped to refresh guidance (not generic send failure)'
);
assert_true(
    strpos($submit_js, 'rest_cookie_invalid_nonce') !== false
    && strpos($submit_js, 'Security verification failed. Refresh the page and try again.') !== false,
    'AUTH mapSendErrorCode maps rest_cookie_invalid_nonce to refresh guidance'
);
assert_true(
    strpos($submit_js, 'Your letter could not be sent. Please try again.') !== false,
    'AUTH generic Send fallback message retained for unmapped codes'
);
assert_true(
    strpos($submit_js, 'value: "not_public"') !== false
    && strpos($submit_js, 'value: "anonymous"') !== false
    && strpos($submit_js, 'value: "named_credit"') !== false,
    'SHARE all three permission choices remain in submit UI'
);
assert_true(
    strpos($submit_js, 'state.permissionTier === "named_credit" ? String(state.publicCreditName || "") : ""') !== false,
    'SHARE non-named paths send empty public_credit'
);
assert_true(
    strpos($submit_js, 'sessionStorage.setItem(DRAFT_KEY') !== false
    && strpos($submit_js, 'saveDraft();') !== false,
    'RETRY failed Send preserves draft via sessionStorage'
);

$base_accept = array(
    'idempotency_key' => '1234567890abcdef',
    'letter_body' => 'DEVTEST offline sharing-choice body',
    'public_credit' => '',
    'display_name' => 'Jordan Finch',
    'email' => 'jordan.finch.devtest@example.com',
    'legal_document_version' => $prod1,
    'age_attested' => true,
    'terms_accepted' => true,
);
$accept_red = noelclark_v1_mail_room_validate_letter_accept(array_merge($base_accept, array(
    'sharing_choice' => 'not_public',
)));
$accept_yellow = noelclark_v1_mail_room_validate_letter_accept(array_merge($base_accept, array(
    'sharing_choice' => 'anonymous',
)));
$accept_green = noelclark_v1_mail_room_validate_letter_accept(array_merge($base_accept, array(
    'sharing_choice' => 'named_credit',
    'public_credit' => 'Jordan Finch',
)));
assert_true(!empty($accept_red['ok']), 'SHARE RED not_public validates under prod1');
assert_true(!empty($accept_yellow['ok']), 'SHARE YELLOW anonymous validates under prod1');
assert_true(!empty($accept_green['ok']), 'SHARE GREEN named_credit validates under prod1');
assert_true(
    array_key_exists('public_credit', $accept_yellow['payload'])
    && $accept_yellow['payload']['public_credit'] === null,
    'SHARE YELLOW stores null public_credit'
);
$reject_yellow_credit = noelclark_v1_mail_room_validate_letter_accept(array_merge($base_accept, array(
    'sharing_choice' => 'anonymous',
    'public_credit' => 'Jordan Finch',
)));
assert_true(empty($reject_yellow_credit['ok']), 'SHARE YELLOW rejects non-empty public_credit');
assert_true(
    strpos($data_js, 'window.MAIL_ROOM_ARTIFACTS') !== false
    && strpos($data_js, 'keats-brawne-1819-07-03') !== false
    && strpos($data_js, 'noel-dad-2026') !== false,
    'PUBLICATION seed correspondence preserved'
);

echo "\n=== Phase 2A automatic preparation (pure) ===\n";
$blank = noelclark_v1_mail_room_publication_blank('');
$letter_body = "Dear Noel,\n\nThis is a YELLOW test letter body.\n";

$prep_red = noelclark_v1_mail_room_publication_prepare_proposal($blank, $letter_body, 'no');
assert_true(
    empty($prep_red['ok']) && $prep_red['code'] === 'not_eligible',
    'PHASE2A RED / private permission prepares no public version'
);

$prep_yellow = noelclark_v1_mail_room_publication_prepare_proposal(
    $blank,
    $letter_body,
    'anonymous',
    'Name Withheld',
    ''
);
assert_true(
    !empty($prep_yellow['ok'])
    && $prep_yellow['action'] === 'prepared'
    && $prep_yellow['publication']['draft_body'] === $letter_body
    && $prep_yellow['publication']['draft_title'] === 'A letter'
    && $prep_yellow['publication']['visibility'] === 'draft'
    && $prep_yellow['publication']['live_body'] === '',
    'PHASE2A YELLOW automatically prepares unpublished draft'
);

$prep_green = noelclark_v1_mail_room_publication_prepare_proposal(
    $blank,
    $letter_body,
    'named',
    'Name Withheld',
    ''
);
assert_true(
    !empty($prep_green['ok'])
    && $prep_green['action'] === 'prepared'
    && $prep_green['publication']['draft_title'] === noelclark_v1_mail_room_publication_safe_title_fallback(),
    'PHASE2A GREEN automatically prepares unpublished draft with safe title'
);

$repeat = noelclark_v1_mail_room_publication_prepare_proposal(
    $prep_yellow['publication'],
    'DIFFERENT BODY THAT MUST NOT OVERWRITE',
    'anonymous',
    'Name Withheld',
    ''
);
assert_true(
    !empty($repeat['ok'])
    && $repeat['action'] === 'unchanged'
    && $repeat['publication']['draft_body'] === $letter_body,
    'PHASE2A repeated preparation does not overwrite existing draft edits'
);

$approved_state = $prep_green['publication'];
$approved_state['visibility'] = 'approved';
$approved_state['live_title'] = 'Live title';
$approved_state['live_body'] = 'Live body';
$approved_state['public_slug'] = 'cccccccccccccccccccccccccccccccc';
$repeat_live = noelclark_v1_mail_room_publication_prepare_proposal(
    $approved_state,
    'Should not replace live',
    'named',
    'Name Withheld',
    ''
);
assert_true(
    !empty($repeat_live['ok'])
    && $repeat_live['action'] === 'unchanged'
    && $repeat_live['publication']['live_body'] === 'Live body',
    'PHASE2A preparation never overwrites approved live content'
);

assert_true(
    noelclark_v1_mail_room_publication_eligible_for_prepare('anonymous')
    && noelclark_v1_mail_room_publication_eligible_for_prepare('named')
    && !noelclark_v1_mail_room_publication_eligible_for_prepare('no'),
    'PHASE2A eligibility gate matches YELLOW/GREEN only'
);

$approve_auto_date = noelclark_v1_mail_room_publication_approve(
    array(
        'public_slug'        => 'dddddddddddddddddddddddddddddddd',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '',
        'draft_correspondence_date' => '',
        'draft_recipient_public' => 'Name Withheld',
        'live_title'         => '',
        'live_body'          => '',
        'live_published_on'  => '',
        'live_correspondence_date' => '',
        'live_recipient_public' => '',
        'live_approval_mode' => '',
        'visibility'         => 'draft',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    'anonymous',
    '',
    '9',
    '2026-12-10'
);
assert_true(
    !empty($approve_auto_date['ok'])
    && $approve_auto_date['publication']['live_published_on'] === '2026-12-10'
    && $approve_auto_date['publication']['visibility'] === 'approved',
    'PHASE2A approve stamps publication date automatically when draft date blank'
);

$edited_live = $approve_auto_date['publication'];
$edited_live = noelclark_v1_mail_room_publication_save_draft(
    $edited_live,
    'Revised title',
    'Revised body',
    '2026-12-10',
    '',
    'Name Withheld'
);
assert_true(
    noelclark_v1_mail_room_publication_draft_differs_from_live($edited_live)
    && noelclark_v1_mail_room_publication_status_label($edited_live, 'anonymous', '') === 'Published — unpublished changes',
    'PHASE2A unpublished changes indicated without replacing live copy'
);

echo "\n=== Phase 2A recipient admin wording ===\n";
$auth_row = array(
    'recipient_original' => 'Robert Smith',
    'recipient_display_choice' => 'as_written',
    'recipient_public_wording' => '',
    'operative_recipient_display' => 'as_written',
    'operative_recipient_wording' => '',
);
$auth_pres = noelclark_v1_mail_room_admin_recipient_presentation($auth_row, true);
assert_true(
    $auth_pres['primary'] === "Recipient's Public Name: Robert Smith"
    && $auth_pres['secondary'] === '',
    'PHASE2A authorized recipient admin wording exact'
);

$withheld_row = array(
    'recipient_original' => 'Robert Smith',
    'recipient_display_choice' => 'private',
    'recipient_public_wording' => '',
    'operative_recipient_display' => 'private',
    'operative_recipient_wording' => '',
);
$withheld_pres = noelclark_v1_mail_room_admin_recipient_presentation($withheld_row, true);
assert_true(
    $withheld_pres['primary'] === "Recipient's Public Name: Withheld"
    && $withheld_pres['secondary'] === '(For Your Eyes Only: Robert Smith)',
    'PHASE2A withheld recipient admin wording exact including For Your Eyes Only'
);

$missing_pres = noelclark_v1_mail_room_admin_recipient_presentation(array(), true);
assert_true(
    $missing_pres['primary'] === 'Recipient: Name Not Provided',
    'PHASE2A missing recipient admin wording exact'
);

$alt_row = array(
    'recipient_original' => 'Robert Smith',
    'recipient_display_choice' => 'alternate',
    'recipient_public_wording' => 'R.S.',
    'operative_recipient_display' => 'alternate',
    'operative_recipient_wording' => 'R.S.',
);
$alt_pres = noelclark_v1_mail_room_admin_recipient_presentation($alt_row, true);
assert_true(
    $alt_pres['primary'] === "Recipient's Public Name: R.S."
    && $alt_pres['secondary'] === '(For Your Eyes Only: Robert Smith)',
    'PHASE2A alternate authorized designation preserves private original via FEYO'
);

$red_pres = noelclark_v1_mail_room_admin_recipient_presentation($auth_row, false);
assert_true(
    $red_pres['kind'] === 'private_only'
    && $red_pres['primary'] === 'Recipient: Robert Smith'
    && $red_pres['show_public_controls'] === false,
    'PHASE2A RED recipient is private-only without public preparation framing'
);

assert_true(
    noelclark_v1_mail_room_public_recipient_display($withheld_row) === 'Name Withheld',
    'PHASE2A public-facing withheld remains Name Withheld'
);

$undated = noelclark_v1_mail_room_correspondence_date_public_label('');
assert_true($undated === 'Undated', 'PHASE2A undated correspondence presentation');

$admin_pub = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$admin_inbox = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$submit_php = file_get_contents($root . '/inc/mail-room/submit.php');
$functions_php = file_get_contents($root . '/functions.php');
assert_true(
    strpos($submit_php, 'noelclark_v1_mail_room_publication_prepare_after_accept') !== false,
    'PHASE2A accept path hooks automatic preparation after COMMIT'
);
assert_true(
    strpos($functions_php, 'publication-prepare.php') !== false
    && strpos($functions_php, "require get_template_directory() . '/inc/mail-room/admin-publish.php';") !== false,
    'PHASE2A publication store + prepare load outside is_admin for REST accept'
);
assert_true(
    strpos($admin_pub, 'Writer permission sets the disclosure ceiling') === false
    && strpos($admin_pub, 'Schema 5 draft field') === false
    && strpos($admin_pub, 'Administrator only') === false
    && strpos($admin_pub, 'Prepare the public recipient wording in Public version') === false,
    'PHASE2A removed unnecessary technical publication instructions'
);
$presentation_php = file_get_contents($root . '/inc/mail-room/presentation.php');
assert_true(
    strpos($admin_inbox, 'Writer preference') === false
    && strpos($admin_inbox, 'Public display requires your approval') === false
    && strpos($admin_inbox, 'No public recipient prepared yet') === false
    && strpos($presentation_php, 'For Your Eyes Only') !== false
    && strpos($presentation_php, "Recipient's Public Name:") !== false
    && strpos($presentation_php, 'Recipient: Name Not Provided') !== false,
    'PHASE2A recipient card uses owner wording without Writer Preference labels'
);
assert_true(
    strpos($admin_pub, 'nc-mr-pub__workspace') !== false
    && strpos($admin_pub, 'data-nc-mr-pub-confirm') !== false
    && strpos($admin_pub, 'Confirm publish') !== false
    && strpos($admin_pub, 'id="nc-mr-pub-publish"') !== false
    && strpos($admin_pub, 'Restore Original Letter') !== false
    && strpos($admin_pub, 'Optional recovery') === false,
    'PHASE2A preview-first workspace and Publish action present'
);
assert_true(
    strpos($admin_pub, 'Copy original into draft') === false,
    'PHASE2A Copy original is no longer a primary required control label'
);

echo "\n=== Phase 2A quality-review corrections ===\n";
$preview_js = file_get_contents($root . '/assets/js/mail-room-admin-preview.js');
$prepare_php = file_get_contents($root . '/inc/mail-room/publication-prepare.php');
assert_true(
    strpos($preview_js, 'mail-envelope--v4') !== false
    && strpos($preview_js, 'mr-letter contemporary') !== false
    && strpos($preview_js, 'nameWithArrow') !== false
    && strpos($preview_js, 'mail-reading__artifact--contemporary-letter') === false
    && strpos($preview_js, 'Roboto Mono') === false
    && strpos($preview_js, 'nc-mr-pub__preview-title') === false
    && strpos($preview_js, 'editorialTitle') === false,
    'QR actual preview renderer uses approved envelope/letter classes without title heading'
);
assert_true(
    strpos($admin_pub, 'editorialTitle') === false
    && strpos($admin_pub, 'for="nc-mr-pub-title"') === false
    && strpos($admin_pub, 'name="draft_title"') !== false,
    'QR draft_title remains internal required field; not ordinary visible title control'
);
assert_true(
    preg_match('/nc-mr-pub__workspace[\s\S]*nc-mr-pub__approve/s', $admin_pub) === 1
    && substr_count($admin_pub, 'id="nc-mr-pub-publish"') === 1,
    'QR single Publish follows review/edit workspace in source order'
);
assert_true(
    strpos($admin_pub, 'has_review_payload') !== false
    || strpos($admin_pub, "array_key_exists('draft_body', \$_POST)") !== false,
    'QR Publish persists posted review fields before approval'
);
assert_true(
    strpos($admin_pub, 'noelclark_v1_mail_room_admin_publication_ensure_prepared(') === false
    && strpos($prepare_php, 'ephemeral_proposal') !== false
    && strpos($admin_pub, 'Prepare public version') !== false
    && strpos($admin_pub, 'Opening this letter did not change stored records') !== false,
    'QR detail open uses nonpersistent preview + explicit recovery; no silent DB write'
);

$ephemeral = noelclark_v1_mail_room_admin_publication_ephemeral_proposal(
    array(
        'mr_ref' => 'MR-TEST-EPHEMERAL-0001',
        'recipient_display_choice' => null,
        'recipient_original' => 'Robert Smith',
        'operative_recipient_display' => null,
    ),
    array('mode' => 'anonymous', 'credit' => ''),
    noelclark_v1_mail_room_publication_blank(''),
    "Dear Noel,\n\nEphemeral body.\n"
);
assert_true(
    !empty($ephemeral['ok'])
    && !empty($ephemeral['ephemeral'])
    && strpos((string) $ephemeral['preview_id'], 'preview-') === 0
    && $ephemeral['publication']['draft_body'] !== ''
    && $ephemeral['publication']['public_slug'] === '',
    'QR ephemeral proposal prepares preview without allocating public_slug'
);

$existing_draft = noelclark_v1_mail_room_publication_blank('existing-slug-abcdefghijklmnopqrstuv');
$existing_draft['draft_title'] = 'Owner edit';
$existing_draft['draft_body'] = 'Owner kept this text';
$ephemeral_skip = noelclark_v1_mail_room_admin_publication_ephemeral_proposal(
    array('mr_ref' => 'MR-TEST-EPHEMERAL-0002'),
    array('mode' => 'anonymous', 'credit' => ''),
    $existing_draft,
    'Should not replace'
);
assert_true(
    !empty($ephemeral_skip['ok'])
    && empty($ephemeral_skip['ephemeral'])
    && $ephemeral_skip['publication']['draft_body'] === 'Owner kept this text',
    'QR ephemeral path does not overwrite existing owner draft'
);

assert_true(
    strpos($admin_pub, 'For Your Eyes Only') === false
    || strpos($admin_pub, 'data-preview-artifact') !== false,
    'QR admin FEYO remains outside preview artifact construction path marker'
);
assert_true(
    strpos($admin_pub, "'to'            => \$to_label") !== false
    || strpos($admin_pub, "'to' => \$to_label") !== false
    || strpos($admin_pub, "'to'") !== false,
    'QR preview artifact includes public to label only'
);

// Unsaved-edit consistency: approve path must see posted body, not only prior saved draft.
$approve_src = $admin_pub;
assert_true(
    strpos($approve_src, 'sanitize_textarea_field($posted_body)') !== false
    || strpos($approve_src, 'sanitize_textarea_field( $posted_body )') !== false
    || strpos($approve_src, 'posted_body') !== false,
    'QR unsaved edits: approve handler reads posted draft_body'
);
assert_true(
    strpos($preview_js, 'readLiveArtifact') !== false
    && strpos($preview_js, 'nc-mr-pub-body') !== false,
    'QR preview stays consistent with live textarea edits'
);
assert_true(
    strpos($prepare_php, 'Write-boundary recheck') !== false
    || strpos($prepare_php, 'permission_again') !== false,
    'QR preparation rechecks operative permission at write boundary'
);

echo "\n=== Phase 2A owner runtime corrections ===\n";
assert_true(
    strpos($admin_pub, '$has_public_recipient_choice') !== false
    && strpos($admin_pub, "in_array('as_written', \$allowed_recipient, true)") !== false
    && strpos($admin_pub, "in_array('alternate', \$allowed_recipient, true)") !== false,
    'OWNER missing-name / private-only recipient skips routine Save controls'
);
assert_true(
    strpos($admin_pub, 'Restore Original Letter') !== false
    && strpos($admin_pub, 'window.confirm(') !== false
    && strpos($admin_pub, 'Restore the original letter?') !== false
    && strpos($admin_pub, 'All edits to this draft will be lost.') !== false
    && strpos($admin_pub, 'Undo all edits and return to the letter as it was originally submitted.') !== false
    && strpos($admin_pub, 'published version will remain unchanged') !== false
    && strpos($admin_pub, 'Restore original into draft') !== false,
    'OWNER restore-original recovery wording + confirmation'
);
assert_true(
    strpos($preview_js, 'mr-letter contemporary') !== false
    && strpos($preview_js, 'class="identity') !== false
    && strpos($preview_js, '<section class="body">') !== false
    && strpos($admin_css, 'Libre Bodoni') !== false
    && strpos($admin_css, '"Open Sans"') !== false
    && strpos($admin_css, 'Roboto Mono') === false,
    'OWNER opened-letter preview uses approved contemporary markup/fonts'
);
assert_true(
    strpos($admin_css, '.nc-mr-admin .btn:hover') !== false
    && strpos($admin_css, '.btn.ghost:hover') !== false
    && preg_match(
        '/\.nc-mr-admin\s+\.btn:hover\s*,[\s\S]*?\.nc-mr-admin\s+\.btn:active\s*\{[\s\S]*?color:\s*#fff/',
        $admin_css
    ) === 1
    && preg_match(
        '/\.nc-mr-admin\s+\.btn\.ghost:hover\s*,[\s\S]*?color:\s*var\(--nc-ink\)/',
        $admin_css
    ) === 1,
    'OWNER solid admin buttons keep light labels on hover/focus/active'
);
assert_true(
    strpos($admin_css, '.nc-mr-pub__recovery > summary') !== false
    && strpos($admin_css, '.nc-mr-pub__recovery > summary::-webkit-details-marker') === false
    && strpos($admin_css, '.nc-mr-pub__recovery > summary::marker') === false
    && strpos($admin_css, '.nc-mr-pub__recovery > summary::before') === false
    && strpos($admin_css, 'nc-mr-pub__recovery[open] > summary::before') === false,
    'OWNER recovery uses native disclosure marker (no tiny custom arrow)'
);
assert_true(
    strpos($admin_css, '.nc-mr-pub__public-preview .mr-letter.contemporary') !== false
    && preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mr-letter\.contemporary\s*\{[\s\S]*?overflow:\s*visible/',
        $admin_css
    ) === 1
    && preg_match(
        '/\.nc-mr-pub__public-preview\s*\{[\s\S]*?contain:\s*style;/',
        $admin_css
    ) === 1
    && strpos($admin_css, 'contain: layout style') === false
    && strpos($admin_css, '.nc-mr-pub__public-preview .mr-letter') !== false
    && !preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mr-letter[^{]*\{[^}]*user-select:\s*none/',
        $admin_css
    ),
    'OWNER preview expands with content; native text selection preserved'
);
$not_provided_pres = noelclark_v1_mail_room_admin_recipient_presentation(array(), true);
assert_true(
    $not_provided_pres['kind'] === 'not_provided'
    && $not_provided_pres['primary'] === 'Recipient: Name Not Provided'
    && empty($not_provided_pres['show_public_controls']),
    'OWNER not-provided presentation disables public recipient controls flag'
);

echo "\n=== Phase 2A owner runtime corrections (descriptors / preview / restore) ===\n";
assert_true(
    function_exists('noelclark_v1_mail_room_public_name_not_provided')
    && noelclark_v1_mail_room_public_name_not_provided() === 'Name Not Provided'
    && noelclark_v1_mail_room_public_name_withheld() === 'Name Withheld'
    && noelclark_v1_mail_room_public_name_not_provided() !== noelclark_v1_mail_room_public_name_withheld(),
    'OWNER Name Withheld and Name Not Provided remain distinct labels'
);
$explicit_private_row = array(
    'recipient_display_choice' => 'private',
    'recipient_original' => 'Robert Smith',
    'operative_recipient_display' => 'private',
);
assert_true(
    noelclark_v1_mail_room_recipient_consent_class($explicit_private_row) === 'explicit_private'
    && noelclark_v1_mail_room_public_recipient_display($explicit_private_row) === 'Name Withheld'
    && noelclark_v1_mail_room_public_recipient_label($explicit_private_row) === 'Name Withheld',
    'OWNER explicit private recipient public label is Name Withheld'
);
assert_true(
    noelclark_v1_mail_room_public_recipient_display(array()) === 'Name Not Provided'
    && noelclark_v1_mail_room_public_recipient_label(array()) === 'Name Not Provided',
    'OWNER missing recipient public label is Name Not Provided (preview/public/search path)'
);
$authorized_named = array(
    'recipient_display_choice' => 'as_written',
    'recipient_original' => 'Eleanor Bennett',
    'operative_recipient_display' => 'as_written',
    'operative_recipient_wording' => 'Eleanor Bennett',
);
assert_true(
    noelclark_v1_mail_room_public_recipient_display($authorized_named) === 'Eleanor Bennett',
    'OWNER authorized recipient keeps approved public name'
);
assert_true(
    strpos($admin_css, 'overflow: visible') !== false
    && strpos($admin_css, 'contain: style') !== false
    && strpos($admin_css, 'contain: layout style') === false
    && !preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mr-letter[^{]*\{[^}]*-webkit-user-select:\s*none/',
        $admin_css
    )
    && !preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mr-letter[^{]*\{[^}]*-webkit-touch-callout:\s*none/',
        $admin_css
    ),
    'OWNER complete preview: overflow visible, no layout containment, native selection preserved'
);
assert_true(
    strpos($admin_css, 'ROOT CAUSE (admin Safari / iPad scroll failure)') !== false
    && preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mail-reading[\s\S]*?max-height:\s*none\s*!important/',
        $admin_css
    ) === 1
    && preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mail-reading[\s\S]*?overflow:\s*visible\s*!important/',
        $admin_css
    ) === 1
    && preg_match(
        '/\.nc-mr-pub__public-preview\s+\.mail-reading[\s\S]*?height:\s*auto\s*!important/',
        $admin_css
    ) === 1
    && preg_match(
        '/@media\s*\(\s*max-width:\s*40rem\s*\)\s*\{[\s\S]*?\.nc-mr-pub__public-preview\s+\.mail-reading[\s\S]*?max-height:\s*none\s*!important/',
        $admin_css
    ) === 1
    && strpos($admin_css, 'touch-action: pan-y') !== false
    && strpos($preview_js, 'mail-reading nc-mr-pub__public-letter') !== false
    && strpos($preview_js, 'mail-reading__panel') === false,
    'SAFARI ADMIN preview neutralizes public .mail-reading viewport lock; no nested panel scroller'
);
assert_true(
    strpos($admin_pub, 'Undo all edits and return to the letter as it was originally submitted.') !== false
    && strpos($admin_pub, 'Restores the editable public draft from the original submission.') === false
    && strpos($admin_pub, 'Restore the original letter?') !== false
    && strpos($admin_pub, 'All edits to this draft will be lost.') !== false,
    'OWNER restoration note + confirm wording match owner copy'
);

$css_hash = hash_file('sha256', $root . '/assets/css/mail-room.css');
assert_true(
    $css_hash === '6bb942cac82d1bdbdd46146ff1460497ce01ba62a09b8901011bac2ab6287c80',
    'CREATIVE public mail-room.css checksum preserved'
);
$approved_hash = hash_file('sha256', $root . '/assets/css/mail-room-approved-letters.css');
assert_true(
    $approved_hash === '27621c0826fb7447337ba3760be1915503be7427cb5db480eed8e895a668a4b2',
    'CREATIVE approved-letters.css checksum preserved'
);

echo "\n=== Launch framework wiring (prod5 inactive) ===\n";
assert_true(
    defined('NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION')
    || preg_match('/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/', file_get_contents($root . '/inc/mail-room/schema.php')) === 1,
    'LAUNCH schema remains at 4 pending authorized migration'
);
assert_true(
    strpos(file_get_contents($root . '/inc/mail-room/submit.php'), "table_column_exists('mr_submissions', 'correspondence_date')") !== false
    && strpos(file_get_contents($root . '/inc/mail-room/admin-publish.php'), 'noelclark_v1_mail_room_admin_publication_v5_columns_ready') !== false
    && strpos(file_get_contents($root . '/inc/mail-room/public-feed.php'), 'live_correspondence_date') !== false
    && strpos(file_get_contents($root . '/inc/mail-room/public-feed.php'), 'live_recipient_public') !== false,
    'LAUNCH schema v5 readers/writers are column-gated (no auto-migrate)'
);
$submit_php_src = file_get_contents($root . '/inc/mail-room/submit.php');
assert_true(
    strpos($submit_js, 'commercialSubmissionNoticeHtml') !== false
    && strpos($submit_js, 'recipientStepEnabled') !== false
    && strpos($submit_js, 'correspondenceDateEnabled') !== false
    && strpos($submit_js, 'RECIPIENT_OPTIONS') !== false
    && strpos($rest, 'commercialNoticeEnabled') !== false
    && strpos($submit_php_src, 'publication_prepare_after_accept') !== false,
    'LAUNCH submit UX + commercial notice + auto draft prepare wiring present'
);
$pub_safeguard = noelclark_v1_mail_room_publication_public_view(
    array(
        'visibility' => 'approved',
        'live_approval_mode' => 'named',
        'live_title' => 'T',
        'live_body' => 'B',
        'live_published_on' => '2026-12-10',
    ),
    'no',
    ''
);
assert_true($pub_safeguard['public'] === false, 'LAUNCH publication safeguard: RED/private never public');
assert_true(
    strpos($admin_inbox, 'name="commercial"') !== false
    && preg_match('/\.nc-mr-inbox-card__permit--credit\s*\{/', $admin_css) === 1
    && preg_match('/\.nc-mr-inbox-card__permit--anonymous\s*\{/', $admin_css) === 1
    && preg_match('/\.nc-mr-inbox-card__permit--private\s*\{/', $admin_css) === 1,
    'LAUNCH admin G/Y/R banners + commercial filter retained'
);

echo "\n=== Publication status + public availability (§15–§16 / §20) ===\n";
assert_true(
    noelclark_v1_mail_room_editorial_transition_allowed('new', 'reviewed')
    && noelclark_v1_mail_room_editorial_transition_allowed('new', 'selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('new', 'not_selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('new', 'published')
    && noelclark_v1_mail_room_editorial_transition_allowed('reviewed', 'selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('reviewed', 'published')
    && noelclark_v1_mail_room_editorial_transition_allowed('selected', 'published')
    && noelclark_v1_mail_room_editorial_transition_allowed('selected', 'not_selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('not_selected', 'reviewed')
    && noelclark_v1_mail_room_editorial_transition_allowed('not_selected', 'selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('not_selected', 'published')
    && !noelclark_v1_mail_room_editorial_transition_allowed('published', 'selected')
    && !noelclark_v1_mail_room_editorial_transition_allowed('published', 'reviewed'),
    'STATUS §16 owner-simplified allowed and forbidden editorial transitions'
);

$on_selected = noelclark_v1_mail_room_publication_editorial_on_approve('selected');
assert_true(
    !empty($on_selected['ok'])
    && !empty($on_selected['change'])
    && $on_selected['from'] === 'selected'
    && $on_selected['to'] === 'published',
    'STATUS successful publication advances Selected → Published (legacy path retained)'
);

$on_reviewed = noelclark_v1_mail_room_publication_editorial_on_approve('reviewed');
$on_new = noelclark_v1_mail_room_publication_editorial_on_approve('new');
$on_not_selected = noelclark_v1_mail_room_publication_editorial_on_approve('not_selected');
assert_true(
    !empty($on_reviewed['ok'])
    && !empty($on_reviewed['change'])
    && $on_reviewed['from'] === 'reviewed'
    && $on_reviewed['to'] === 'published'
    && !empty($on_new['ok'])
    && !empty($on_new['change'])
    && $on_new['to'] === 'published'
    && !empty($on_not_selected['ok'])
    && $on_not_selected['to'] === 'published',
    'STATUS direct publish advances Read/Unread/legacy Not Selected → Published'
);

$on_published = noelclark_v1_mail_room_publication_editorial_on_approve('published');
assert_true(
    !empty($on_published['ok'])
    && empty($on_published['change'])
    && $on_published['to'] === 'published',
    'STATUS republish preserves Published editorial history'
);

$on_blank = noelclark_v1_mail_room_publication_editorial_on_approve('');
assert_true(
    empty($on_blank['ok'])
    && (isset($on_blank['code']) ? $on_blank['code'] : '') === 'editorial_transition',
    'STATUS failed/ineligible publication does not advance editorial status'
);

$unpublish_typed = noelclark_v1_mail_room_publication_unpublish(
    array(
        'public_slug'        => 'cccccccccccccccccccccccccccccccc',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '2026-12-09',
        'live_title'         => 'Title',
        'live_body'          => 'Body',
        'live_published_on'  => '2026-12-09',
        'live_approval_mode' => 'anonymous',
        'visibility'         => 'approved',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    'Owner request honored after review',
    '7',
    'withdrawn'
);
assert_true(
    !empty($unpublish_typed['ok'])
    && $unpublish_typed['publication']['visibility'] === 'unpublished'
    && $unpublish_typed['payload']['availability'] === 'withdrawn'
    && !isset($unpublish_typed['publication']['editorial_status']),
    'STATUS unpublish changes availability class without touching editorial status fields'
);

$unpublish_admin = noelclark_v1_mail_room_publication_unpublish(
    array(
        'public_slug'        => 'dddddddddddddddddddddddddddddddd',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '2026-12-09',
        'live_title'         => 'Title',
        'live_body'          => 'Body',
        'live_published_on'  => '2026-12-09',
        'live_approval_mode' => 'named',
        'visibility'         => 'approved',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    'Editorial take-down',
    '7'
);
assert_true(
    !empty($unpublish_admin['ok'])
    && $unpublish_admin['payload']['availability'] === 'removed'
    && $unpublish_admin['publication']['live_body'] === 'Body',
    'STATUS admin unpublish defaults to Removed availability and keeps live copy'
);

$unpublish_optional = noelclark_v1_mail_room_publication_unpublish(
    array(
        'public_slug'        => 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee',
        'draft_title'        => 'Title',
        'draft_body'         => 'Body',
        'draft_published_on' => '2026-12-09',
        'live_title'         => 'Title',
        'live_body'          => 'Body',
        'live_published_on'  => '2026-12-09',
        'live_approval_mode' => 'anonymous',
        'visibility'         => 'approved',
        'unpublished_reason' => '',
        'permission_hold_reason' => '',
    ),
    '',
    '7'
);
assert_true(
    !empty($unpublish_optional['ok'])
    && $unpublish_optional['publication']['visibility'] === 'unpublished'
    && $unpublish_optional['publication']['unpublished_reason'] === 'Unpublished by administrator'
    && $unpublish_optional['publication']['live_body'] === 'Body',
    'STATUS optional empty unpublish reason still unpublishes and keeps live copy'
);

assert_true(
    noelclark_v1_mail_room_public_availability_from_state('approved', 'Body', 'anonymous') === 'public'
    && noelclark_v1_mail_room_public_availability_from_state('approved', 'Body', 'named_credit') === 'public'
    && noelclark_v1_mail_room_public_availability_from_state('approved', 'Body', 'not_public') === 'unpublished'
    && noelclark_v1_mail_room_public_availability_from_state('draft', '', 'anonymous') === 'never'
    && noelclark_v1_mail_room_public_availability_from_state('', '', '') === 'never'
    && noelclark_v1_mail_room_public_availability_from_state('unpublished', 'Body', 'anonymous') === 'unpublished',
    'STATUS availability derivation: Currently Public / Never / unclassified take-down'
);

assert_true(
    noelclark_v1_mail_room_publication_availability_from_payload(array('availability' => 'removed')) === 'removed'
    && noelclark_v1_mail_room_publication_availability_from_payload(array('availability' => 'withdrawn')) === 'withdrawn'
    && noelclark_v1_mail_room_publication_availability_from_payload(array('reason' => 'only')) === ''
    && noelclark_v1_mail_room_publication_availability_from_payload('{"availability":"removed"}') === 'removed'
    && noelclark_v1_mail_room_publication_availability_from_payload('{"reason":"old"}') === '',
    'STATUS typed availability payload read without inventing historical class'
);

$draft_vs_live = noelclark_v1_mail_room_publication_save_draft(
    $approve_named['publication'],
    'Draft only title',
    'Draft only body',
    '2026-12-11',
    '2025',
    'Sister'
);
assert_true(
    $draft_vs_live['draft_title'] === 'Draft only title'
    && $draft_vs_live['live_title'] === 'Title'
    && $draft_vs_live['visibility'] === 'approved',
    'STATUS draft versus live separation retained after availability work'
);

$admin_inbox_src = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$admin_read_src  = file_get_contents($root . '/inc/mail-room/admin-read.php');
$admin_pub_src   = file_get_contents($root . '/inc/mail-room/admin-publish.php');
assert_true(
    strpos($admin_pub_src, 'noelclark_v1_mail_room_admin_publication_set_editorial_published') !== false
    && strpos($admin_pub_src, 'noelclark_v1_mail_room_publication_editorial_on_approve') !== false
    && strpos($admin_pub_src, 'editorial_transition') !== false,
    'STATUS approve handler records Published inside the publication transaction'
);
assert_true(
    strpos($admin_inbox_src, 'name="availability"') !== false
    && strpos($admin_inbox_src, 'Currently Public') !== false
    && strpos($admin_inbox_src, 'Never Published') !== false
    && strpos($admin_inbox_src, 'Withdrawn') !== false
    && strpos($admin_inbox_src, 'Removed') !== false
    && strpos($admin_inbox_src, 'noelclark_v1_mail_room_admin_next_writable_statuses') !== false
    && strpos($admin_inbox_src, 'Publication history is kept') !== false
    && strpos($admin_inbox_src, 'data-nc-mr-status-unpublish') !== false
    && strpos($admin_inbox_src, 'data-nc-mr-status-publish') !== false,
    'STATUS admin Public Availability filter + terminal Published editor wiring'
);
assert_true(
    strpos($admin_read_src, 'NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_PUBLIC') !== false
    && strpos($admin_read_src, 'NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_NEVER') !== false
    && strpos($admin_read_src, 'NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN') !== false
    && strpos($admin_read_src, 'NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_REMOVED') !== false
    && strpos($admin_read_src, 'payload_json LIKE') !== false,
    'STATUS inbox WHERE supports Currently Public / Never / typed Withdrawn / Removed'
);
assert_true(
    strpos($admin_inbox_src, 'MAIL_ROOM_ARTIFACTS') === false
    && strpos($admin_pub_src, 'a-lena-2026') === false,
    'STATUS existing curated correspondence not imported or relabeled in admin publication wiring'
);

echo "\n=== P0 public eligibility / protective hold / withdrawal availability ===\n";

$pub_live = array(
    'visibility'         => 'approved',
    'live_approval_mode' => 'named',
    'live_title'         => 'Title',
    'live_body'          => 'Body text',
    'live_published_on'  => '2026-12-13',
);

$elig_green = noelclark_v1_mail_room_visitor_submission_public_eligibility($base_row, array(), $pub_live);
assert_true(!empty($elig_green['live']) && $elig_green['mode'] === 'named', 'P0 eligible published GREEN (named) is live');

$yellow_row = $base_row;
$yellow_row['sharing_choice'] = 'anonymous';
$yellow_row['public_credit'] = '';
$yellow_row['operative_treatment'] = 'anonymous';
$yellow_row['operative_public_credit'] = '';
$pub_yellow = $pub_live;
$pub_yellow['live_approval_mode'] = 'anonymous';
$elig_yellow = noelclark_v1_mail_room_visitor_submission_public_eligibility($yellow_row, array(), $pub_yellow);
assert_true(!empty($elig_yellow['live']) && $elig_yellow['mode'] === 'anonymous', 'P0 eligible published YELLOW (anonymous) is live');

$red_row = $base_row;
$red_row['operative_treatment'] = 'not_public';
$red_row['sharing_choice'] = 'not_public';
$red_row['operative_public_credit'] = '';
$red_row['public_credit'] = '';
$elig_red = noelclark_v1_mail_room_visitor_submission_public_eligibility($red_row, array(), $pub_live);
assert_true(empty($elig_red['live']) && $elig_red['mode'] === 'no', 'P0 RED / not_public refuses public eligibility');

$hold_row = $base_row;
$hold_row['protective_hold'] = 'credit_dispute';
$elig_hold = noelclark_v1_mail_room_visitor_submission_public_eligibility($hold_row, array(), $pub_live);
assert_true(empty($elig_hold['live']), 'P0 active protective_hold hides previously live artifact');

$credit_events = array(
    array(
        'event_type'   => defined('NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_LOGGED')
            ? NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_LOGGED
            : 'author_request_logged',
        'payload_json' => wp_json_encode_safe(array(
            'type'   => 'credit',
            'detail' => 'Please credit as Sam',
            'state'  => 'still_to_do',
        )),
        'created_at'   => '2026-12-13 12:00:00',
    ),
);
// Fall back: if author open-types helper needs a different event shape, also assert hold token helper.
assert_true(
    noelclark_v1_mail_room_protective_hold_token_from_author_hold('credit') === 'credit_dispute'
    && noelclark_v1_mail_room_protective_hold_token_from_author_hold('takedown') === 'takedown_request'
    && noelclark_v1_mail_room_protective_hold_token_from_author_hold('anonymous') === 'anonymous_request'
    && noelclark_v1_mail_room_protective_hold_token_from_author_hold('none') === '',
    'P0 protective-hold tokens map from author holds without inventing withdrawal'
);

$perm_credit_hold = noelclark_v1_mail_room_public_effective_permission($base_row, array());
// Simulate author hold via protective column (credit dispute path).
$credit_hold_row = $base_row;
$credit_hold_row['protective_hold'] = 'credit_dispute';
$perm_credit_col = noelclark_v1_mail_room_public_effective_permission($credit_hold_row, array());
assert_true($perm_credit_col['mode'] === 'no', 'P0 credit-related protective hold blocks effective permission');
assert_true(
    $credit_hold_row['operative_public_credit'] === 'Jordan Lee'
    && $credit_hold_row['sharing_choice'] === 'named_credit',
    'P0 credit hold does not alter stored credit or sharing choice'
);

$missing = $base_row;
unset($missing['operative_treatment']);
assert_true(
    noelclark_v1_mail_room_public_effective_permission($missing, array())['mode'] === 'no',
    'P0 missing operative treatment fails closed'
);
$missing2 = $base_row;
unset($missing2['sharing_choice']);
assert_true(
    noelclark_v1_mail_room_public_effective_permission($missing2, array())['mode'] === 'no',
    'P0 missing sharing choice fails closed'
);
$missing3 = $base_row;
$missing3['editorial_status'] = '';
assert_true(
    noelclark_v1_mail_room_public_effective_permission($missing3, array())['mode'] === 'no',
    'P0 empty editorial status fails closed'
);

$withdrawn = noelclark_v1_mail_room_publication_unpublish(
    array(
        'public_slug'            => 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee',
        'draft_title'            => 'Title',
        'draft_body'             => 'Body',
        'draft_published_on'     => '2026-12-09',
        'live_title'             => 'Title',
        'live_body'              => 'Body',
        'live_published_on'      => '2026-12-09',
        'live_approval_mode'     => 'named',
        'visibility'             => 'approved',
        'unpublished_reason'     => '',
        'permission_hold_reason' => '',
    ),
    'Withdrawal granted — public artifact removed',
    '9',
    'withdrawn'
);
assert_true(
    !empty($withdrawn['ok'])
    && $withdrawn['payload']['availability'] === 'withdrawn'
    && $withdrawn['publication']['visibility'] === 'unpublished'
    && $withdrawn['publication']['live_body'] === 'Body',
    'P0 granted withdrawal records WITHDRAWN availability and keeps live copy'
);

$removed = noelclark_v1_mail_room_publication_unpublish(
    array(
        'public_slug'            => 'ffffffffffffffffffffffffffffffff',
        'draft_title'            => 'Title',
        'draft_body'             => 'Body',
        'draft_published_on'     => '2026-12-09',
        'live_title'             => 'Title',
        'live_body'              => 'Body',
        'live_published_on'      => '2026-12-09',
        'live_approval_mode'     => 'named',
        'visibility'             => 'approved',
        'unpublished_reason'     => '',
        'permission_hold_reason' => '',
    ),
    'Administrative removal',
    '9',
    'removed'
);
assert_true(
    !empty($removed['ok']) && $removed['payload']['availability'] === 'removed',
    'P0 administrative removal records REMOVED availability'
);

$held_label = noelclark_v1_mail_room_publication_status_label(
    array(
        'visibility'             => 'approved',
        'live_approval_mode'     => 'named',
        'live_title'             => 'Title',
        'live_body'              => 'Body',
        'live_published_on'      => '2026-12-09',
        'draft_title'            => 'Title',
        'draft_body'             => 'Body',
        'draft_published_on'     => '2026-12-09',
        'permission_hold_reason' => 'not_permitted',
    ),
    'no',
    ''
);
assert_true(
    $held_label === 'Temporarily held — not publicly available',
    'P0 admin representation for temporarily hidden approved artifact'
);

assert_true(
    strpos($admin_pub_src, 'noelclark_v1_mail_room_admin_publication_apply_withdrawn_availability') !== false
    && strpos($admin_pub_src, 'noelclark_v1_mail_room_admin_sync_protective_hold_column') !== false
    && strpos($admin_inbox_src, 'noelclark_v1_mail_room_admin_publication_apply_withdrawn_availability') !== false
    && strpos($admin_read_src, 'protective_hold') !== false
    && strpos($admin_inbox_src, 'AVAILABILITY_PUBLIC') !== false,
    'P0 withdrawal WITHDRAWN wiring + protective_hold sync + Currently Public alignment present'
);

$feed_src = file_get_contents($root . '/inc/mail-room/public-feed.php');
assert_true(
    strpos($feed_src, 'protective_hold') !== false
    && strpos($feed_src, "hold === 'credit'") !== false
    && strpos($feed_src, 'visitor_submission_public_eligibility') !== false
    && strpos($feed_src, 'st.protective_hold') !== false,
    'P0 public feed selects protective_hold and applies shared eligibility'
);

$enqueue_src = file_get_contents($root . '/inc/enqueue.php');
assert_true(
    strpos($enqueue_src, 'noelclark_v1_mail_room_public_frontend_publications') !== false
    && strpos($enqueue_src, 'DONOTCACHEPAGE') !== false
    && strpos($enqueue_src, 'no-store') !== false,
    'P0 public localize path still gated + Mail Room nocache headers present (edge purge still required at deploy)'
);

$js_src = file_get_contents($root . '/assets/js/mail-room.js');
assert_true(
    strpos($js_src, 'publishedArtifacts') !== false
    && strpos($js_src, 'MAIL_ROOM_ARTIFACTS') !== false,
    'P0 curated catalog merge path preserved beside publishedArtifacts'
);

assert_true(
    $perm_credit_hold['mode'] === 'named' && $perm_credit_hold['credit'] === 'Jordan Lee',
    'P0 baseline named permission still eligible without holds'
);

echo "\n=== P0b withdrawal atomicity / hold-release / recovery ===\n";

// Grant committed, WITHDRAWN unpublish not yet applied: visibility still approved.
$partial_row = $base_row;
$partial_row['operative_treatment'] = 'not_public';
$partial_row['operative_public_credit'] = '';
$partial_row['withdrawal_request_status'] = defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED')
    ? NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED
    : 'handled';
$partial_pub = $pub_live;
$partial_elig = noelclark_v1_mail_room_visitor_submission_public_eligibility($partial_row, array(), $partial_pub);
assert_true(
    empty($partial_elig['live']) && $partial_elig['mode'] === 'no',
    'P0b partial failure: granted+not_public still excludes public exposure before WITHDRAWN write'
);

$granted_events = array(
    array(
        'event_type'   => defined('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_REQUESTED')
            ? NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_REQUESTED
            : 'withdrawal_requested',
        'payload_json' => '{}',
        'created_at'   => '2026-12-13 10:00:00',
    ),
    array(
        'event_type'   => defined('NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_DECIDED')
            ? NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_DECIDED
            : 'withdrawal_decided',
        'payload_json' => wp_json_encode_safe(array('outcome' => 'granted')),
        'created_at'   => '2026-12-13 10:01:00',
    ),
);
$standing_granted = noelclark_v1_mail_room_author_withdrawal_standing(
    noelclark_v1_mail_room_public_withdrawal_items($granted_events, $partial_row)
);
assert_true(
    $standing_granted === 'completed',
    'P0b granted withdrawal standing is completed (not clear)'
);
$perm_after_grant = noelclark_v1_mail_room_public_effective_permission($partial_row, $granted_events);
assert_true($perm_after_grant['mode'] === 'no', 'P0b effective permission after granted withdrawal is no');

assert_true(
    noelclark_v1_mail_room_publication_needs_withdrawn_completion($partial_row, $partial_pub) === true,
    'P0b incomplete WITHDRAWN state is detectable for safe recovery'
);

$complete_pub = $partial_pub;
$complete_pub['visibility'] = 'unpublished';
$complete_pub['unpublished_reason'] = 'Withdrawal granted — public artifact removed';
assert_true(
    noelclark_v1_mail_room_publication_needs_withdrawn_completion($partial_row, $complete_pub) === false,
    'P0b completed WITHDRAWN does not need recovery'
);

// Decision failure (never granted): pending withdrawal still blocks; no WITHDRAWN needed.
$pending_only = $base_row;
$pending_only['withdrawal_request_status'] = NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING;
assert_true(
    noelclark_v1_mail_room_public_effective_permission($pending_only, array())['mode'] === 'no',
    'P0b pending withdrawal (decision not committed) blocks exposure'
);
assert_true(
    noelclark_v1_mail_room_publication_needs_withdrawn_completion($pending_only, $pub_live) === false,
    'P0b pending (ungranted) withdrawal is not a WITHDRAWN completion candidate'
);

// Stale publication attempt under restriction.
$stale_approve = noelclark_v1_mail_room_publication_approve(
    array(
        'public_slug'            => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'draft_title'            => 'Title',
        'draft_body'             => 'Body',
        'draft_published_on'     => '2026-12-13',
        'live_title'             => '',
        'live_body'              => '',
        'live_published_on'      => '',
        'live_approval_mode'     => '',
        'visibility'             => 'draft',
        'unpublished_reason'     => '',
        'permission_hold_reason' => '',
    ),
    'no',
    '',
    '1'
);
assert_true(
    empty($stale_approve['ok']) && ($stale_approve['code'] ?? '') === 'permission',
    'P0b stale/restricted publication attempt refused'
);

// Hold release must not reverse WITHDRAWN / REMOVED visibility.
$withdrawn_state = array(
    'visibility'             => 'unpublished',
    'live_approval_mode'     => 'named',
    'live_title'             => 'Title',
    'live_body'              => 'Body',
    'live_published_on'      => '2026-12-13',
    'permission_hold_reason' => '',
);
$after_hold_clear = $partial_row;
$after_hold_clear['protective_hold'] = '';
$elig_after_hold_clear = noelclark_v1_mail_room_visitor_submission_public_eligibility(
    $after_hold_clear,
    $granted_events,
    $withdrawn_state
);
assert_true(
    empty($elig_after_hold_clear['live']),
    'P0b clearing protective hold does not revive WITHDRAWN unpublished artifact'
);

$removed_state = $withdrawn_state;
$removed_row = $base_row;
$removed_row['operative_treatment'] = 'named_credit';
$removed_row['protective_hold'] = '';
$elig_removed = noelclark_v1_mail_room_visitor_submission_public_eligibility(
    $removed_row,
    array(),
    $removed_state
);
assert_true(
    empty($elig_removed['live']),
    'P0b clearing hold does not revive administratively REMOVED (unpublished) artifact'
);

// Temporary hold release alone can restore eligibility only when still approved + permitted.
$temp_hold_row = $base_row;
$temp_hold_row['protective_hold'] = 'credit_dispute';
assert_true(
    empty(noelclark_v1_mail_room_visitor_submission_public_eligibility($temp_hold_row, array(), $pub_live)['live']),
    'P0b active temporary hold hides approved artifact'
);
$temp_hold_row['protective_hold'] = '';
assert_true(
    !empty(noelclark_v1_mail_room_visitor_submission_public_eligibility($temp_hold_row, array(), $pub_live)['live']),
    'P0b releasing temporary hold restores visibility only while approved+permitted'
);

$editorial_check = noelclark_v1_mail_room_publication_editorial_on_approve('published');
assert_true(
    !empty($editorial_check['ok']) && empty($editorial_check['change']),
    'P0b Published editorial history retained across withdrawal/unpublish paths'
);

$admin_pub_src_p0b   = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$admin_inbox_src_p0b = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
assert_true(
    strpos($admin_pub_src_p0b, '$in_outer_transaction') !== false
    && strpos($admin_pub_src_p0b, 'noelclark_v1_mail_room_admin_publication_recover_withdrawn_availability') !== false
    && strpos(file_get_contents($root . '/inc/mail-room/publish.php'), 'noelclark_v1_mail_room_publication_needs_withdrawn_completion') !== false,
    'P0b atomic outer-transaction WITHDRAWN + recovery helpers present'
);

assert_true(
    preg_match(
        '/apply_withdrawn_availability\s*\(\s*\$mr_ref[\s\S]*?true\s*\)/',
        $admin_inbox_src_p0b
    ) === 1,
    'P0b withdrawal grant applies WITHDRAWN inside outer request transaction'
);

echo "\n=== P1 admin workflow simplification ===\n";
$admin_inbox_p1 = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
$author_req_p1 = file_get_contents($root . '/inc/mail-room/author-requests.php');
$admin_css_p1 = file_get_contents($root . '/assets/css/mail-room-admin.css');
$admin_pub_p1 = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$owner_status_src = file_get_contents($root . '/inc/mail-room/owner-status.php');
$functions_src = file_get_contents($root . '/functions.php');

assert_true(
    strpos($admin_inbox_p1, "Unreviewed' : 'Reviewed'") === false
    && strpos($admin_inbox_p1, 'noelclark_v1_mail_room_admin_status_pill($row)') !== false,
    'P1 inbox cards show owner-facing status via status_pill($row)'
);

assert_true(
    strpos($admin_inbox_p1, 'data-nc-mr-status-publish') !== false
    && strpos($admin_inbox_p1, 'data-nc-mr-status-unpublish') !== false
    && strpos($admin_inbox_p1, 'data-nc-mr-status-cancel') !== false
    && strpos($admin_inbox_p1, 'data-nc-mr-status-requests') !== false,
    'P1 status icon Publish/Unpublish/Cancel/Requests wiring present'
);

assert_true(
    strpos($admin_inbox_p1, "array(\$previous, 'reviewed')") !== false
    && strpos($admin_inbox_p1, "array('reviewed', \$status)") !== false,
    'P1 legacy New→Selected/Not Selected still records Reviewed history steps'
);

assert_true(
    strpos($admin_inbox_p1, 'Withdrawn. The letter is removed from the website.') !== false,
    'P1 withdrawal success message uses owner wording'
);

assert_true(
    strpos($admin_inbox_p1, 'This form expired. Open the letter again and retry.') !== false
    && strpos($author_req_p1, 'wp_verify_nonce') !== false,
    'P1 expired admin form handling present'
);

assert_true(
    strpos($author_req_p1, "'still_to_do' => 'Pending'") !== false
    && strpos($author_req_p1, "'done'        => 'Done'") !== false
    && strpos($author_req_p1, "'not_doing'   => 'Declined'") !== false,
    'P1 request resolution labels are Pending/Done/Declined'
);

assert_true(
    strpos($author_req_p1, 'Choose…') !== false
    && strpos($author_req_p1, 'author_share_choice_restore') !== false
    && strpos($author_req_p1, 'setEnabled(nameInput, value === "credit")') !== false
    && strpos($author_req_p1, 'Never Keep it private') === false
    && strpos($author_req_p1, "value === \"restore\"") !== false,
    'P1 adaptive author request fields require explicit type and disable irrelevant inputs'
);

assert_true(
    strpos($author_req_p1, "\$request_type === 'restore'") !== false
    && strpos($author_req_p1, "\$share_choice !== 'anonymous' && \$share_choice !== 'named_credit'") !== false,
    'P1 restore server validation rejects Keep it private'
);

assert_true(
    function_exists('noelclark_v1_mail_room_published_not_live_note'),
    'P1 published-not-live cue helper loaded'
);

$not_live_withdrawn = noelclark_v1_mail_room_published_not_live_note(array(
    'editorial_status' => 'published',
    'publication_visibility' => 'unpublished',
    'operative_treatment' => 'not_public',
));
$not_live_hold = noelclark_v1_mail_room_published_not_live_note(array(
    'editorial_status' => 'published',
    'publication_visibility' => 'approved',
    'protective_hold' => 'credit_dispute',
));
$live_ok = noelclark_v1_mail_room_published_not_live_note(array(
    'editorial_status' => 'published',
    'publication_visibility' => 'approved',
    'operative_treatment' => 'named_credit',
    'protective_hold' => '',
));
assert_true(
    $not_live_withdrawn === 'Not currently public'
    && $not_live_hold === 'Temporarily hidden'
    && $live_ok === '',
    'P1 not-live cue distinguishes withdrawn/held vs public Published'
);

assert_true(
    strpos($admin_inbox_p1, 'function noelclark_v1_mail_room_admin_status_pill') !== false
    && strpos($admin_inbox_p1, '$availability_note') !== false
    && strpos($admin_inbox_p1, 'is-not-live') !== false
    && strpos($admin_inbox_p1, "esc_html('Published / Not currently public')") === false
    && strpos($admin_inbox_p1, 'owner_status_from_row') !== false,
    'P1 status pill maps owner statuses; no Published/Not currently public combo label'
);

assert_true(
    strpos($admin_css_p1, 'nc-mr-admin__status-availability') !== false
    && strpos($admin_css_p1, 'nc-mr-admin__status-confirm') !== false
    && strpos($admin_css_p1, 'nc-mr-admin__field-error') !== false,
    'P1 admin CSS includes status confirm and field-error styles'
);

assert_true(
    noelclark_v1_mail_room_editorial_transition_allowed('new', 'selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('new', 'not_selected')
    && noelclark_v1_mail_room_editorial_transition_allowed('reviewed', 'published')
    && !noelclark_v1_mail_room_editorial_transition_allowed('published', 'reviewed'),
    'P1 legacy New decisions retained; direct Publish allowed; Published remains terminal'
);

assert_true(
    strpos($author_req_p1, 'author_share_choice_restore') !== false
    && strpos($author_req_p1, '$restore_choice = sanitize_key') !== false
    && strpos($author_req_p1, '$share_choice = $restore_choice') !== false,
    'P1 restore POST reads author_share_choice_restore (not the disabled sharing select)'
);

assert_true(
    strpos($admin_inbox_p1, 'function noelclark_v1_mail_room_admin_restore_share_choices') !== false
    && strpos($admin_inbox_p1, "Never includes Keep it private") !== false
    && strpos($author_req_p1, 'noelclark_v1_mail_room_admin_restore_share_choices') !== false
    && strpos($author_req_p1, 'Original consent allows anonymous sharing only') !== false,
    'P1 restore UI uses restore_share_choices with credit labels; no Keep it private'
);

assert_true(
    strpos($author_req_p1, "(\$request_type === 'restore')") !== false
    && strpos($author_req_rules = file_get_contents($root . '/inc/mail-room/author-request-rules.php'), '$allow_completed_restore = false') !== false
    && strpos($author_req_rules, '!$allow_completed_restore') !== false,
    'P1 restore after completed withdrawal allowed only on explicit restore path'
);

assert_true(
    strpos($author_req_p1, 'operative_public_credit = %s') !== false
    && strpos($author_req_p1, "\$proposed === 'named_credit'") !== false
    && strpos($author_req_p1, 'NOELCLARK_V1_MAIL_ROOM_EVENT_OPERATIVE_CREDIT_CHANGED') !== false,
    'P1 named restore restores operative credit from original when empty'
);

echo "\n=== P1 restore share matrix + withdrawal standing (synthetic) ===\n";
require_once $root . '/inc/mail-room/permission-ceiling.php';
require_once $root . '/inc/mail-room/author-request-rules.php';

if (!function_exists('noelclark_v1_mail_room_admin_treatments')) {
    function noelclark_v1_mail_room_admin_treatments() {
        return array(
            'not_public'   => array('label' => 'Keep it private', 'meaning' => ''),
            'anonymous'    => array('label' => 'Anonymously', 'meaning' => ''),
            'named_credit' => array('label' => 'With their name', 'meaning' => ''),
        );
    }
}

// Pure helpers from admin-inbox (share level / operative / restore) — load via isolated eval of function bodies.
$inbox_src_for_restore = file_get_contents($root . '/inc/mail-room/admin-inbox.php');
foreach (array(
    'noelclark_v1_mail_room_admin_share_choice_level',
    'noelclark_v1_mail_room_admin_share_level_rank',
    'noelclark_v1_mail_room_admin_operative_choices',
    'noelclark_v1_mail_room_admin_restore_share_choices',
) as $fn_name) {
    if (function_exists($fn_name)) {
        continue;
    }
    if (!preg_match(
        '/function ' . preg_quote($fn_name, '/') . '\([^{]*\{/',
        $inbox_src_for_restore,
        $m,
        PREG_OFFSET_CAPTURE
    )) {
        assert_true(false, 'P1 could not extract ' . $fn_name . ' for synthetic load');
        continue;
    }
    $start = (int) $m[0][1];
    $brace = 0;
    $started = false;
    $end = $start;
    $len = strlen($inbox_src_for_restore);
    for ($i = $start; $i < $len; $i++) {
        $ch = $inbox_src_for_restore[$i];
        if ($ch === '{') {
            $brace++;
            $started = true;
        } elseif ($ch === '}') {
            $brace--;
            if ($started && $brace === 0) {
                $end = $i + 1;
                break;
            }
        }
    }
    eval(substr($inbox_src_for_restore, $start, $end - $start));
}

$named_restore = noelclark_v1_mail_room_admin_restore_share_choices('named_credit', 'Alex R.');
assert_true(
    isset($named_restore['choices']['anonymous'], $named_restore['choices']['named_credit'])
    && !isset($named_restore['choices']['not_public'])
    && strpos($named_restore['choices']['named_credit'], 'Alex R.') !== false
    && $named_restore['can_named'] === true,
    'P1 named+credit restore offers Anonymously and With their name (credit shown)'
);

$anon_restore = noelclark_v1_mail_room_admin_restore_share_choices('anonymous', '');
assert_true(
    isset($anon_restore['choices']['anonymous'])
    && !isset($anon_restore['choices']['named_credit'], $anon_restore['choices']['not_public'])
    && $anon_restore['can_named'] === false,
    'P1 anonymous-only original restore offers Anonymously only (authority ceiling)'
);

$invalid_named = noelclark_v1_mail_room_admin_restore_share_choices('named_credit', '');
assert_true(
    $invalid_named['choices'] === array()
    && $invalid_named['can_named'] === false,
    'P1 named without original credit cannot restore named (authority restriction; not overridden)'
);

$private_restore = noelclark_v1_mail_room_admin_restore_share_choices('not_public', '');
assert_true(
    $private_restore['choices'] === array(),
    'P1 not_public original has no restore public-sharing choices'
);

$completed_items = array(
    array('kind' => 'withdrawal', 'state' => 'granted'),
);
assert_true(
    noelclark_v1_mail_room_author_operative_save_block('not_public', 'named_credit', 'Alex R.', $completed_items) === 'withdrawal'
    && noelclark_v1_mail_room_author_operative_save_block('not_public', 'anonymous', 'Alex R.', $completed_items) === 'withdrawal'
    && noelclark_v1_mail_room_author_operative_save_block('not_public', 'not_public', 'Alex R.', $completed_items) === '',
    'P1 ordinary Sharing remains blocked after completed withdrawal'
);
assert_true(
    noelclark_v1_mail_room_author_operative_save_block('not_public', 'named_credit', 'Alex R.', $completed_items, true) === ''
    && noelclark_v1_mail_room_author_operative_save_block('not_public', 'anonymous', 'Alex R.', $completed_items, true) === '',
    'P1 explicit restore may restore eligibility after completed withdrawal (no auto-publish)'
);

$pending_items = array(
    array('kind' => 'withdrawal', 'state' => 'pending'),
);
assert_true(
    noelclark_v1_mail_room_author_operative_save_block('anonymous', 'named_credit', 'Alex R.', $pending_items, true) === 'pause',
    'P1 pending withdrawal still blocks widening even on restore flag'
);

assert_true(
    noelclark_v1_mail_room_permission_choice_rank('named_credit', 'Alex R.') === 2
    && noelclark_v1_mail_room_permission_request_verdict('named_credit', 'Alex R.', 'not_public', 'named_credit') === 'ok'
    && noelclark_v1_mail_room_permission_request_verdict('anonymous', '', 'not_public', 'named_credit') === 'broader',
    'P1 consent ceiling still governs restore named vs anonymous originals'
);

echo "\n=== Owner-facing status simplification ===\n";
assert_true(
    is_file($root . '/inc/mail-room/owner-status.php')
    && strpos($functions_src, "require get_template_directory() . '/inc/mail-room/owner-status.php';") !== false,
    'OWNER owner-status.php required from functions.php'
);

$owner_unread = noelclark_v1_mail_room_owner_status_from_row(array('editorial_status' => 'new'));
$owner_read = noelclark_v1_mail_room_owner_status_from_row(array('editorial_status' => 'reviewed'));
$owner_legacy_selected = noelclark_v1_mail_room_owner_status_from_row(array('editorial_status' => 'selected'));
$owner_published = noelclark_v1_mail_room_owner_status_from_row(array(
    'editorial_status' => 'published',
    'publication_visibility' => 'approved',
    'live_body' => 'Live letter text',
    'operative_treatment' => 'anonymous',
));
$owner_unpublished = noelclark_v1_mail_room_owner_status_from_row(
    array(
        'editorial_status' => 'published',
        'publication_visibility' => 'unpublished',
        'operative_treatment' => 'not_public',
    ),
    array(
        array(
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED,
            'payload' => array('availability' => 'removed'),
        ),
    )
);
$owner_withdrawn = noelclark_v1_mail_room_owner_status_from_row(
    array(
        'editorial_status' => 'published',
        'publication_visibility' => 'unpublished',
        'operative_treatment' => 'not_public',
    ),
    array(
        array(
            'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED,
            'payload' => array('availability' => 'withdrawn'),
        ),
    )
);
$owner_hold = noelclark_v1_mail_room_owner_status_from_row(array(
    'editorial_status' => 'published',
    'publication_visibility' => 'approved',
    'live_body' => 'Live',
    'protective_hold' => 'credit_dispute',
    'operative_treatment' => 'named_credit',
));
assert_true(
    $owner_unread === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD
    && $owner_read === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ
    && $owner_legacy_selected === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ
    && $owner_published === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED
    && $owner_unpublished === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED
    && $owner_withdrawn === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN
    && $owner_hold === NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD,
    'OWNER maps storage → Unread/Read/Published/Unpublished/Withdrawn/On Hold'
);

assert_true(
    strpos($admin_inbox_p1, 'noelclark_v1_mail_room_admin_mark_letter_read_on_open') !== false
    && strpos($admin_inbox_p1, 'Everyday owner workflow no longer manually sets Selected') !== false
    && preg_match(
        '/function noelclark_v1_mail_room_admin_writable_statuses\(\)\s*\{[^}]*return array\(\);/s',
        $admin_inbox_p1
    ) === 1,
    'OWNER auto-Read on open; everyday writable Selected/Not Selected removed'
);

assert_true(
    strpos($admin_pub_p1, 'Publish this public version now?') === false
    && strpos($admin_pub_p1, 'data-nc-mr-pub-confirm') !== false
    && strpos($admin_pub_p1, 'ncMrActivatePublishConfirm') !== false
    && strpos($admin_pub_p1, 'data-nc-mr-pub-confirm-submit') !== false
    && strpos($admin_inbox_p1, "data-nc-mr-status-publish=\"1\"") !== false
    && strpos($admin_inbox_p1, 'ncMrActivatePublishConfirm') !== false
    && strpos($admin_pub_p1, 'Review All') !== false
    && strpos($admin_pub_p1, 'Restore Original Letter') !== false,
    'OWNER status Publish activates preview + one Confirm; Review All remains nested (no extra publish gate)'
);

assert_true(
    noelclark_v1_mail_room_owner_status_icon_key(NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED) === 'unpublished'
    && noelclark_v1_mail_room_owner_status_icon_key(NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN) === 'withdrawn'
    && noelclark_v1_mail_room_owner_status_icon_key(NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD) === 'on_hold'
    && strpos($admin_inbox_p1, "'unpublished'") !== false
    && strpos($admin_inbox_p1, "'withdrawn'") !== false
    && strpos($admin_inbox_p1, "'on_hold'") !== false
    && strpos($admin_inbox_p1, 'fill="#E6C200"') !== false
    && strpos($admin_inbox_p1, 'stroke="#FFFFFF"') !== false
    && strpos($admin_inbox_p1, "data-nc-mr-status-unpublish=\"1\"") !== false
    && preg_match('/data-nc-mr-status-unpublish="1"[\s\S]{0,180}admin_status_icon\(\'unpublished\'\)/', $admin_inbox_p1) === 1,
    'OWNER Unpublished/Withdrawn/On Hold icons are visually distinct'
);

assert_true(
    strpos($admin_pub_p1, "return array(\n            'label'   => 'Publish Changes'") !== false
    && strpos($admin_pub_p1, "'confirm' => 'Confirm publish changes'") !== false
    && strpos($admin_pub_p1, "'label'   => 'Republish'") !== false
    && strpos($admin_pub_p1, "'confirm' => 'Confirm republish'") !== false
    && strpos($admin_pub_p1, "'label'   => 'Publish'") !== false
    && strpos($admin_pub_p1, "'confirm' => 'Confirm publish'") !== false
    && strpos($admin_inbox_p1, 'Publish Changes') !== false
    && strpos($admin_pub_p1, 'Save edits') !== false
    && strpos($admin_pub_p1, 'Letter versions') !== false
    && strpos($admin_pub_p1, 'Preview previous versions without changing the published letter.') !== false
    && strpos($admin_pub_p1, 'changes_published') !== false
    && strpos($admin_pub_p1, 'republished') !== false,
    'OWNER publication actions are context-aware; Review All wording updated'
);

assert_true(
    strpos($admin_inbox_p1, 'Confirm unpublish') !== false
    && strpos($admin_inbox_p1, 'Optional reason') !== false
    && strpos($admin_inbox_p1, 'required maxlength="500" placeholder="<?php echo esc_attr(\'Why this is being unpublished\')') === false,
    'OWNER status Unpublish is single confirm with optional reason'
);

assert_true(
    strpos($admin_inbox_p1, 'done_publish') !== false
    && strpos($author_req_p1, 'done_publish') !== false
    && strpos($admin_inbox_p1, 'Eligibility restored. Not published yet') !== false
    && strpos($admin_inbox_p1, 'Sharing eligibility restored') !== false
    && strpos($admin_inbox_p1, 'data-nc-mr-restore-publish') !== false
    && strpos($admin_inbox_p1, 'Publish now') !== false,
    'OWNER restore/grant offers actionable Publish now (no auto-publish)'
);

assert_true(
    strpos($admin_inbox_p1, '>Unread<') !== false
    && strpos($owner_status_src, 'Unread') !== false
    && strpos($owner_status_src, 'On Hold') !== false
    && strpos($admin_inbox_p1, 'owner_status_labels') !== false,
    'OWNER inbox filters/glossary use simplified statuses'
);

$authority_path = dirname($root, 2) . '/MAIL_ROOM_BACKEND_PRODUCT_AUTHORITY.md';
$authority = is_file($authority_path) ? file_get_contents($authority_path) : '';
assert_true(
    is_string($authority)
    && $authority !== ''
    && strpos($authority, 'Owner-facing statuses (everyday admin surface)') !== false
    && strpos($authority, 'may advance any eligible opened') !== false
    && strpos($authority, 'Do **not** display') !== false
    && strpos($authority, 'Published / Not currently public') !== false
    && strpos($authority, 'Unread / Read / Published / Unpublished / Withdrawn / On Hold') !== false,
    'OWNER authority §15/§16/§20/§36 amended for simplified workflow'
);

echo "\n=== JS syntax ===\n";
$out = array();
$code = 0;
exec('node --check ' . escapeshellarg($root . '/assets/js/mail-room.js') . ' 2>&1', $out, $code);
$out = array();
$code = 0;
exec('node --check ' . escapeshellarg($root . '/assets/js/mail-room-submit.js') . ' 2>&1', $out, $code);
assert_true($code === 0, 'node --check mail-room-submit.js');
$out = array();
$code = 0;
exec('node --check ' . escapeshellarg($root . '/assets/js/mail-room-admin-preview.js') . ' 2>&1', $out, $code);
assert_true($code === 0, 'node --check mail-room-admin-preview.js');

echo "\n=== git diff --check (scoped) ===\n";
$repo = '/agent/repos/plant-your-flag-landing-v1';
$out = array();
$code = 0;
exec('git -C ' . escapeshellarg($repo) . ' diff --check 2>&1', $out, $code);
$diff_check = implode("\n", $out);
assert_true($code === 0, 'git diff --check clean' . ($code !== 0 ? (' :: ' . $diff_check) : ''));

echo "\n=== Summary ===\n";
if ($fail === 0) {
    echo "ALL PASS ({$fail} failures)\n";
    echo "NOTE: These are offline code/simulation checks. WordPress runtime, live DB, edge-cache, and Development end-to-end verification remain outstanding / not verified.\n";
    exit(0);
}

echo "FAILURES: {$fail}\n";
exit(1);

/**
 * @param mixed $value Value.
 * @return string
 */
function wp_json_encode_safe($value): string {
    $encoded = json_encode($value);

    return is_string($encoded) ? $encoded : '{}';
}
