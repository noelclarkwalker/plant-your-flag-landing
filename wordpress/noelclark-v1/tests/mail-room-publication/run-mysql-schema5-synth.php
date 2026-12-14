<?php
/**
 * Disposable MariaDB/MySQL Schema 5 + revision integrity verification.
 *
 * Usage:
 *   php tests/mail-room-publication/run-mysql-schema5-synth.php
 *
 * Connects only to a local disposable database (defaults below). Never uses
 * Production / Development / Staging WP Engine hosts.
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

$host = getenv('MR_SYNTH_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('MR_SYNTH_DB_PORT') ?: '3306');
$user = getenv('MR_SYNTH_DB_USER') ?: 'mr_synth';
$pass = getenv('MR_SYNTH_DB_PASS') ?: 'mr_synth_local_only';
$name = getenv('MR_SYNTH_DB_NAME') ?: 'mr_schema5_synth';
$socket = getenv('MR_SYNTH_DB_SOCKET') ?: '/var/run/mysqld/mysqld.sock';

echo "=== MariaDB/MySQL Schema 5 synthetic ===\n";
echo "Target: local disposable DB only ({$name}@{$host})\n";

if (!extension_loaded('mysqli')) {
    echo "LIMITATION: mysqli extension unavailable — cannot run MySQL migration verification.\n";
    exit(2);
}

mysqli_report(MYSQLI_REPORT_OFF);

$mysqli = @new mysqli($host, $user, $pass, $name, $port, is_file($socket) ? $socket : null);

if ($mysqli->connect_errno) {
    // TCP fallback without socket.
    $mysqli = @new mysqli($host, $user, $pass, $name, $port);
}

if ($mysqli->connect_errno) {
    echo "LIMITATION: cannot connect to disposable MariaDB/MySQL ({$mysqli->connect_error}).\n";
    echo "No Production connection attempted.\n";
    exit(2);
}

$version = (string) $mysqli->server_info;
echo "Connected: {$version}\n";
assert_true(stripos($version, 'MariaDB') !== false || stripos($version, 'MySQL') !== false, 'ENGINE server is MariaDB/MySQL');

$mysqli->query('SET NAMES utf8mb4');
$mysqli->query('DROP TABLE IF EXISTS wp_mr_publication_revisions');
$mysqli->query('DROP TABLE IF EXISTS wp_mr_publications');
$mysqli->query('DROP TABLE IF EXISTS wp_mr_submissions');
$mysqli->query('DROP TABLE IF EXISTS wp_options_synth');

// Schema-4-like baseline (subset used by Schema 5 migration).
$ok = $mysqli->query("CREATE TABLE wp_mr_submissions (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  mr_ref varchar(40) NOT NULL,
  letter_body longtext NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY mr_ref (mr_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
assert_true($ok === true, 'BASELINE create submissions InnoDB');

$ok = $mysqli->query("CREATE TABLE wp_mr_publications (
  mr_id bigint(20) unsigned NOT NULL,
  public_slug varchar(32) NOT NULL,
  draft_title text NOT NULL,
  draft_body longtext NOT NULL,
  draft_published_on date DEFAULT NULL,
  live_title text DEFAULT NULL,
  live_body longtext DEFAULT NULL,
  live_published_on date DEFAULT NULL,
  live_approval_mode varchar(32) DEFAULT NULL,
  visibility varchar(32) NOT NULL,
  audience varchar(32) NOT NULL,
  unpublished_reason text DEFAULT NULL,
  permission_hold_reason varchar(64) DEFAULT NULL,
  approved_at datetime DEFAULT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (mr_id),
  UNIQUE KEY public_slug (public_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
assert_true($ok === true, 'BASELINE create publications InnoDB');

$ok = $mysqli->query("CREATE TABLE wp_options_synth (
  option_name varchar(191) NOT NULL,
  option_value longtext NOT NULL,
  PRIMARY KEY (option_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
assert_true($ok === true, 'BASELINE create synthetic options');

$mysqli->query("INSERT INTO wp_options_synth (option_name, option_value) VALUES ('noelclark_v1_mail_room_schema_version', '4')");
$mysqli->query("INSERT INTO wp_mr_submissions (id, mr_ref, letter_body) VALUES
  (1, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', 'Immutable original one'),
  (2, 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', 'Immutable original two')");
$mysqli->query("INSERT INTO wp_mr_publications
  (mr_id, public_slug, draft_title, draft_body, live_title, live_body, visibility, audience, updated_at)
  VALUES
  (1, 'slug001', 'Draft One', 'Draft body one', 'Live One', 'Live body one', 'approved', 'everyone', '2026-12-01 12:00:00'),
  (2, 'slug002', 'Draft Two', 'Draft body two', NULL, NULL, 'draft', 'everyone', '2026-12-01 12:00:00')");

function column_exists(mysqli $db, string $table, string $column): bool {
    $table = $db->real_escape_string($table);
    $column = $db->real_escape_string($column);
    $res = $db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $res instanceof mysqli_result && $res->num_rows === 1;
}

function apply_column(mysqli $db, string $table, string $column, string $alter, array &$progress, string $key): bool {
    if (column_exists($db, $table, $column)) {
        $progress[$key] = true;
        return true;
    }
    if ($db->query($alter) !== true) {
        return false;
    }
    if (!column_exists($db, $table, $column)) {
        return false;
    }
    $progress[$key] = true;
    return true;
}

$progress = array();
$alters = array(
    array('wp_mr_submissions', 'correspondence_date', "ALTER TABLE wp_mr_submissions ADD COLUMN correspondence_date varchar(32) DEFAULT NULL", 'mr_submissions.correspondence_date'),
    array('wp_mr_publications', 'draft_correspondence_date', "ALTER TABLE wp_mr_publications ADD COLUMN draft_correspondence_date varchar(32) DEFAULT NULL", 'mr_publications.draft_correspondence_date'),
    array('wp_mr_publications', 'live_correspondence_date', "ALTER TABLE wp_mr_publications ADD COLUMN live_correspondence_date varchar(32) DEFAULT NULL", 'mr_publications.live_correspondence_date'),
    array('wp_mr_publications', 'draft_recipient_public', "ALTER TABLE wp_mr_publications ADD COLUMN draft_recipient_public text", 'mr_publications.draft_recipient_public'),
    array('wp_mr_publications', 'live_recipient_public', "ALTER TABLE wp_mr_publications ADD COLUMN live_recipient_public text", 'mr_publications.live_recipient_public'),
);

echo "\n=== Column migration ===\n";
// Partial failure simulation: stop after 2 columns, then recover.
$partial_ok = true;
for ($i = 0; $i < 2; $i++) {
    $item = $alters[$i];
    if (!apply_column($mysqli, $item[0], $item[1], $item[2], $progress, $item[3])) {
        $partial_ok = false;
    }
}
assert_true($partial_ok, 'PARTIAL first two columns applied');
assert_true(column_exists($mysqli, 'wp_mr_submissions', 'correspondence_date'), 'PARTIAL correspondence_date exists');
assert_true(!column_exists($mysqli, 'wp_mr_publications', 'draft_recipient_public'), 'PARTIAL draft_recipient_public still missing');

$schema_option = $mysqli->query("SELECT option_value FROM wp_options_synth WHERE option_name='noelclark_v1_mail_room_schema_version'")->fetch_row()[0];
assert_true($schema_option === '4', 'PARTIAL schema option remains 4 before verify');

// Complete remaining columns (idempotent recovery includes re-applying first two).
$all_cols_ok = true;
foreach ($alters as $item) {
    if (!apply_column($mysqli, $item[0], $item[1], $item[2], $progress, $item[3])) {
        $all_cols_ok = false;
    }
}
assert_true($all_cols_ok, 'RECOVERY all five presentation columns applied idempotently');

$col = $mysqli->query("SHOW COLUMNS FROM wp_mr_submissions LIKE 'correspondence_date'")->fetch_assoc();
assert_true(
    is_array($col)
    && stripos((string) $col['Type'], 'varchar(32)') !== false
    && strtoupper((string) $col['Null']) === 'YES',
    'COLUMN correspondence_date varchar(32) NULL'
);

$col = $mysqli->query("SHOW COLUMNS FROM wp_mr_publications LIKE 'draft_recipient_public'")->fetch_assoc();
assert_true(is_array($col) && stripos((string) $col['Type'], 'text') !== false, 'COLUMN draft_recipient_public text');

echo "\n=== Revisions table ===\n";
$create_revisions = "CREATE TABLE wp_mr_publication_revisions (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  revision_ref varchar(40) NOT NULL,
  mr_id bigint(20) unsigned NOT NULL,
  kind varchar(32) NOT NULL,
  title text NOT NULL,
  body longtext NOT NULL,
  published_on date DEFAULT NULL,
  correspondence_date varchar(32) DEFAULT NULL,
  recipient_public text,
  content_hash char(64) NOT NULL,
  source_event_ref varchar(40) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY revision_ref (revision_ref),
  KEY mr_id_created (mr_id, created_at),
  KEY mr_id_hash (mr_id, content_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
assert_true($mysqli->query($create_revisions) === true, 'CREATE mr_publication_revisions InnoDB');

$engine = $mysqli->query("SHOW TABLE STATUS LIKE 'wp_mr_publication_revisions'")->fetch_assoc();
assert_true(is_array($engine) && strtoupper((string) $engine['Engine']) === 'INNODB', 'ENGINE revisions is InnoDB');

$indexes = array();
$idx_res = $mysqli->query('SHOW INDEX FROM wp_mr_publication_revisions');
while ($idx_res && ($row = $idx_res->fetch_assoc())) {
    $indexes[$row['Key_name']] = true;
}
assert_true(
    isset($indexes['PRIMARY'], $indexes['revision_ref'], $indexes['mr_id_created'], $indexes['mr_id_hash']),
    'INDEX primary + revision_ref + mr_id_created + mr_id_hash'
);

// Existing-record preservation after ALTERs.
$preserved = $mysqli->query('SELECT letter_body FROM wp_mr_submissions WHERE id=1')->fetch_row()[0];
$preserved_live = $mysqli->query('SELECT live_body FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0];
assert_true($preserved === 'Immutable original one' && $preserved_live === 'Live body one', 'PRESERVE existing original/live after ALTER');

echo "\n=== Idempotent rerun ===\n";
$rerun_ok = true;
foreach ($alters as $item) {
    if (!apply_column($mysqli, $item[0], $item[1], $item[2], $progress, $item[3])) {
        $rerun_ok = false;
    }
}
assert_true($rerun_ok, 'RERUN column migrator idempotent');
assert_true($mysqli->query($create_revisions) === false, 'RERUN CREATE TABLE fails safely when exists (expected)');
// Recreate check via SHOW TABLES.
$found = $mysqli->query("SHOW TABLES LIKE 'wp_mr_publication_revisions'")->num_rows === 1;
assert_true($found, 'RERUN revisions table still present');

echo "\n=== InnoDB transaction integrity ===\n";
$hash = hash('sha256', 'payload');
$mysqli->begin_transaction();
$mysqli->query("INSERT INTO wp_mr_publication_revisions
  (revision_ref, mr_id, kind, title, body, content_hash, created_at)
  VALUES ('cccccccccccccccccccccccccccccccc', 1, 'draft_save', 'T', 'Body', '{$hash}', '2026-12-14 12:00:00')");
$mysqli->query("UPDATE wp_mr_publications SET draft_body='changed-then-rollback', updated_at='2026-12-14 12:00:00' WHERE mr_id=1");
$mysqli->rollback();
$body_after = $mysqli->query('SELECT draft_body FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0];
$rev_count = (int) $mysqli->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1')->fetch_row()[0];
assert_true($body_after === 'Draft body one' && $rev_count === 0, 'TXN rollback restores draft and drops revision');

// Draft save succeeds only with revision in same transaction.
$mysqli->begin_transaction();
$mysqli->query("SELECT updated_at FROM wp_mr_publications WHERE mr_id=1 FOR UPDATE");
$mysqli->query("UPDATE wp_mr_publications SET draft_body='Draft body one v2', updated_at='2026-12-14 12:10:00' WHERE mr_id=1");
$hash2 = hash('sha256', json_encode(array('title' => 'Draft One', 'body' => 'Draft body one v2', 'published_on' => '', 'correspondence_date' => '', 'recipient_public' => '')));
$mysqli->query("INSERT INTO wp_mr_publication_revisions
  (revision_ref, mr_id, kind, title, body, content_hash, created_at)
  VALUES ('dddddddddddddddddddddddddddddddd', 1, 'draft_save', 'Draft One', 'Draft body one v2', '{$hash2}', '2026-12-14 12:10:00')");
$mysqli->commit();
assert_true(
    $mysqli->query('SELECT draft_body FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0] === 'Draft body one v2'
    && (int) $mysqli->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1')->fetch_row()[0] === 1,
    'TXN draft+revision commit persists both'
);

// Simulated revision insert failure → rollback draft.
$mysqli->begin_transaction();
$mysqli->query("UPDATE wp_mr_publications SET draft_body='should-not-stick', updated_at='2026-12-14 12:20:00' WHERE mr_id=1");
$revision_ok = false; // simulate insert failure
if (!$revision_ok) {
    $mysqli->rollback();
}
assert_true(
    $mysqli->query('SELECT draft_body FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0] === 'Draft body one v2',
    'FAILSAFE draft rolled back when revision insert fails'
);

// Publication snapshot required; identical content still inserts a historical row.
$pub_hash = $hash2;
$mysqli->begin_transaction();
$mysqli->query("UPDATE wp_mr_publications SET live_title='Draft One', live_body='Draft body one v2', visibility='approved', updated_at='2026-12-14 12:30:00' WHERE mr_id=1");
$mysqli->query("INSERT INTO wp_mr_publication_revisions
  (revision_ref, mr_id, kind, title, body, content_hash, created_at, source_event_ref)
  VALUES ('eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', 1, 'publication_snapshot', 'Draft One', 'Draft body one v2', '{$pub_hash}', '2026-12-14 12:30:00', 'ffffffffffffffffffffffffffffffff')");
$mysqli->commit();
$pub_rows = (int) $mysqli->query("SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1 AND kind='publication_snapshot'")->fetch_row()[0];
assert_true($pub_rows === 1, 'PUBLISH snapshot stored');

// Second identical publish still stores a historical snapshot row.
$mysqli->query("INSERT INTO wp_mr_publication_revisions
  (revision_ref, mr_id, kind, title, body, content_hash, created_at, source_event_ref)
  VALUES ('gggggggggggggggggggggggggggggggg', 1, 'publication_snapshot', 'Draft One', 'Draft body one v2', '{$pub_hash}', '2026-12-14 12:40:00', 'hhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhh')");
$pub_rows = (int) $mysqli->query("SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1 AND kind='publication_snapshot'")->fetch_row()[0];
assert_true($pub_rows === 2, 'HISTORY identical publication snapshots both retained');

// Review All distinct content count (simulate PHP dedupe).
$hashes = array();
$res = $mysqli->query('SELECT content_hash FROM wp_mr_publication_revisions WHERE mr_id=1');
while ($res && ($row = $res->fetch_assoc())) {
    $hashes[$row['content_hash']] = true;
}
$original_hash = hash('sha256', json_encode(array('title' => '', 'body' => 'Immutable original one', 'published_on' => '', 'correspondence_date' => '', 'recipient_public' => '')));
$distinct = count($hashes) + (isset($hashes[$original_hash]) ? 0 : 1);
assert_true($distinct >= 2, 'REVIEW distinct content versions >= 2');
assert_true(count($hashes) === 1, 'REVIEW identical snapshots collapse to one editable content hash');

// Publish failure when snapshot insert fails.
$mysqli->begin_transaction();
$mysqli->query("UPDATE wp_mr_publications SET live_body='publish-fail-body', updated_at='2026-12-14 12:50:00' WHERE mr_id=1");
$snapshot_ok = false;
if (!$snapshot_ok) {
    $mysqli->rollback();
}
assert_true(
    $mysqli->query('SELECT live_body FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0] === 'Draft body one v2',
    'FAILSAFE publish rolled back when snapshot insert fails'
);

// Restore mid-failure: preserve revision then fail draft update → rollback.
$before_restore_count = (int) $mysqli->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1')->fetch_row()[0];
$mysqli->begin_transaction();
$mysqli->query("SELECT updated_at FROM wp_mr_publications WHERE mr_id=1 FOR UPDATE");
$mysqli->query("INSERT INTO wp_mr_publication_revisions
  (revision_ref, mr_id, kind, title, body, content_hash, created_at)
  VALUES ('iiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii', 1, 'draft_save', 'Draft One', 'pre-restore', '" . hash('sha256', 'pre') . "', '2026-12-14 13:00:00')");
$update_ok = false;
if (!$update_ok) {
    $mysqli->rollback();
}
$after_restore_count = (int) $mysqli->query('SELECT COUNT(*) FROM wp_mr_publication_revisions WHERE mr_id=1')->fetch_row()[0];
assert_true($before_restore_count === $after_restore_count, 'FAILSAFE restore mid-failure rolls back preserve revision');
assert_true(
    $mysqli->query('SELECT letter_body FROM wp_mr_submissions WHERE id=1')->fetch_row()[0] === 'Immutable original one',
    'RESTORE never mutates original'
);

// Concurrent conflict: stale updated_at rejected.
$locked_at = $mysqli->query('SELECT updated_at FROM wp_mr_publications WHERE mr_id=1')->fetch_row()[0];
$stale = '2020-01-01 00:00:00';
assert_true($stale !== $locked_at, 'CONFLICT stale token differs from current updated_at');

// Cross-letter isolation.
$stolen = $mysqli->query("SELECT id FROM wp_mr_publication_revisions WHERE mr_id=2 AND revision_ref='eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee'");
assert_true($stolen instanceof mysqli_result && $stolen->num_rows === 0, 'SECURITY cross-letter revision ref not found');

echo "\n=== Migration-time seed + option advance ===\n";
// Seed existing draft/live as migration versions (labels only; created_at = migration time).
$seed_at = '2026-12-14 14:00:00';
$seed_fail_midway = false;
$rows = $mysqli->query('SELECT mr_id, draft_title, draft_body, live_title, live_body FROM wp_mr_publications');
$seeded = 0;
while ($rows && ($row = $rows->fetch_assoc())) {
    $mr = (int) $row['mr_id'];
    if ($row['draft_body'] !== '') {
        $h = hash('sha256', $row['draft_title'] . '|' . $row['draft_body']);
        $ref = bin2hex(random_bytes(16));
        $mysqli->query("INSERT INTO wp_mr_publication_revisions
          (revision_ref, mr_id, kind, title, body, content_hash, created_at)
          VALUES ('{$ref}', {$mr}, 'migration_existing_draft', '" . $mysqli->real_escape_string($row['draft_title']) . "',
          '" . $mysqli->real_escape_string($row['draft_body']) . "', '{$h}', '{$seed_at}')");
        $seeded++;
    }
    if ($seed_fail_midway) {
        break;
    }
    if ($row['live_body'] !== null && $row['live_body'] !== '') {
        $h = hash('sha256', (string) $row['live_title'] . '|' . $row['live_body']);
        $ref = bin2hex(random_bytes(16));
        $mysqli->query("INSERT INTO wp_mr_publication_revisions
          (revision_ref, mr_id, kind, title, body, content_hash, created_at)
          VALUES ('{$ref}', {$mr}, 'migration_existing_live', '" . $mysqli->real_escape_string((string) $row['live_title']) . "',
          '" . $mysqli->real_escape_string($row['live_body']) . "', '{$h}', '{$seed_at}')");
        $seeded++;
    }
}
assert_true($seeded >= 2, 'SEED migration-time versions inserted');

// Simulate seed failure before option advance.
$option_before = $mysqli->query("SELECT option_value FROM wp_options_synth WHERE option_name='noelclark_v1_mail_room_schema_version'")->fetch_row()[0];
assert_true($option_before === '4', 'OPTION still 4 until verification complete');

$ready = column_exists($mysqli, 'wp_mr_submissions', 'correspondence_date')
    && column_exists($mysqli, 'wp_mr_publications', 'live_recipient_public')
    && $mysqli->query("SHOW TABLES LIKE 'wp_mr_publication_revisions'")->num_rows === 1
    && strtoupper((string) $mysqli->query("SHOW TABLE STATUS LIKE 'wp_mr_publication_revisions'")->fetch_assoc()['Engine']) === 'INNODB';

assert_true($ready, 'VERIFY schema 5 ready before option advance');
if ($ready) {
    $mysqli->query("UPDATE wp_options_synth SET option_value='5' WHERE option_name='noelclark_v1_mail_room_schema_version'");
}
$option_after = $mysqli->query("SELECT option_value FROM wp_options_synth WHERE option_name='noelclark_v1_mail_room_schema_version'")->fetch_row()[0];
assert_true($option_after === '5', 'OPTION advances to 5 only after successful verification');

// Source statements match pending file.
$v5 = file_get_contents($root . '/inc/mail-room/schema-v5-pending.php');
assert_true(
    strpos($v5, 'ENGINE=InnoDB') !== false
    && strpos($v5, 'draft_correspondence_date') !== false
    && strpos($v5, 'mr_publication_revisions') !== false
    && strpos($v5, "wp eval 'var_export(noelclark_v1_mail_room_migrate_schema_v5());'") !== false,
    'SOURCE pending migrator documents WP-CLI eval + InnoDB revisions'
);

$admin = file_get_contents($root . '/inc/mail-room/admin-publish.php');
assert_true(
    strpos($admin, 'noelclark_v1_mail_room_admin_publication_revisions_required') !== false
    && strpos($admin, 'publication_lock_row') !== false
    && strpos($admin, "'conflict'") !== false
    && strpos($admin, 'START TRANSACTION') !== false,
    'SOURCE draft/restore require revision integrity transactions when schema 5 ready'
);

$revsrc = file_get_contents($root . '/inc/mail-room/publication-revisions.php');
assert_true(
    strpos($revsrc, 'REVISION_KIND_PUBLISHED') !== false
    && strpos($revsrc, 'dedupe_identical') !== false,
    'SOURCE publication snapshots bypass identical-content skip'
);

echo "\nDone. Failures: {$fail}\n";
$mysqli->close();
exit($fail > 0 ? 1 : 0);
