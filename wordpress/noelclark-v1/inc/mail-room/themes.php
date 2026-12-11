<?php
/**
 * Private editorial themes — vocabulary, associations, merge planning.
 *
 * Themes are private admin metadata only. They never feed public tags,
 * feeds, REST, or member archives. No AI / embeddings / external services.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var int Maximum display label length. */
const NOELCLARK_V1_MAIL_ROOM_THEME_LABEL_MAX = 120;

/**
 * Normalize a theme label for uniqueness and lookup.
 *
 * Lowercase (UTF-8 when available), trim, collapse internal whitespace.
 * Does not interpret correspondence content.
 *
 * @param mixed $raw Raw label.
 * @return string Empty when unusable.
 */
function noelclark_v1_mail_room_theme_normalize_label($raw) {
    $label = is_string($raw) ? $raw : '';
    $label = trim(preg_replace('/\s+/u', ' ', $label));

    if ($label === '') {
        return '';
    }

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($label, 'UTF-8');
    }

    return strtolower($label);
}

/**
 * Sanitize a theme display label for storage.
 *
 * @param mixed $raw Raw input.
 * @return string|null Null when invalid.
 */
function noelclark_v1_mail_room_theme_sanitize_label($raw) {
    if (!is_string($raw)) {
        return null;
    }

    $label = trim(preg_replace('/\s+/u', ' ', $raw));

    if ($label === '') {
        return null;
    }

    $length = function_exists('mb_strlen') ? mb_strlen($label) : strlen($label);

    if ($length > NOELCLARK_V1_MAIL_ROOM_THEME_LABEL_MAX) {
        return null;
    }

    if (noelclark_v1_mail_room_theme_normalize_label($label) === '') {
        return null;
    }

    return $label;
}

/**
 * Resolve the canonical theme id following soft-merge pointers.
 *
 * @param int                              $theme_id Theme id.
 * @param array<int, array<string, mixed>> $by_id    Map id => theme row with merged_into_id.
 * @param int                              $max_hops Safety limit.
 * @return array{ok: true, id: int}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_theme_resolve_canonical_id($theme_id, $by_id, $max_hops = 20) {
    $id    = (int) $theme_id;
    $seen  = array();
    $hops  = 0;

    while ($hops < $max_hops) {
        if ($id < 1 || !isset($by_id[$id]) || !is_array($by_id[$id])) {
            return array(
                'ok'   => false,
                'code' => 'theme_missing',
            );
        }

        if (isset($seen[$id])) {
            return array(
                'ok'   => false,
                'code' => 'merge_cycle',
            );
        }

        $seen[$id] = true;
        $merged    = isset($by_id[$id]['merged_into_id']) && $by_id[$id]['merged_into_id'] !== null && $by_id[$id]['merged_into_id'] !== ''
            ? (int) $by_id[$id]['merged_into_id']
            : 0;

        if ($merged < 1) {
            return array(
                'ok' => true,
                'id' => $id,
            );
        }

        $id = $merged;
        $hops++;
    }

    return array(
        'ok'   => false,
        'code' => 'merge_too_deep',
    );
}

/**
 * Plan a soft consolidation of $source_id into $target_id.
 *
 * Pure validation against an in-memory theme map. Does not write.
 *
 * @param int                              $source_id Source theme id (must be canonical).
 * @param int                              $target_id Target theme id (resolved to canonical).
 * @param array<int, array<string, mixed>> $by_id     Theme rows keyed by id.
 * @return array{ok: true, source_id: int, target_id: int}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_theme_plan_merge($source_id, $target_id, $by_id) {
    $source_id = (int) $source_id;
    $target_id = (int) $target_id;

    if ($source_id < 1 || $target_id < 1) {
        return array(
            'ok'   => false,
            'code' => 'invalid_ids',
        );
    }

    if ($source_id === $target_id) {
        return array(
            'ok'   => false,
            'code' => 'same_theme',
        );
    }

    if (!isset($by_id[$source_id]) || !isset($by_id[$target_id])) {
        return array(
            'ok'   => false,
            'code' => 'theme_missing',
        );
    }

    $source_merged = isset($by_id[$source_id]['merged_into_id']) && $by_id[$source_id]['merged_into_id'] !== null && $by_id[$source_id]['merged_into_id'] !== ''
        ? (int) $by_id[$source_id]['merged_into_id']
        : 0;

    if ($source_merged > 0) {
        return array(
            'ok'   => false,
            'code' => 'source_already_merged',
        );
    }

    $canonical = noelclark_v1_mail_room_theme_resolve_canonical_id($target_id, $by_id);

    if (empty($canonical['ok'])) {
        return array(
            'ok'   => false,
            'code' => isset($canonical['code']) ? $canonical['code'] : 'invalid_target',
        );
    }

    $target_canonical = (int) $canonical['id'];

    if ($target_canonical === $source_id) {
        return array(
            'ok'   => false,
            'code' => 'merge_cycle',
        );
    }

    // Reject if resolving source-as-if-merged-into-target would cycle.
    $probe                     = $by_id;
    $probe[$source_id]         = is_array($probe[$source_id]) ? $probe[$source_id] : array();
    $probe[$source_id]['merged_into_id'] = $target_canonical;
    $check                     = noelclark_v1_mail_room_theme_resolve_canonical_id($source_id, $probe);

    if (empty($check['ok']) || (int) $check['id'] !== $target_canonical) {
        return array(
            'ok'   => false,
            'code' => 'merge_cycle',
        );
    }

    return array(
        'ok'        => true,
        'source_id' => $source_id,
        'target_id' => $target_canonical,
    );
}

/**
 * Deduplicate association ids when moving links during merge.
 *
 * @param array<int, int> $source_mr_ids mr_ids linked to source.
 * @param array<int, int> $target_mr_ids mr_ids already linked to target.
 * @return array{move: array<int, int>, skip: array<int, int>}
 */
