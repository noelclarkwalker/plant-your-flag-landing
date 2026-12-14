<?php
/**
 * Mail Room Schema 5 — presentation columns + private revision storage.
 *
 * Auto-install remains at SCHEMA_VERSION 4. This file is safe to require from
 * functions.php: it does NOT hook init, does NOT call the migrator on load,
 * and does NOT advance the installed schema option until an explicitly
 * authorized runner invokes noelclark_v1_mail_room_migrate_schema_v5()
 * (Development migration, or a local synthetic test harness).
 *
 * Supported Development invocation (SSH / WP-CLI only — never a public URL):
 *   wp eval 'var_export(noelclark_v1_mail_room_migrate_schema_v5());'
 * Loading this file alone does not migrate. Owner creates the WP Engine DB
 * backup before that eval is run.
 *
 * Schema 5 is one coordinated increment (prefer single version bump):
 * 1. Five additive presentation columns (correspondence date + public recipient).
 * 2. Private mr_publication_revisions table (InnoDB).
 * 3. Optional capture of existing draft/live presentation as migration-time versions.
 *
 * Do NOT DROP columns or revision rows for ordinary rollback.
 * FUTURE MIGRATION IMPLEMENTATION PLAN: see migrate_schema_v5() + owner deliverable.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Prepared target schema version. Auto-install constant stays 4 until authorized. */
const NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION_PENDING = 5;

/** Progress option for partial Schema 5 migration recovery. */
const NOELCLARK_V1_MAIL_ROOM_SCHEMA_V5_PROGRESS_OPTION = 'noelclark_v1_mail_room_schema_v5_progress';

/**
 * Additive ALTER statements for Schema 5 presentation columns.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_schema_v5_alter_statements() {
    $submissions  = noelclark_v1_mail_room_table('mr_submissions');
    $publications = noelclark_v1_mail_room_table('mr_publications');

    return array(
        "ALTER TABLE {$submissions} ADD COLUMN correspondence_date varchar(32) DEFAULT NULL",
        "ALTER TABLE {$publications} ADD COLUMN draft_correspondence_date varchar(32) DEFAULT NULL",
        "ALTER TABLE {$publications} ADD COLUMN live_correspondence_date varchar(32) DEFAULT NULL",
        "ALTER TABLE {$publications} ADD COLUMN draft_recipient_public text",
        "ALTER TABLE {$publications} ADD COLUMN live_recipient_public text",
    );
}

/**
 * CREATE TABLE for private publication revisions (append-oriented operational history).
 *
 * @return string
 */
function noelclark_v1_mail_room_schema_v5_revisions_create_statement() {
    global $wpdb;

    $charset = $wpdb->get_charset_collate();
    $table   = noelclark_v1_mail_room_table('mr_publication_revisions');

    return "CREATE TABLE {$table} (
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
        PRIMARY KEY  (id),
        UNIQUE KEY revision_ref (revision_ref),
        KEY mr_id_created (mr_id, created_at),
        KEY mr_id_hash (mr_id, content_hash)
    ) ENGINE=InnoDB {$charset};";
}

/**
 * Stable keys for partial-migration progress tracking.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_schema_v5_column_keys() {
    return array(
        'mr_submissions.correspondence_date',
        'mr_publications.draft_correspondence_date',
        'mr_publications.live_correspondence_date',
        'mr_publications.draft_recipient_public',
        'mr_publications.live_recipient_public',
        'mr_publication_revisions.table',
    );
}

/**
 * Whether all Schema 5 presentation columns exist.
 *
 * @return bool
 */
