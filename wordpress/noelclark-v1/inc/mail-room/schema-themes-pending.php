<?php
/**
 * Prepared Mail Room private themes schema — NOT wired to auto-install.
 *
 * Feature-scoped additive tables for private editorial themes.
 * Independent of NOELCLARK_V1_MAIL_ROOM_SCHEMA_VERSION (remains 4).
 * Does NOT advance, skip, or complete the pending schema-v5 migration.
 *
 * Intended migration sequence when separately authorized:
 *   1. Schema 4 baseline (current).
 *   2. Optional: install themes tables via the runner below (feature option).
 *   3. Schema 5: recipient/date publication columns (schema-v5-pending.php).
 *   4. Later: any further main-schema advances as separately authorized.
 *
 * Do NOT require auto-execution from init. Do NOT bump SCHEMA_VERSION to 6
 * for this feature. Deploying theme files alone must not create these tables
 * until an authorized runner is invoked on Development.
 *
 * Invoke only after explicit Development authorization, with WP loaded, e.g.:
 *   wp eval 'var_export(noelclark_v1_mail_room_themes_install_schema());'
 * Loading this file alone does not create tables.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var int Feature schema version for private themes tables. */
const NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION = 1;

/** @var string wp_options key for installed themes feature schema. */
const NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION = 'noelclark_v1_mail_room_themes_schema_version';

/**
 * Prefixed themes table names.
 *
 * @return array{themes: string, links: string}
 */
function noelclark_v1_mail_room_themes_table_names() {
    return array(
        'themes' => noelclark_v1_mail_room_table('mr_themes'),
        'links'  => noelclark_v1_mail_room_table('mr_theme_links'),
    );
}

/**
 * Required index Key_name values per themes table role.
 *
 * @return array{themes: string[], links: string[]}
 */
function noelclark_v1_mail_room_themes_required_indexes() {
    return array(
        'themes' => array('PRIMARY', 'theme_ref', 'label_normalized', 'merged_into_id'),
        'links'  => array('PRIMARY', 'mr_theme', 'theme_id', 'mr_id'),
    );
}

/**
 * Whether installer verification gates are all satisfied (pure helper).
 *
 * Used by the installer and offline checks. Does not touch the database.
 *
 * @param bool $tables_ok  Both tables exist.
 * @param bool $indexes_ok Required indexes present.
 * @param bool $engines_ok Both tables use InnoDB (transactional).
 * @return bool
 */
function noelclark_v1_mail_room_themes_install_verification_ok($tables_ok, $indexes_ok, $engines_ok) {
    return (bool) $tables_ok && (bool) $indexes_ok && (bool) $engines_ok;
}

/**
 * CREATE TABLE statements for private themes (dbDelta-compatible).
 *
 * ENGINE=InnoDB is required so consolidation can use transactions/rollback.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_themes_schema_statements() {
    global $wpdb;

    $charset = $wpdb->get_charset_collate();
    $tables  = noelclark_v1_mail_room_themes_table_names();
    $themes  = $tables['themes'];
    $links   = $tables['links'];

    return array(
        // OPERATIONAL vocabulary. Soft-merged rows keep merged_into_id set.
        "CREATE TABLE {$themes} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            theme_ref varchar(40) NOT NULL,
            label varchar(120) NOT NULL,
            label_normalized varchar(120) NOT NULL,
            merged_into_id bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY theme_ref (theme_ref),
            UNIQUE KEY label_normalized (label_normalized),
            KEY merged_into_id (merged_into_id)
        ) ENGINE=InnoDB {$charset};",

        // OPERATIONAL many-to-many. mr_id is nc_mr_submissions.id.
        "CREATE TABLE {$links} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            mr_id bigint(20) unsigned NOT NULL,
            theme_id bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY mr_theme (mr_id, theme_id),
            KEY theme_id (theme_id),
            KEY mr_id (mr_id)
        ) ENGINE=InnoDB {$charset};",
    );
}

/**
 * Whether both themes tables exist.
 *
 * @return bool
 */
function noelclark_v1_mail_room_themes_tables_exist() {
    global $wpdb;

    foreach (noelclark_v1_mail_room_themes_table_names() as $table) {
        $found = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))
        );

        if ($found !== $table) {
            return false;
        }
    }

    return true;
}

/**
 * Whether both themes tables use InnoDB.
 *
 * @return bool
 */
function noelclark_v1_mail_room_themes_engines_are_innodb() {
    global $wpdb;

    foreach (noelclark_v1_mail_room_themes_table_names() as $table) {
        $engine = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT ENGINE FROM information_schema.TABLES '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s LIMIT 1',
                $table
            )
        );

        if (!is_string($engine) || strtoupper($engine) !== 'INNODB') {
            return false;
        }
    }

    return true;
}

