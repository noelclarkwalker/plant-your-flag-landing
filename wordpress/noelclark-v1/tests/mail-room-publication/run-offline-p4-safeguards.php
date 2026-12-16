<?php
/**
 * Offline P4 editorial safeguard checks. Synthetic fixtures only.
 *
 * Usage: php tests/mail-room-publication/run-offline-p4-safeguards.php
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

if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

require $root . '/inc/mail-room/editorial-safeguards.php';

$row = array(
    'display_name'            => 'Jordan Hale',
    'email'                   => 'jordan.hale@example.test',
    'public_credit'           => 'J. Hale',
    'operative_public_credit' => 'J. Hale',
    'recipient_original'      => 'Morgan Ellis',
    'recipient_public_wording'=> '',
);

echo "=== Known identity + pattern detection ===\n";
$anon_fields = array(
    'title'               => 'A letter',
    'body'                => "Dear Morgan,\nJordan Hale wrote from 14 Oak Street. Call 415-555-0199 or email jordan.hale@example.test. See https://example.test and @jordanhale. SSN 123-45-6789.",
    'recipient'           => 'Morgan Ellis',
    'byline'              => 'Name Withheld',
    'correspondence_date' => '',
);
$anon = noelclark_v1_mail_room_editorial_scan_public_fields($anon_fields, $row, 'anonymous');
$kinds = array();
foreach ($anon['findings'] as $finding) {
    $kinds[$finding['kind']] = true;
}
assert_true(!empty($kinds['writer_name']), 'DETECT known writer name');
assert_true(!empty($kinds['recipient_name']), 'DETECT known recipient name');
assert_true(!empty($kinds['email']), 'DETECT email');
assert_true(!empty($kinds['phone']), 'DETECT telephone');
assert_true(!empty($kinds['address']), 'DETECT street address');
assert_true(!empty($kinds['url']), 'DETECT URL');
assert_true(!empty($kinds['handle']), 'DETECT social handle');
assert_true(!empty($kinds['id']), 'DETECT identification number');
assert_true(
    strpos($anon['summary'], 'possible identifying details found. Others may remain.') !== false,
    'DETECT summary is advisory and does not claim clearance'
);

$clean = noelclark_v1_mail_room_editorial_scan_public_fields(
    array(
        'title' => 'A letter',
        'body' => 'Thank you for the quiet afternoon by the river.',
        'recipient' => 'Name Withheld',
        'byline' => 'Name Withheld',
        'correspondence_date' => '',
    ),
    $row,
    'anonymous'
);
assert_true($clean['count'] === 0, 'FALSEPOS ordinary prose is not flagged');
assert_true(
    $clean['summary'] === 'No likely identifying details were flagged. Others may remain.',
    'FALSEPOS empty scan still refuses a clearance claim'
);

$named = noelclark_v1_mail_room_editorial_scan_public_fields(
    array(
        'title' => 'A letter',
        'body' => 'A public note.',
        'recipient' => 'Name Withheld',
        'byline' => 'J. Hale',
        'correspondence_date' => '',
    ),
    $row,
    'named'
);
assert_true($named['count'] === 0, 'DETECT authorized named byline is not treated as a leak');

$title_hit = noelclark_v1_mail_room_editorial_scan_public_fields(
    array(
        'title' => 'Note from Jordan Hale',
        'body' => 'Hello.',
        'recipient' => 'Name Withheld',
        'byline' => 'Name Withheld',
        'correspondence_date' => '',
    ),
    $row,
    'anonymous'
);
assert_true($title_hit['count'] >= 1 && $title_hit['findings'][0]['field'] === 'title', 'DETECT presentation title is inspected');

echo "\n=== Original versus edited comparison ===\n";
$ops = noelclark_v1_mail_room_editorial_compare_text('Thank you for the river.', 'Thank you for the quiet river.');
$types = array();
foreach ($ops as $op) {
    $types[$op['type']] = true;
}
assert_true(!empty($types['same']) && !empty($types['added']), 'COMPARE additions are recognized');
$removed = noelclark_v1_mail_room_editorial_compare_text('Keep this sentence. Remove me.', 'Keep this sentence.');
$removed_types = array();
foreach ($removed as $op) {
    $removed_types[$op['type']] = true;
}
assert_true(!empty($removed_types['removed']), 'COMPARE removals are recognized');
$fields = noelclark_v1_mail_room_editorial_compare_fields(
    array('title' => '', 'recipient' => 'Morgan Ellis', 'correspondence_date' => '2020', 'byline' => ''),
    array('title' => 'A letter', 'recipient' => 'Name Withheld', 'correspondence_date' => '', 'byline' => 'Name Withheld')
);
assert_true(count($fields) >= 2, 'COMPARE presentation field changes are listed');
$title_fields = noelclark_v1_mail_room_editorial_compare_fields(
    array('title' => '', 'recipient' => 'Name Withheld', 'correspondence_date' => '', 'byline' => ''),
    array('title' => 'A letter', 'recipient' => 'Name Withheld', 'correspondence_date' => '', 'byline' => '')
);
assert_true($title_fields === array(), 'COMPARE omits generic default title A letter');
$named_title = noelclark_v1_mail_room_editorial_compare_fields(
    array('title' => 'A letter', 'recipient' => '', 'correspondence_date' => '', 'byline' => ''),
    array('title' => 'River note', 'recipient' => '', 'correspondence_date' => '', 'byline' => '')
);
assert_true(count($named_title) === 1 && $named_title[0]['edited'] === 'River note', 'COMPARE preserves meaningful title changes');

echo "\n=== Exact-version confirmation ===\n";
$payload = array(
    'title' => 'A letter',
    'body' => 'Public text.',
    'published_on' => '2026-12-16',
    'correspondence_date' => '',
    'recipient' => 'Name Withheld',
    'permission_mode' => 'anonymous',
    'permission_credit' => '',
    'visibility' => 'draft',
    'protective_hold' => '',
    'withdrawal_status' => '',
    'updated_at' => '2026-12-16 06:00:00',
);
$token = noelclark_v1_mail_room_publication_confirm_fingerprint($payload);
assert_true(noelclark_v1_mail_room_publication_confirm_matches($token, $payload), 'CONFIRM exact payload matches');
$changed = $payload;
$changed['body'] = 'Public text changed.';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $changed), 'CONFIRM body change invalidates token');
$perm = $payload;
$perm['permission_mode'] = 'named';
$perm['permission_credit'] = 'J. Hale';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $perm), 'CONFIRM permission change invalidates token');
$hold = $payload;
$hold['protective_hold'] = 'credit_dispute';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $hold), 'CONFIRM protective hold change invalidates token');
$withdrawn = $payload;
$withdrawn['withdrawal_status'] = 'pending';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $withdrawn), 'CONFIRM withdrawal change invalidates token');
$stale = $payload;
$stale['updated_at'] = '2026-12-16 06:05:00';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $stale), 'CONFIRM concurrent draft timestamp invalidates token');
assert_true(!noelclark_v1_mail_room_publication_confirm_matches('not-a-token', $payload), 'CONFIRM malformed token rejected');

echo "\n=== Source privacy / workflow contracts ===\n";
$admin = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$feed = file_get_contents($root . '/inc/mail-room/public-feed.php');
$js_public = file_get_contents($root . '/assets/js/mail-room.js');
$safeguard_js = file_get_contents($root . '/assets/js/mail-room-admin-safeguards.js');
$functions = file_get_contents($root . '/functions.php');
assert_true(
    strpos($functions, 'editorial-safeguards.php') !== false
    && strpos($admin, 'Identifying details') !== false
    && strpos($admin, 'Compare with original letter') !== false
    && strpos($admin, 'pub_confirm_token') !== false
    && strpos($admin, 'Confirm publishes this exact version.') !== false
    && strpos($admin, 'ncMrActivatePublishConfirm') !== false
    && strpos($admin, 'Review All') !== false,
    'UI safeguards sit in the existing editor and single confirm flow'
);
assert_true(
    strpos($admin, 'free of identifiers') === false
    && strpos($admin, 'safe to publish') === false
    && strpos($safeguard_js, 'Others may remain.') !== false,
    'UI does not claim anonymity or clearance'
);
assert_true(
    strpos($feed, 'editorial_scan_public_fields') === false
    && strpos($feed, 'display_name') === false
    && strpos($js_public, 'noelclarkV1MailRoomAdminSafeguards') === false,
    'PRIVACY scanner identity needles stay off public feed and public JS'
);
assert_true(
    strpos($admin, 'record_publish_revision') !== false
    && strpos($admin, 'START TRANSACTION') !== false,
    'TXN publication snapshot path remains transactional'
);
assert_true(
    strpos($safeguard_js, 'sha256Fallback') !== false
    && strpos($safeguard_js, 'ncMrPreparePublishConfirm') !== false
    && strpos($safeguard_js, 'Nothing was published.') !== false
    && strpos($safeguard_js, 'data-nc-mr-confirm-ready') !== false
    && strpos($admin, 'ncMrPreparePublishConfirm') !== false
    && strpos($admin, 'data-nc-mr-busy') !== false,
    'CONFIRM awaits current editor fingerprint; hash failure never bypasses confirmation'
);
$admin_css = file_get_contents($root . '/assets/css/mail-room-admin.css');
assert_true(
    strpos($admin_css, '.nc-mr-admin:has(.nc-mr-admin__publication.is-publish-confirm) #nc-mr-pub-publish') !== false
    && strpos($admin_css, '[data-nc-mr-status-publish]') !== false
    && strpos($admin, 'is-publish-confirm') !== false
    && strpos($admin, 'ncMrCancelPublishConfirm') !== false,
    'CONFIRM hides ordinary Publish/Publish Changes/Republish until cancel'
);

$paragraph_ops = noelclark_v1_mail_room_editorial_compare_text("Line one.\n\nLine two.", "Line one.\n\nLine two edited.");
$joined = '';
foreach ($paragraph_ops as $op) {
    $joined .= $op['text'];
}
assert_true(strpos($joined, "\n\n") !== false, 'COMPARE preserves paragraph breaks');

$unsaved = $payload;
$unsaved['body'] = 'Unsaved reviewed text.';
$unsaved_token = noelclark_v1_mail_room_publication_confirm_fingerprint($unsaved);
assert_true(
    noelclark_v1_mail_room_publication_confirm_matches($unsaved_token, $unsaved)
    && !noelclark_v1_mail_room_publication_confirm_matches($token, $unsaved),
    'CONFIRM unsaved reviewed body cannot publish the older saved token'
);
$recipient_change = $payload;
$recipient_change['recipient'] = 'Morgan Ellis';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $recipient_change), 'CONFIRM recipient change invalidates token');
$date_change = $payload;
$date_change['correspondence_date'] = '2020';
assert_true(!noelclark_v1_mail_room_publication_confirm_matches($token, $date_change), 'CONFIRM correspondence-date change invalidates token');
$crlf = $payload;
$crlf['body'] = "Public text.\r\n";
$lf = $payload;
$lf['body'] = "Public text.\n";
assert_true(
    noelclark_v1_mail_room_publication_confirm_fingerprint($crlf) === noelclark_v1_mail_room_publication_confirm_fingerprint($lf),
    'CONFIRM normalizes browser and stored line endings before fingerprinting'
);

$out = array();
$code = 0;
exec('node --check ' . escapeshellarg($root . '/assets/js/mail-room-admin-safeguards.js') . ' 2>&1', $out, $code);
assert_true($code === 0, 'node --check mail-room-admin-safeguards.js');

echo "\nDone. Failures: {$fail}\n";
exit($fail > 0 ? 1 : 0);