function noelclark_v1_mail_room_theme_merge_link_plan($source_mr_ids, $target_mr_ids) {
    $target_set = array();

    foreach ($target_mr_ids as $mr_id) {
        $target_set[(int) $mr_id] = true;
    }

    $move = array();
    $skip = array();

    foreach ($source_mr_ids as $mr_id) {
        $id = (int) $mr_id;

        if ($id < 1) {
            continue;
        }

        if (isset($target_set[$id])) {
            $skip[] = $id;
        } else {
            $move[] = $id;
            $target_set[$id] = true;
        }
    }

    return array(
        'move' => $move,
        'skip' => $skip,
    );
}

/**
 * Whether themes storage is available (feature schema installed).
 *
 * @return bool
 */
function noelclark_v1_mail_room_themes_available() {
    return function_exists('noelclark_v1_mail_room_themes_ready')
        && noelclark_v1_mail_room_themes_ready();
}

/**
 * Load all theme rows keyed by id.
 *
 * @return array{ok: true, by_id: array<int, array<string, mixed>>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_load_all_by_id() {
    global $wpdb;

    if (!noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'themes_unavailable',
        );
    }

    $table = noelclark_v1_mail_room_themes_table_names()['themes'];
    $rows  = $wpdb->get_results(
        "SELECT id, theme_ref, label, label_normalized, merged_into_id, created_at, updated_at FROM {$table}",
        ARRAY_A
    );

    if (!is_array($rows) || $wpdb->last_error !== '') {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    $by_id = array();

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['id'])) {
            continue;
        }

        $by_id[(int) $row['id']] = $row;
    }

    return array(
        'ok'    => true,
        'by_id' => $by_id,
    );
}

/**
 * List canonical (not soft-merged) themes with usage counts.
 *
 * @param string $query Optional label prefix/contains filter (normalized).
 * @param int    $limit Max rows.
 * @return array{ok: true, rows: array<int, array<string, mixed>>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_list_canonical($query = '', $limit = 200) {
    global $wpdb;

    if (!noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'themes_unavailable',
        );
    }

    $tables = noelclark_v1_mail_room_themes_table_names();
    $themes = $tables['themes'];
    $links  = $tables['links'];
    $limit  = max(1, min(500, (int) $limit));
    $needle = noelclark_v1_mail_room_theme_normalize_label($query);
    $args   = array();
    $where  = ' WHERE t.merged_into_id IS NULL ';

    if ($needle !== '') {
        $where .= ' AND t.label_normalized LIKE %s ';
        $args[] = '%' . $wpdb->esc_like($needle) . '%';
    }

    $args[] = $limit;

    $sql = "SELECT t.id, t.theme_ref, t.label, t.label_normalized, "
        . "COUNT(l.id) AS usage_count "
        . "FROM {$themes} t "
        . "LEFT JOIN {$links} l ON l.theme_id = t.id "
        . $where
        . ' GROUP BY t.id, t.theme_ref, t.label, t.label_normalized '
        . ' ORDER BY t.label_normalized ASC '
        . ' LIMIT %d';

    $prepared = $args === array($limit)
        ? $wpdb->prepare($sql, $limit)
        : $wpdb->prepare($sql, $args);

    $rows = $wpdb->get_results($prepared, ARRAY_A);

    if (!is_array($rows) || $wpdb->last_error !== '') {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    return array(
        'ok'   => true,
        'rows' => $rows,
    );
}

/**
 * Find canonical theme by normalized label, or null.
 *
 * @param string $normalized Normalized label.
 * @return array<string, mixed>|null
 */