function noelclark_v1_mail_room_schema_v5_columns_exist() {
    if (!function_exists('noelclark_v1_mail_room_table_column_exists')) {
        return false;
    }

    $required = array(
        'mr_submissions'  => array('correspondence_date'),
        'mr_publications' => array(
            'draft_correspondence_date',
            'live_correspondence_date',
            'draft_recipient_public',
            'live_recipient_public',
        ),
    );

    foreach ($required as $suffix => $columns) {
        foreach ($columns as $column) {
            if (!noelclark_v1_mail_room_table_column_exists($suffix, $column)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Whether Schema 5 is fully ready (columns + revisions table).
 *
 * @return bool
 */
function noelclark_v1_mail_room_schema_v5_ready() {
    return noelclark_v1_mail_room_schema_v5_columns_exist()
        && function_exists('noelclark_v1_mail_room_publication_revisions_ready')
        && noelclark_v1_mail_room_publication_revisions_ready();
}

/**
 * Progress map from the dedicated option.
 *
 * @return array<string, bool>
 */
function noelclark_v1_mail_room_schema_v5_progress() {
    $raw = get_option(NOELCLARK_V1_MAIL_ROOM_SCHEMA_V5_PROGRESS_OPTION, array());

    return is_array($raw) ? $raw : array();
}

/**
 * Mark one migration step complete.
 *
 * @param string $key Progress key.
 * @return void
 */
function noelclark_v1_mail_room_schema_v5_mark_progress($key) {
    $progress       = noelclark_v1_mail_room_schema_v5_progress();
    $progress[$key] = true;
    update_option(NOELCLARK_V1_MAIL_ROOM_SCHEMA_V5_PROGRESS_OPTION, $progress, false);
}

/**
 * Apply one ADD COLUMN when missing (idempotent).
 *
 * @param string $suffix Table suffix.
 * @param string $column Column name.
 * @param string $alter  Full ALTER statement.
 * @param string $key    Progress key.
 * @return array{ok: bool, skipped?: bool, code?: string}
 */
function noelclark_v1_mail_room_schema_v5_apply_column($suffix, $column, $alter, $key) {
    global $wpdb;

    if (noelclark_v1_mail_room_table_column_exists($suffix, $column)) {
        noelclark_v1_mail_room_schema_v5_mark_progress($key);

        return array(
            'ok'      => true,
            'skipped' => true,
        );
    }

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- DDL from trusted schema helper.
    $result = $wpdb->query($alter);

    if ($result === false) {
        return array(
            'ok'   => false,
            'code' => 'alter_failed',
        );
    }

    if (!noelclark_v1_mail_room_table_column_exists($suffix, $column)) {
        return array(
            'ok'   => false,
            'code' => 'column_missing',
        );
    }

    noelclark_v1_mail_room_schema_v5_mark_progress($key);

    return array('ok' => true);
}

/**
 * Capture existing draft/live presentation as migration-time revision rows.
 *
 * Does not invent historical timestamps or publication events. Labels identify
 * versions as existing at migration time. Skips empty bodies and duplicates.
 *
 * @param string $created_at Migration GMT datetime.
 * @return array{ok: bool, drafted: int, live: int, code?: string}
 */
function noelclark_v1_mail_room_schema_v5_seed_existing_revisions($created_at) {
    global $wpdb;

    if (!function_exists('noelclark_v1_mail_room_publication_revision_record')) {
        return array(
            'ok'   => false,
            'code' => 'revisions_unavailable',
            'drafted' => 0,
            'live'    => 0,
        );
    }

    $table = noelclark_v1_mail_room_table('mr_publications');
    $select = 'mr_id, draft_title, draft_body, draft_published_on, live_title, live_body, live_published_on';

    if (noelclark_v1_mail_room_schema_v5_columns_exist()) {
        $select .= ', draft_correspondence_date, live_correspondence_date, draft_recipient_public, live_recipient_public';
    }

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $rows = $wpdb->get_results("SELECT {$select} FROM {$table}", ARRAY_A);

    if (!is_array($rows)) {
        return array(
            'ok'      => false,
            'code'    => 'storage',
            'drafted' => 0,
            'live'    => 0,
        );
    }

    $drafted = 0;
    $live    = 0;

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['mr_id'])) {
            continue;
        }

        $mr_id = (int) $row['mr_id'];
        $draft = noelclark_v1_mail_room_publication_revision_payload_from_publication($row, 'draft');

        if (trim($draft['body']) !== '') {
            $recorded = noelclark_v1_mail_room_publication_revision_record(
                $mr_id,
                NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT,
                $draft,
                $created_at
            );

            if (!empty($recorded['ok']) && empty($recorded['skipped'])) {
                $drafted++;
            }
        }

        $live_payload = noelclark_v1_mail_room_publication_revision_payload_from_publication($row, 'live');

        if (trim($live_payload['body']) !== '') {
            $recorded = noelclark_v1_mail_room_publication_revision_record(
                $mr_id,
                NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_LIVE,
                $live_payload,
                $created_at
            );

            if (!empty($recorded['ok']) && empty($recorded['skipped'])) {
                $live++;
            }
        }
    }

    return array(
        'ok'      => true,
        'drafted' => $drafted,
        'live'    => $live,
    );
}

/**
 * Explicit Schema 5 migration runner (NOT hooked to init).
 *
 * Idempotent. Leaves installed schema option at 4 until verification succeeds,
 * then sets it to 5. Never drops data. Safe to re-run after partial failure.
 *
 * @param array{seed_revisions?: bool, advance_option?: bool} $args Runner options.
 * @return array{ok: bool, steps: array<int, array<string, mixed>>, code?: string}
 */
function noelclark_v1_mail_room_migrate_schema_v5($args = array()) {
    global $wpdb;

    $seed_revisions  = !isset($args['seed_revisions']) || !empty($args['seed_revisions']);
    $advance_option  = !isset($args['advance_option']) || !empty($args['advance_option']);
    $steps           = array();
    $alters          = noelclark_v1_mail_room_schema_v5_alter_statements();
    $column_plan     = array(
        array('mr_submissions', 'correspondence_date', $alters[0], 'mr_submissions.correspondence_date'),
        array('mr_publications', 'draft_correspondence_date', $alters[1], 'mr_publications.draft_correspondence_date'),
        array('mr_publications', 'live_correspondence_date', $alters[2], 'mr_publications.live_correspondence_date'),
        array('mr_publications', 'draft_recipient_public', $alters[3], 'mr_publications.draft_recipient_public'),
        array('mr_publications', 'live_recipient_public', $alters[4], 'mr_publications.live_recipient_public'),
    );

    foreach ($column_plan as $item) {
        $result  = noelclark_v1_mail_room_schema_v5_apply_column($item[0], $item[1], $item[2], $item[3]);
        $steps[] = array(
            'key'    => $item[3],
            'result' => $result,
        );

        if (empty($result['ok'])) {
            return array(
                'ok'    => false,
                'code'  => isset($result['code']) ? $result['code'] : 'column_failed',
                'steps' => $steps,
            );
        }
    }

    if (!function_exists('dbDelta')) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    }

    dbDelta(noelclark_v1_mail_room_schema_v5_revisions_create_statement());

    if (!noelclark_v1_mail_room_publication_revisions_ready()) {
        return array(
            'ok'    => false,
            'code'  => 'revisions_table',
            'steps' => $steps,
        );
    }

    noelclark_v1_mail_room_schema_v5_mark_progress('mr_publication_revisions.table');
    $steps[] = array(
        'key'    => 'mr_publication_revisions.table',
        'result' => array('ok' => true),
    );

    if ($seed_revisions) {
        $progress = noelclark_v1_mail_room_schema_v5_progress();

        if (!empty($progress['seed_existing_revisions'])) {
            $steps[] = array(
                'key'    => 'seed_existing_revisions',
                'result' => array(
                    'ok'      => true,
                    'skipped' => true,
                    'drafted' => 0,
                    'live'    => 0,
                ),
            );
        } else {
            $created = function_exists('current_time')
                ? current_time('mysql', true)
                : gmdate('Y-m-d H:i:s');
            $seed    = noelclark_v1_mail_room_schema_v5_seed_existing_revisions($created);
            $steps[] = array(
                'key'    => 'seed_existing_revisions',
                'result' => $seed,
            );

            if (empty($seed['ok'])) {
                return array(
                    'ok'    => false,
                    'code'  => 'seed_failed',
                    'steps' => $steps,
                );
            }

            noelclark_v1_mail_room_schema_v5_mark_progress('seed_existing_revisions');
        }
    }

    if (!noelclark_v1_mail_room_schema_v5_ready()) {
        return array(
            'ok'    => false,
            'code'  => 'verify_failed',
            'steps' => $steps,
        );
    }

    if ($advance_option) {
        update_option(
            NOELCLARK_V1_MAIL_ROOM_SCHEMA_OPTION,
            NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION_PENDING,
            true
        );
    }

    $steps[] = array(
        'key'    => 'complete',
        'result' => array(
            'ok'               => true,
            'schema_version'   => NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION_PENDING,
            'option_advanced'  => (bool) $advance_option,
        ),
    );

    return array(
        'ok'    => true,
        'steps' => $steps,
    );
}
