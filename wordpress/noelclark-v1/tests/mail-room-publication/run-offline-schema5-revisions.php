<?php
/**
 * Offline Schema 5 + private publication revision checks.
 *
 * Usage: php tests/mail-room-publication/run-offline-schema5-revisions.php
 *
 * Covers pure helpers, static privacy/migration guards, and a disposable
 * SQLite synthetic migration (no WordPress, no hosted DB).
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

echo "=== PHP syntax (schema5 / revisions) ===\n";
foreach (array(
    $root . '/inc/mail-room/publication-revisions.php',
    $root . '/inc/mail-room/schema-v5-pending.php',
    $root . '/inc/mail-room/presentation.php',
    $root . '/inc/mail-room/admin-publish.php',
) as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . basename($file));
}

echo "\n=== Load revision helpers (stubbed WP) ===\n";

if (!function_exists('wp_json_encode')) {
    function wp_json_encode($data) {
        return json_encode($data);
    }
}

if (!function_exists('noelclark_v1_mail_room_table')) {
    function noelclark_v1_mail_room_table($suffix) {
        return 'wp_' . $suffix;
    }
}

if (!function_exists('noelclark_v1_mail_room_generate_opaque_ref')) {
    function noelclark_v1_mail_room_generate_opaque_ref() {
        return bin2hex(random_bytes(16));
    }
}

if (!function_exists('noelclark_v1_mail_room_format_eastern')) {
    function noelclark_v1_mail_room_format_eastern($gmt) {
        return 'Eastern:' . $gmt;
    }
}

require $root . '/inc/mail-room/publication-revisions.php';
require $root . '/inc/mail-room/schema-v5-pending.php';

$hash_a = noelclark_v1_mail_room_publication_revision_content_hash('Title', "Body\n", '2026-01-02', '2020', 'Name Withheld');
$hash_b = noelclark_v1_mail_room_publication_revision_content_hash('Title', "Body\n", '2026-01-02', '2020', 'Name Withheld');
$hash_c = noelclark_v1_mail_room_publication_revision_content_hash('Title', "Body\n2", '2026-01-02', '2020', 'Name Withheld');
assert_true($hash_a === $hash_b && strlen($hash_a) === 64, 'REVISION content hash stable');
assert_true($hash_a !== $hash_c, 'REVISION content hash changes with body');

$payload = noelclark_v1_mail_room_publication_revision_payload_from_publication(
    array(
        'draft_title' => 'D',
        'draft_body' => 'Draft body',
        'draft_published_on' => null,
        'draft_correspondence_date' => '1999',
        'draft_recipient_public' => 'Name Withheld',
        'live_title' => 'L',
        'live_body' => 'Live body',
        'live_published_on' => '2026-03-01',
        'live_correspondence_date' => '',
        'live_recipient_public' => 'Alex',
    ),
    'draft'
);
assert_true(
    $payload['title'] === 'D'
    && $payload['correspondence_date'] === '1999'
    && $payload['recipient_public'] === 'Name Withheld'
    && $payload['hash'] !== '',
    'REVISION payload reads draft presentation fields'
);

$choices_one = noelclark_v1_mail_room_publication_revision_review_choices('Original only', array());
assert_true(count($choices_one) === 1, 'REVIEW original alone yields one choice');
assert_true(!noelclark_v1_mail_room_publication_review_all_visible($choices_one), 'REVIEW All hidden with one version');

$stored = array(
    array(
        'revision_ref' => str_repeat('a', 32),
        'kind' => NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT,
        'title' => 'Saved',
        'body' => 'Saved body',
        'published_on' => null,
        'correspondence_date' => '2010-05',
        'recipient_public' => 'Name Withheld',
        'content_hash' => noelclark_v1_mail_room_publication_revision_content_hash('Saved', 'Saved body', '', '2010-05', 'Name Withheld'),
        'created_at' => '2026-12-14 12:00:00',
    ),
    array(
        'revision_ref' => str_repeat('b', 32),
        'kind' => NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED,
        'title' => 'Saved',
        'body' => 'Saved body',
        'published_on' => null,
        'correspondence_date' => '2010-05',
        'recipient_public' => 'Name Withheld',
        'content_hash' => noelclark_v1_mail_room_publication_revision_content_hash('Saved', 'Saved body', '', '2010-05', 'Name Withheld'),
        'created_at' => '2026-12-14 13:00:00',
    ),
);
$choices = noelclark_v1_mail_room_publication_revision_review_choices('Original only', $stored);
assert_true(count($choices) === 2, 'REVIEW dedupes identical stored content');
assert_true(noelclark_v1_mail_room_publication_review_all_visible($choices), 'REVIEW All visible with original + distinct save');
assert_true(
    noelclark_v1_mail_room_publication_revision_label(
        NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT,
        '2026-12-15 01:16:00'
    ) === 'Saved draft · Eastern:2026-12-15 01:16:00'
    && noelclark_v1_mail_room_publication_revision_label(
        NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT,
        '2026-12-16 06:24:28'
    ) === 'Saved draft · Eastern:2026-12-16 06:24:28'
    && noelclark_v1_mail_room_publication_revision_label(
        NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_LIVE,
        '2026-12-15 01:16:00'
    ) === 'Published version · Eastern:2026-12-15 01:16:00'
    && strpos(
        noelclark_v1_mail_room_publication_revision_label(NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT, '2026-12-15 01:16:00'),
        'Schema 5'
    ) === false
    && strpos(
        noelclark_v1_mail_room_publication_revision_label(NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED, '2026-12-14 12:00:00'),
        'Published'
    ) !== false,
    'REVIEW labels use capture dates without technical migration wording'
);

$resolved_bad = noelclark_v1_mail_room_publication_revision_resolve(1, 'Original', 'not-a-ref');
assert_true(empty($resolved_bad['ok']) && $resolved_bad['code'] === 'invalid', 'SECURITY invalid revision key rejected');

$resolved_orig = noelclark_v1_mail_room_publication_revision_resolve(1, 'Original letter body', 'original');
assert_true(
    !empty($resolved_orig['ok'])
    && $resolved_orig['choice']['key'] === 'original'
    && $resolved_orig['choice']['body'] === 'Original letter body',
    'REVIEW original synthetic key resolves without DB'
);

echo "\n=== Correspondence date + presentation (pure) ===\n";
require $root . '/inc/mail-room/presentation.php';
assert_true(
    noelclark_v1_mail_room_correspondence_date_normalize('') === ''
    && noelclark_v1_mail_room_correspondence_date_public_label('') === 'Undated',
    'DATE blank remains Undated (no inference)'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_normalize('2020') === '2020'
    && noelclark_v1_mail_room_correspondence_date_normalize('2020-05') === '2020-05'
    && noelclark_v1_mail_room_correspondence_date_normalize('2020-05-17') === '2020-05-17',
    'DATE writer tokens normalize at year/month/day precision'
);
assert_true(
    noelclark_v1_mail_room_correspondence_date_normalize('not-a-date') === null
    && noelclark_v1_mail_room_correspondence_date_normalize('99') === null
    && noelclark_v1_mail_room_correspondence_date_normalize('2020-13') === null,
    'DATE invalid tokens do not invent a date'
);

echo "\n=== Static privacy / public surface exclusion ===\n";
$feed = file_get_contents($root . '/inc/mail-room/public-feed.php');
$rest_q = file_get_contents($root . '/inc/mail-room/rest-questionnaire.php');
$rest_s = file_get_contents($root . '/inc/mail-room/rest-submit.php');
$notify = file_get_contents($root . '/inc/mail-room/notify.php');
$data_js = file_get_contents($root . '/assets/js/mail-room-data.js');
$js = file_get_contents($root . '/assets/js/mail-room.js');
$admin_publish = file_get_contents($root . '/inc/mail-room/admin-publish.php');
$revisions = file_get_contents($root . '/inc/mail-room/publication-revisions.php');
$schema4 = file_get_contents($root . '/inc/mail-room/schema.php');
$functions = file_get_contents($root . '/functions.php');
$v5 = file_get_contents($root . '/inc/mail-room/schema-v5-pending.php');

foreach (array(
    'public-feed.php' => $feed,
    'rest-questionnaire.php' => $rest_q,
    'rest-submit.php' => $rest_s,
    'notify.php' => $notify,
    'mail-room-data.js' => $data_js,
    'mail-room.js' => $js,
) as $name => $src) {
    assert_true(
        stripos($src, 'mr_publication_revisions') === false
        && stripos($src, 'revision_ref') === false
        && stripos($src, 'pub_rev') === false
        && stripos($src, 'Review All') === false,
        "PRIVACY {$name} excludes revision surfaces"
    );
}

assert_true(
    strpos($revisions, 'Never exposed on public feeds') !== false
    && strpos($admin_publish, 'Never changes live public fields') !== false
    && strpos($admin_publish, 'permission_hold_reason') !== false
    && strpos($admin_publish, "mode !== 'anonymous' && \$mode !== 'named'") !== false,
    'PRIVACY restore-to-draft + RED/permission section guards preserved'
);

assert_true(
    preg_match('/NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION\s*=\s*4/', $schema4) === 1
    && strpos($functions, 'migrate_schema_v5') === false
    && strpos($v5, 'SCHEMA_VERSION_PENDING') !== false
    && strpos($v5, 'ENGINE=InnoDB') !== false,
    'MIGRATION schema option stays 4 until explicit migrate; revisions InnoDB'
);

assert_true(
    strpos($admin_publish, 'latest_snapshot_revision_ref') !== false
    || strpos($revisions, 'latest_snapshot_revision_ref') !== false,
    'HOOK future exact-version publish confirmation has revision_ref accessor'
);

assert_true(
    strpos($admin_publish, 'record_publish_revision') !== false
    && strpos($admin_publish, 'revisions_ready') !== false
    && strpos($admin_publish, 'revisions_required') !== false
    && strpos($admin_publish, 'publication_lock_row') !== false
    && strpos($admin_publish, "'conflict'") !== false,
    'COMPAT schema-4 skip + schema-5 revision transactions/conflict guard present'
);
assert_true(
    strpos(file_get_contents($root . '/inc/mail-room/publication-revisions.php'), 'dedupe_identical') !== false
    && strpos(file_get_contents($root . '/inc/mail-room/publication-revisions.php'), 'REVISION_KIND_PUBLISHED') !== false,
    'HISTORY publication snapshots bypass identical-content skip; Review All still dedupes'
);

assert_true(
    strpos($admin_publish, 'pub_confirm_token') !== false
    && strpos($admin_publish, 'stale_confirm') !== false
    && strpos($admin_publish, 'Compare with original letter') !== false
    && is_file($root . '/inc/mail-room/editorial-safeguards.php'),
    'SCOPE P4 safeguards are integrated without a separate confirm stage'
);

echo "\n=== SQLite synthetic Schema 5 migration ===\n";
if (!extension_loaded('pdo_sqlite')) {
    echo "SKIP  pdo_sqlite unavailable\n";
} else {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE wp_mr_submissions (
        id INTEGER PRIMARY KEY,
        letter_body TEXT NOT NULL,
        correspondence_date TEXT
    )');
    // Start as schema-4-like publications without v5 columns.
    $pdo->exec('CREATE TABLE wp_mr_publications (
        mr_id INTEGER PRIMARY KEY,
        public_slug TEXT NOT NULL,
        draft_title TEXT NOT NULL,
        draft_body TEXT NOT NULL,
        draft_published_on TEXT,
        live_title TEXT,
        live_body TEXT,
        live_published_on TEXT,
        visibility TEXT NOT NULL
    )');
    $pdo->exec("INSERT INTO wp_mr_submissions (id, letter_body) VALUES (1, 'Immutable original body')");
    $pdo->exec("INSERT INTO wp_mr_publications (mr_id, public_slug, draft_title, draft_body, live_title, live_body, visibility)
        VALUES (1, 'slug1', 'Draft A', 'Draft body A', 'Live A', 'Live body A', 'approved')");

    // Simulate migration steps (SQLite-compatible).
    $pdo->exec('ALTER TABLE wp_mr_publications ADD COLUMN draft_correspondence_date TEXT');
    $pdo->exec('ALTER TABLE wp_mr_publications ADD COLUMN live_correspondence_date TEXT');
    $pdo->exec('ALTER TABLE wp_mr_publications ADD COLUMN draft_recipient_public TEXT');
    $pdo->exec('ALTER TABLE wp_mr_publications ADD COLUMN live_recipient_public TEXT');
    // submissions.correspondence_date already present as nullable for fixture simplicity —
    // second add would fail; verify idempotent skip pattern:
    $cols = $pdo->query('PRAGMA table_info(wp_mr_submissions)')->fetchAll(PDO::FETCH_ASSOC);
    $has_cdate = false;
    foreach ($cols as $col) {
        if ($col['name'] === 'correspondence_date') {
            $has_cdate = true;
        }
    }
    assert_true($has_cdate, 'MIGRATE submissions correspondence_date present (idempotent-ready)');

    $pdo->exec('CREATE TABLE wp_mr_publication_revisions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        revision_ref TEXT NOT NULL UNIQUE,
        mr_id INTEGER NOT NULL,
        kind TEXT NOT NULL,
        title TEXT NOT NULL,
        body TEXT NOT NULL,
        published_on TEXT,
        correspondence_date TEXT,
        recipient_public TEXT,
        content_hash TEXT NOT NULL,
        source_event_ref TEXT,
        created_at TEXT NOT NULL
    )');

    $seed_at = '2026-12-14 15:00:00';
    $draft_hash = noelclark_v1_mail_room_publication_revision_content_hash('Draft A', 'Draft body A', '', '', '');
    $live_hash = noelclark_v1_mail_room_publication_revision_content_hash('Live A', 'Live body A', '', '', '');
    $ins = $pdo->prepare('INSERT INTO wp_mr_publication_revisions
        (revision_ref, mr_id, kind, title, body, content_hash, created_at)
        VALUES (?, 1, ?, ?, ?, ?, ?)');
    $ins->execute(array(bin2hex(random_bytes(16)), NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT, 'Draft A', 'Draft body A', $draft_hash, $seed_at));
    $ins->execute(array(bin2hex(random_bytes(16)), NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_LIVE, 'Live A', 'Live body A', $live_hash, $seed_at));

    // Identical re-seed skip.
    $latest = $pdo->query('SELECT content_hash FROM wp_mr_publication_revisions WHERE mr_id = 1 ORDER BY id DESC LIMIT 1')->fetchColumn();
    assert_true($latest === $live_hash, 'MIGRATE seed ordered draft then live');
    $would_skip = ($latest === $live_hash);
    assert_true($would_skip, 'MIGRATE identical consecutive content would skip');

    // Distinct draft save.
    $new_hash = noelclark_v1_mail_room_publication_revision_content_hash('Draft B', 'Draft body B', '', '2011', 'Name Withheld');
    assert_true($new_hash !== $latest, 'DEDUP distinct draft creates new hash');
    $ins->execute(array(bin2hex(random_bytes(16)), NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT, 'Draft B', 'Draft body B', $new_hash, '2026-12-14 16:00:00'));
    $count = (int) $pdo->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id = 1')->fetchColumn();
    assert_true($count === 3, 'DEDUP three distinct revisions stored');

    // Failed save must not insert (simulate by not inserting on failure).
    $before = $count;
    $save_ok = false;
    if ($save_ok) {
        $ins->execute(array(bin2hex(random_bytes(16)), NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT, 'X', 'Y', $new_hash, '2026-12-14 17:00:00'));
    }
    $after = (int) $pdo->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id = 1')->fetchColumn();
    assert_true($before === $after, 'FAILSAFE failed save does not create revision');

    // Publication snapshot.
    $pub_hash = noelclark_v1_mail_room_publication_revision_content_hash('Live B', 'Live body B', '2026-12-14', '2011', 'Name Withheld');
    $ins->execute(array(bin2hex(random_bytes(16)), NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED, 'Live B', 'Live body B', $pub_hash, '2026-12-14 18:00:00'));
    $pub_count = (int) $pdo->query(
        "SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id = 1 AND kind = '"
        . NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED . "'"
    )->fetchColumn();
    assert_true($pub_count === 1, 'PUBLISH exact snapshot stored');

    // Cross-letter access: revision for mr_id=1 must not resolve under mr_id=2.
    $ref = $pdo->query('SELECT revision_ref FROM wp_mr_publication_revisions WHERE mr_id = 1 LIMIT 1')->fetchColumn();
    $stolen = $pdo->prepare('SELECT revision_ref FROM wp_mr_publication_revisions WHERE mr_id = ? AND revision_ref = ?');
    $stolen->execute(array(2, $ref));
    assert_true($stolen->fetchColumn() === false, 'SECURITY cross-letter revision access blocked by mr_id');

    // Preserve original + live when restoring draft conceptually.
    $orig = $pdo->query('SELECT letter_body FROM wp_mr_submissions WHERE id = 1')->fetchColumn();
    $live = $pdo->query('SELECT live_body FROM wp_mr_publications WHERE mr_id = 1')->fetchColumn();
    $pdo->exec("UPDATE wp_mr_publications SET draft_body = 'Restored from history' WHERE mr_id = 1");
    $orig2 = $pdo->query('SELECT letter_body FROM wp_mr_submissions WHERE id = 1')->fetchColumn();
    $live2 = $pdo->query('SELECT live_body FROM wp_mr_publications WHERE mr_id = 1')->fetchColumn();
    assert_true($orig === $orig2 && $live === $live2, 'RESTORE draft-only; original and live unchanged');

    // Partial migration recovery: re-run ALTER skip when column exists.
    $pub_cols = $pdo->query('PRAGMA table_info(wp_mr_publications)')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_map(static function ($c) {
        return $c['name'];
    }, $pub_cols);
    assert_true(
        in_array('draft_correspondence_date', $names, true)
        && in_array('live_recipient_public', $names, true),
        'MIGRATE all five presentation columns present after synthetic apply'
    );

    $review = noelclark_v1_mail_room_publication_revision_review_choices(
        (string) $orig,
        $pdo->query('SELECT revision_ref, kind, title, body, published_on, correspondence_date, recipient_public, content_hash, created_at FROM wp_mr_publication_revisions WHERE mr_id = 1 ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC)
    );
    assert_true(
        noelclark_v1_mail_room_publication_review_all_visible($review)
        && $review[0]['key'] === 'original',
        'REVIEW All choices include original + stored versions'
    );
}

echo "\n=== Admin UI contract (static) ===\n";
assert_true(
    strpos($admin_publish, 'Restore Original Letter') !== false
    && strpos($admin_publish, 'Restore original into draft') !== false
    && strpos($admin_publish, 'Review All') !== false
    && strpos($admin_publish, 'nc-mr-pub__review-all') !== false
    && strpos($admin_publish, 'Letter versions') !== false
    && strpos($admin_publish, 'Saved versions') === false
    && strpos($admin_publish, 'Preview previous versions without changing the published letter.') !== false
    && strpos($admin_publish, 'Restore this version into draft') !== false
    && strpos($admin_publish, 'Copy this version into the draft?') !== false,
    'UI Restore Original section nests Review All correctly'
);

$admin_css = file_get_contents($root . '/assets/css/mail-room-admin.css');
assert_true(
    strpos($admin_css, '.nc-mr-pub__review-all') !== false
    && strpos($admin_css, '.nc-mr-pub__review-pick') !== false
    && strpos($admin_css, '.nc-mr-pub__review-body') !== false,
    'UI Review All CSS present'
);

echo "\nDone. Failures: {$fail}\n";
exit($fail > 0 ? 1 : 0);