function noelclark_v1_mail_room_themes_find_by_normalized($normalized) {
    global $wpdb;

    if ($normalized === '' || !noelclark_v1_mail_room_themes_available()) {
        return null;
    }

    $table = noelclark_v1_mail_room_themes_table_names()['themes'];
    $row   = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, theme_ref, label, label_normalized, merged_into_id FROM {$table} WHERE label_normalized = %s LIMIT 1",
            $normalized
        ),
        ARRAY_A
    );

    if (!is_array($row)) {
        return null;
    }

    $merged = isset($row['merged_into_id']) && $row['merged_into_id'] !== null && $row['merged_into_id'] !== ''
        ? (int) $row['merged_into_id']
        : 0;

    if ($merged < 1) {
        return $row;
    }

    $all = noelclark_v1_mail_room_themes_load_all_by_id();

    if (empty($all['ok'])) {
        return null;
    }

    $canonical = noelclark_v1_mail_room_theme_resolve_canonical_id((int) $row['id'], $all['by_id']);

    if (empty($canonical['ok'])) {
        return null;
    }

    return isset($all['by_id'][(int) $canonical['id']]) ? $all['by_id'][(int) $canonical['id']] : null;
}

/**
 * Find or create a canonical theme from a display label.
 *
 * @param string $raw_label Display label.
 * @return array{ok: true, theme: array<string, mixed>, created: bool}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_find_or_create($raw_label) {
    global $wpdb;

    if (!noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'themes_unavailable',
        );
    }

    $label = noelclark_v1_mail_room_theme_sanitize_label($raw_label);

    if ($label === null) {
        return array(
            'ok'   => false,
            'code' => 'invalid_label',
        );
    }

    $normalized = noelclark_v1_mail_room_theme_normalize_label($label);
    $existing   = noelclark_v1_mail_room_themes_find_by_normalized($normalized);

    if (is_array($existing)) {
        return array(
            'ok'      => true,
            'theme'   => $existing,
            'created' => false,
        );
    }

    if (!function_exists('noelclark_v1_mail_room_generate_opaque_ref')) {
        return array(
            'ok'   => false,
            'code' => 'ids_unavailable',
        );
    }

    $table = noelclark_v1_mail_room_themes_table_names()['themes'];
    $now   = current_time('mysql', true);
    $ref   = noelclark_v1_mail_room_generate_opaque_ref();

    $inserted = $wpdb->insert(
        $table,
        array(
            'theme_ref'        => $ref,
            'label'            => $label,
            'label_normalized' => $normalized,
            'created_at'       => $now,
            'updated_at'       => $now,
        ),
        array('%s', '%s', '%s', '%s', '%s')
    );

    if ($inserted === false) {
        // Race on unique normalized label: re-read.
        $existing = noelclark_v1_mail_room_themes_find_by_normalized($normalized);

        if (is_array($existing)) {
            return array(
                'ok'      => true,
                'theme'   => $existing,
                'created' => false,
            );
        }

        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    $id = (int) $wpdb->insert_id;

    return array(
        'ok'      => true,
        'created' => true,
        'theme'   => array(
            'id'               => $id,
            'theme_ref'        => $ref,
            'label'            => $label,
            'label_normalized' => $normalized,
            'merged_into_id'   => null,
        ),
    );
}

/**
 * Themes assigned to one letter (canonical only).
 *
 * @param int $mr_id Internal submission id.
 * @return array{ok: true, rows: array<int, array<string, mixed>>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_for_mr($mr_id) {
    global $wpdb;

    $mr_id = (int) $mr_id;

    if ($mr_id < 1 || !noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => $mr_id < 1 ? 'invalid_mr' : 'themes_unavailable',
        );
    }

    $tables = noelclark_v1_mail_room_themes_table_names();
    $rows   = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT t.id, t.theme_ref, t.label, t.label_normalized "
            . "FROM {$tables['links']} l "
            . "INNER JOIN {$tables['themes']} t ON t.id = l.theme_id "
            . 'WHERE l.mr_id = %d AND t.merged_into_id IS NULL '
            . 'ORDER BY t.label_normalized ASC',
            $mr_id
        ),
        ARRAY_A
    );

    if (!is_array($rows) || $wpdb->last_error !== '') {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    return array(
        'ok'   => true,
        'rows' => $rows,
    );
}

/**
 * Assign a theme to a letter (idempotent).
 *
 * @param int $mr_id    Internal submission id.
 * @param int $theme_id Theme id (resolved to canonical).
 * @return array{ok: true, status: string}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_assign($mr_id, $theme_id) {
    global $wpdb;

    $mr_id    = (int) $mr_id;
    $theme_id = (int) $theme_id;

    if ($mr_id < 1 || $theme_id < 1 || !noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'invalid_request',
        );
    }

    $all = noelclark_v1_mail_room_themes_load_all_by_id();

    if (empty($all['ok'])) {
        return $all;
    }

    $canonical = noelclark_v1_mail_room_theme_resolve_canonical_id($theme_id, $all['by_id']);

    if (empty($canonical['ok'])) {
        return array(
            'ok'   => false,
            'code' => 'theme_missing',
        );
    }

    $theme_id = (int) $canonical['id'];
    $table    = noelclark_v1_mail_room_themes_table_names()['links'];
    $now      = current_time('mysql', true);

    $existing = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM {$table} WHERE mr_id = %d AND theme_id = %d LIMIT 1",
            $mr_id,
            $theme_id
        )
    );

    if ($existing) {
        return array(
            'ok'     => true,
            'status' => 'already_assigned',
        );
    }

    $inserted = $wpdb->insert(
        $table,
        array(
            'mr_id'      => $mr_id,
            'theme_id'   => $theme_id,
            'created_at' => $now,
        ),
        array('%d', '%d', '%s')
    );

    if ($inserted === false) {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    return array(
        'ok'     => true,
        'status' => 'assigned',
    );
}

/**
 * Remove a theme assignment from a letter.
 *
 * @param int $mr_id    Internal submission id.
 * @param int $theme_id Theme id.
 * @return array{ok: true, status: string}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_unassign($mr_id, $theme_id) {
    global $wpdb;

    $mr_id    = (int) $mr_id;
    $theme_id = (int) $theme_id;

    if ($mr_id < 1 || $theme_id < 1 || !noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'invalid_request',
        );
    }

    $table   = noelclark_v1_mail_room_themes_table_names()['links'];
    $deleted = $wpdb->delete(
        $table,
        array(
            'mr_id'    => $mr_id,
            'theme_id' => $theme_id,
        ),
        array('%d', '%d')
    );

    if ($deleted === false) {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    return array(
        'ok'     => true,
        'status' => $deleted > 0 ? 'removed' : 'absent',
    );
}

/**
 * Rename a canonical theme.
 *
 * @param int    $theme_id Theme id.
 * @param string $raw_label New label.
 * @return array{ok: true, theme: array<string, mixed>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_rename($theme_id, $raw_label) {
    global $wpdb;

    $theme_id = (int) $theme_id;
    $label    = noelclark_v1_mail_room_theme_sanitize_label($raw_label);

    if ($theme_id < 1 || $label === null || !noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'invalid_request',
        );
    }

    $all = noelclark_v1_mail_room_themes_load_all_by_id();

    if (empty($all['ok']) || !isset($all['by_id'][$theme_id])) {
        return array(
            'ok'   => false,
            'code' => 'theme_missing',
        );
    }

    if (!empty($all['by_id'][$theme_id]['merged_into_id'])) {
        return array(
            'ok'   => false,
            'code' => 'theme_merged',
        );
    }

    $normalized = noelclark_v1_mail_room_theme_normalize_label($label);
    $conflict   = noelclark_v1_mail_room_themes_find_by_normalized($normalized);

    if (is_array($conflict) && (int) $conflict['id'] !== $theme_id) {
        return array(
            'ok'   => false,
            'code' => 'label_taken',
        );
    }

    $table   = noelclark_v1_mail_room_themes_table_names()['themes'];
    $updated = $wpdb->update(
        $table,
        array(
            'label'            => $label,
            'label_normalized' => $normalized,
            'updated_at'       => current_time('mysql', true),
        ),
        array('id' => $theme_id),
        array('%s', '%s', '%s'),
        array('%d')
    );

    if ($updated === false) {
        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    return array(
        'ok'    => true,
        'theme' => array(
            'id'               => $theme_id,
            'theme_ref'        => (string) $all['by_id'][$theme_id]['theme_ref'],
            'label'            => $label,
            'label_normalized' => $normalized,
            'merged_into_id'   => null,
        ),
    );
}

/**
 * Best-effort ROLLBACK for theme consolidation.
 *
 * @return void
 */