/**
 * Whether required indexes exist on both themes tables.
 *
 * @return bool
 */
function noelclark_v1_mail_room_themes_indexes_exist() {
    global $wpdb;

    $tables  = noelclark_v1_mail_room_themes_table_names();
    $needed  = noelclark_v1_mail_room_themes_required_indexes();

    foreach ($needed as $role => $keys) {
        $table = $tables[$role];
        // Table name comes from the trusted prefix helper, not request input.
        $rows = $wpdb->get_results("SHOW INDEX FROM {$table}", ARRAY_A);

        if (!is_array($rows) || $wpdb->last_error !== '') {
            return false;
        }

        $found = array();

        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['Key_name'])) {
                continue;
            }

            $found[(string) $row['Key_name']] = true;
        }

        foreach ($keys as $key_name) {
            if (!isset($found[$key_name])) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Full storage verification after create/alter (tables + indexes + InnoDB).
 *
 * @return array{ok: true}|array{ok: false, code: string, tables: bool, indexes: bool, engines: bool}
 */
function noelclark_v1_mail_room_themes_verify_storage() {
    $tables_ok  = noelclark_v1_mail_room_themes_tables_exist();
    $indexes_ok = $tables_ok ? noelclark_v1_mail_room_themes_indexes_exist() : false;
    $engines_ok = $tables_ok ? noelclark_v1_mail_room_themes_engines_are_innodb() : false;

    if (noelclark_v1_mail_room_themes_install_verification_ok($tables_ok, $indexes_ok, $engines_ok)) {
        return array('ok' => true);
    }

    $code = 'incomplete_install';

    if (!$tables_ok) {
        $code = 'tables_missing';
    } elseif (!$indexes_ok) {
        $code = 'indexes_missing';
    } elseif (!$engines_ok) {
        $code = 'engine_not_innodb';
    }

    return array(
        'ok'      => false,
        'code'    => $code,
        'tables'  => $tables_ok,
        'indexes' => $indexes_ok,
        'engines' => $engines_ok,
    );
}

/**
 * Installed themes feature schema version, or 0.
 *
 * @return int
 */
function noelclark_v1_mail_room_themes_installed_schema_version() {
    return (int) get_option(NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION, 0);
}

/**
 * Whether themes storage is ready for admin use.
 *
 * Requires the feature option and a verified complete install. Partial table
 * creation without a recorded version does not count as ready.
 *
 * @return bool
 */
function noelclark_v1_mail_room_themes_ready() {
    if (noelclark_v1_mail_room_themes_installed_schema_version() < NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION) {
        return false;
    }

    $verified = noelclark_v1_mail_room_themes_verify_storage();

    return !empty($verified['ok']);
}

/**
 * Idempotent installer for themes tables. Does not touch main SCHEMA_VERSION.
 *
 * Records the feature schema version only after tables, indexes, and InnoDB
 * engines are verified. Incomplete installs leave the option unset/unchanged.
 *
 * @return array{ok: true, status: string, version: int}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_install_schema() {
    if (!function_exists('noelclark_v1_mail_room_table')) {
        return array(
            'ok'   => false,
            'code' => 'mail_room_schema_missing',
        );
    }

    $installed = noelclark_v1_mail_room_themes_installed_schema_version();
    $verified  = noelclark_v1_mail_room_themes_verify_storage();

    if ($installed >= NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION && !empty($verified['ok'])) {
        return array(
            'ok'      => true,
            'status'  => 'already_present',
            'version' => $installed,
        );
    }

    if (!function_exists('dbDelta')) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    }

    foreach (noelclark_v1_mail_room_themes_schema_statements() as $sql) {
        dbDelta($sql);
    }

    $verified = noelclark_v1_mail_room_themes_verify_storage();

    if (empty($verified['ok'])) {
        return array(
            'ok'   => false,
            'code' => isset($verified['code']) ? (string) $verified['code'] : 'incomplete_install',
        );
    }

    update_option(
        NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_OPTION,
        NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION,
        true
    );

    // Confirm the option landed; do not claim success if the write failed.
    if (noelclark_v1_mail_room_themes_installed_schema_version() < NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION) {
        return array(
            'ok'   => false,
            'code' => 'option_write_failed',
        );
    }

    return array(
        'ok'      => true,
        'status'  => $installed > 0 ? 'upgraded' : 'installed',
        'version' => NOELCLARK_V1_MAIL_ROOM_THEMES_SCHEMA_VERSION,
    );
}

// Not auto-executed. Call noelclark_v1_mail_room_themes_install_schema()
// only under explicit Development authorization.