function noelclark_v1_mail_room_themes_rollback() {
    global $wpdb;

    $wpdb->query('ROLLBACK');
}

/**
 * Decide consolidation after theme rows are locked / loaded.
 *
 * Pure helper: no database writes. Supports idempotent re-consolidation when
 * the source is already soft-merged into the same canonical target.
 *
 * @param int                              $source_id Requested source id.
 * @param int                              $target_id Requested target id.
 * @param array<int, array<string, mixed>> $by_id     Theme rows keyed by id.
 * @return array{ok: true, status: string, source_id: int, target_id: int}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_theme_locked_merge_decision($source_id, $target_id, $by_id) {
    $source_id = (int) $source_id;
    $target_id = (int) $target_id;

    if ($source_id < 1 || $target_id < 1 || !isset($by_id[$source_id]) || !isset($by_id[$target_id])) {
        return array(
            'ok'   => false,
            'code' => 'theme_missing',
        );
    }

    $source_merged = isset($by_id[$source_id]['merged_into_id']) && $by_id[$source_id]['merged_into_id'] !== null && $by_id[$source_id]['merged_into_id'] !== ''
        ? (int) $by_id[$source_id]['merged_into_id']
        : 0;

    if ($source_merged > 0) {
        $source_canonical = noelclark_v1_mail_room_theme_resolve_canonical_id($source_id, $by_id);
        $target_canonical = noelclark_v1_mail_room_theme_resolve_canonical_id($target_id, $by_id);

        if (empty($source_canonical['ok']) || empty($target_canonical['ok'])) {
            return array(
                'ok'   => false,
                'code' => 'merge_cycle',
            );
        }

        if ((int) $source_canonical['id'] === (int) $target_canonical['id']) {
            return array(
                'ok'        => true,
                'status'    => 'already_consolidated',
                'source_id' => $source_id,
                'target_id' => (int) $target_canonical['id'],
            );
        }

        return array(
            'ok'   => false,
            'code' => 'source_already_merged',
        );
    }

    $plan = noelclark_v1_mail_room_theme_plan_merge($source_id, $target_id, $by_id);

    if (empty($plan['ok'])) {
        return $plan;
    }

    return array(
        'ok'        => true,
        'status'    => 'proceed',
        'source_id' => (int) $plan['source_id'],
        'target_id' => (int) $plan['target_id'],
    );
}

/**
 * Apply consolidation write steps through injectable callbacks.
 *
 * Used by the transactional consolidator and offline failure simulation.
 * Callers must ROLLBACK when ok is false; this helper never marks merged
 * after an earlier step fails.
 *
 * @param array<int, int> $move_mr_ids mr_ids to add on the target.
 * @param callable        $insert_link function(int $mr_id): true|false|'duplicate'
 * @param callable        $delete_source_links function(): bool
 * @param callable        $mark_merged function(): bool
 * @return array{ok: true, moved: int, skipped_duplicates: int}|array{ok: false, code: string, phase: string}
 */
function noelclark_v1_mail_room_theme_apply_consolidation_writes($move_mr_ids, $insert_link, $delete_source_links, $mark_merged) {
    $moved   = 0;
    $skipped = 0;

    foreach ($move_mr_ids as $mr_id) {
        $result = call_user_func($insert_link, (int) $mr_id);

        if ($result === false) {
            return array(
                'ok'    => false,
                'code'  => 'storage_error',
                'phase' => 'insert',
            );
        }

        if ($result === 'duplicate') {
            $skipped++;
            continue;
        }

        $moved++;
    }

    if (!call_user_func($delete_source_links)) {
        return array(
            'ok'    => false,
            'code'  => 'storage_error',
            'phase' => 'delete',
        );
    }

    if (!call_user_func($mark_merged)) {
        return array(
            'ok'    => false,
            'code'  => 'storage_error',
            'phase' => 'mark',
        );
    }

    return array(
        'ok'                 => true,
        'moved'              => $moved,
        'skipped_duplicates' => $skipped,
    );
}

/**
 * Soft-consolidate source theme into target.
 *
 * Atomic on InnoDB: START TRANSACTION, row locks, validate, move links,
 * delete source links, mark merged, COMMIT. Any write failure ROLLBACKs so
 * associations are not silently lost and the source is not half-merged.
 *
 * @param int $source_id Source theme id.
 * @param int $target_id Target theme id.
 * @return array{ok: true, target_id: int, moved: int, skipped: int, status?: string}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_themes_consolidate($source_id, $target_id) {
    global $wpdb;

    if (!noelclark_v1_mail_room_themes_available()) {
        return array(
            'ok'   => false,
            'code' => 'themes_unavailable',
        );
    }

    $source_id = (int) $source_id;
    $target_id = (int) $target_id;

    if ($source_id < 1 || $target_id < 1) {
        return array(
            'ok'   => false,
            'code' => 'invalid_ids',
        );
    }

    $tables = noelclark_v1_mail_room_themes_table_names();
    $links  = $tables['links'];
    $themes = $tables['themes'];

    $started = $wpdb->query('START TRANSACTION');

    if ($started === false) {
        return array(
            'ok'   => false,
            'code' => 'transaction_start_failed',
        );
    }

    // Lock the vocabulary (V1 sets are small) so merge pointers and labels stay stable.
    $locked_rows = $wpdb->get_results(
        "SELECT id, theme_ref, label, label_normalized, merged_into_id FROM {$themes} FOR UPDATE",
        ARRAY_A
    );

    if (!is_array($locked_rows) || $wpdb->last_error !== '') {
        noelclark_v1_mail_room_themes_rollback();

        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    $by_id = array();

    foreach ($locked_rows as $row) {
        if (!is_array($row) || !isset($row['id'])) {
            continue;
        }

        $by_id[(int) $row['id']] = $row;
    }

    $decision = noelclark_v1_mail_room_theme_locked_merge_decision($source_id, $target_id, $by_id);

    if (empty($decision['ok'])) {
        noelclark_v1_mail_room_themes_rollback();

        return $decision;
    }

    if ($decision['status'] === 'already_consolidated') {
        $committed = $wpdb->query('COMMIT');

        if ($committed === false) {
            noelclark_v1_mail_room_themes_rollback();

            return array(
                'ok'   => false,
                'code' => 'commit_failed',
            );
        }

        return array(
            'ok'        => true,
            'status'    => 'already_consolidated',
            'target_id' => (int) $decision['target_id'],
            'moved'     => 0,
            'skipped'   => 0,
        );
    }

    $source_id = (int) $decision['source_id'];
    $target_id = (int) $decision['target_id'];

    $source_mrs = $wpdb->get_col(
        $wpdb->prepare("SELECT mr_id FROM {$links} WHERE theme_id = %d FOR UPDATE", $source_id)
    );
    $target_mrs = $wpdb->get_col(
        $wpdb->prepare("SELECT mr_id FROM {$links} WHERE theme_id = %d FOR UPDATE", $target_id)
    );

    if (!is_array($source_mrs) || !is_array($target_mrs) || $wpdb->last_error !== '') {
        noelclark_v1_mail_room_themes_rollback();

        return array(
            'ok'   => false,
            'code' => 'storage_error',
        );
    }

    $link_plan = noelclark_v1_mail_room_theme_merge_link_plan($source_mrs, $target_mrs);
    $now       = current_time('mysql', true);

    $writes = noelclark_v1_mail_room_theme_apply_consolidation_writes(
        $link_plan['move'],
        static function ($mr_id) use ($wpdb, $links, $target_id, $now) {
            $inserted = $wpdb->insert(
                $links,
                array(
                    'mr_id'      => (int) $mr_id,
                    'theme_id'   => $target_id,
                    'created_at' => $now,
                ),
                array('%d', '%d', '%s')
            );

            if ($inserted !== false) {
                return true;
            }

            if (function_exists('noelclark_v1_mail_room_is_duplicate_key_error')
                && noelclark_v1_mail_room_is_duplicate_key_error((string) $wpdb->last_error)
            ) {
                return 'duplicate';
            }

            return false;
        },
        static function () use ($wpdb, $links, $source_id) {
            $deleted = $wpdb->delete($links, array('theme_id' => $source_id), array('%d'));

            return $deleted !== false;
        },
        static function () use ($wpdb, $themes, $source_id, $target_id, $now) {
            // Only mark when still unmerged; prevents racing a second consolidator.
            $updated = $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$themes} SET merged_into_id = %d, updated_at = %s "
                    . 'WHERE id = %d AND merged_into_id IS NULL',
                    $target_id,
                    $now,
                    $source_id
                )
            );

            return $updated !== false && (int) $updated === 1;
        }
    );

    if (empty($writes['ok'])) {
        noelclark_v1_mail_room_themes_rollback();

        return array(
            'ok'   => false,
            'code' => isset($writes['code']) ? (string) $writes['code'] : 'storage_error',
        );
    }

    $committed = $wpdb->query('COMMIT');

    if ($committed === false) {
        noelclark_v1_mail_room_themes_rollback();

        return array(
            'ok'   => false,
            'code' => 'commit_failed',
        );
    }

    return array(
        'ok'        => true,
        'status'    => 'consolidated',
        'target_id' => $target_id,
        'moved'     => (int) $writes['moved'],
        'skipped'   => count($link_plan['skip']) + (int) $writes['skipped_duplicates'],
    );
}

/**
 * Look up internal mr_id from opaque mr_ref.
 *
 * @param string $mr_ref Opaque reference.
 * @return int 0 when missing.
 */
function noelclark_v1_mail_room_themes_mr_id_from_ref($mr_ref) {
    global $wpdb;

    $mr_ref = is_string($mr_ref) ? trim($mr_ref) : '';

    if ($mr_ref === '') {
        return 0;
    }

    $table = noelclark_v1_mail_room_table('mr_submissions');
    $id    = $wpdb->get_var(
        $wpdb->prepare("SELECT id FROM {$table} WHERE mr_ref = %s LIMIT 1", $mr_ref)
    );

    return $id ? (int) $id : 0;
}
