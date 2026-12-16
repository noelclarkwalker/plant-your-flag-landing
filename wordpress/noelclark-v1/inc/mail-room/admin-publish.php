<?php
/**
 * Mail Room public-version controls on the private letter page.
 *
 * Draft, approval, and unpublish write nc_mr_publications and append history.
 * They do not write the original submission. The preview is this admin screen.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A real calendar date, or an empty string. Invalid input is null.
 *
 * @param string $raw Posted date.
 * @return string|null
 */
function noelclark_v1_mail_room_admin_publication_date($raw) {
    $raw = trim((string) $raw);

    if ($raw === '') {
        return '';
    }

    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $parts)) {
        return null;
    }

    if (!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        return null;
    }

    return $raw;
}

/**
 * Owner-facing publication action for the current public availability.
 *
 * @param string $visibility Stored publication visibility.
 * @return array{label: string, confirm: string, success: string}
 */
function noelclark_v1_mail_room_admin_publication_owner_action($visibility) {
    $visibility = trim((string) $visibility);

    if ($visibility === 'approved') {
        return array(
            'label'   => 'Publish Changes',
            'confirm' => 'Confirm publish changes',
            'success' => 'changes_published',
        );
    }

    if ($visibility === 'unpublished') {
        return array(
            'label'   => 'Republish',
            'confirm' => 'Confirm republish',
            'success' => 'republished',
        );
    }

    return array(
        'label'   => 'Publish',
        'confirm' => 'Confirm publish',
        'success' => 'approved',
    );
}

/**
 * Whether pending schema v5 publication presentation columns exist.
 *
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_v5_columns_ready() {
    return function_exists('noelclark_v1_mail_room_table_column_exists')
        && noelclark_v1_mail_room_table_column_exists('mr_publications', 'draft_correspondence_date')
        && noelclark_v1_mail_room_table_column_exists('mr_publications', 'live_correspondence_date')
        && noelclark_v1_mail_room_table_column_exists('mr_publications', 'draft_recipient_public')
        && noelclark_v1_mail_room_table_column_exists('mr_publications', 'live_recipient_public');
}

/**
 * Working Mail Room destination for administrators (not a verified deep letter URL).
 *
 * @param string $public_slug Opaque slug.
 * @return array{label: string, path: string, letter_hint: string}
 */
function noelclark_v1_mail_room_admin_publication_destination($public_slug) {
    $slug = trim((string) $public_slug);
    $path = '/mail-room/';

    if (function_exists('home_url')) {
        $parsed = wp_parse_url(home_url('/mail-room/'), PHP_URL_PATH);
        if (is_string($parsed) && $parsed !== '') {
            $path = $parsed;
        }
    }

    return array(
        'label'       => 'Public Mail Room',
        'path'        => $path,
        'letter_hint' => $slug !== '' ? ($path . '?letter=' . rawurlencode($slug)) : '',
    );
}

/**
 * Publication row for one letter, plus the original text for the copy action.
 *
 * @param string $mr_ref Normalized reference.
 * @return array{ok: true, mr_id: int, letter_body: string, state: array<string, mixed>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_admin_publication_load($mr_ref) {
    if (!function_exists('noelclark_v1_mail_room_admin_can_read') || !noelclark_v1_mail_room_admin_can_read()) {
        return array(
            'ok'   => false,
            'code' => 'forbidden',
        );
    }

    if (function_exists('noelclark_v1_mail_room_publication_row_load')) {
        return noelclark_v1_mail_room_publication_row_load($mr_ref);
    }

    return array(
        'ok'   => false,
        'code' => 'storage',
    );
}

/**
 * Current letter view, including the same permission attachments as the letter page.
 *
 * `effective` is the authoritative public-exposure permission (matches public feed).
 * Letter-view mode may still describe administrative messaging (e.g. open credit
 * request copy) without authorizing publication or continued public exposure.
 *
 * @param string $mr_ref Normalized reference.
 * @return array{ok: true, view: array<string, mixed>, row: array<string, mixed>, events: array<int, array<string, mixed>>, effective: array{mode: string, credit: string}}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_admin_publication_current_view($mr_ref) {
    $loaded = noelclark_v1_mail_room_admin_load_submission($mr_ref);

    if (empty($loaded['ok']) || !isset($loaded['row']) || !is_array($loaded['row'])) {
        return array(
            'ok'   => false,
            'code' => isset($loaded['code']) ? (string) $loaded['code'] : 'storage',
        );
    }

    $row       = $loaded['row'];
    $responses = noelclark_v1_mail_room_admin_load_questionnaire_responses($mr_ref);
    $events    = noelclark_v1_mail_room_admin_load_events($mr_ref);
    $event_rows = array();

    if (empty($events['ok']) || !isset($events['rows']) || !is_array($events['rows'])) {
        $row['permission_events_unconfirmed'] = true;
    } else {
        $event_rows = $events['rows'];
        $row['pending_permission_request'] = noelclark_v1_mail_room_permission_open_requested(
            noelclark_v1_mail_room_admin_permission_event_list($event_rows)
        );
        $row['author_request_hold'] = noelclark_v1_mail_room_admin_author_hold_for_row($event_rows, $row);
        $row['author_credit_broadening_valid'] = noelclark_v1_mail_room_admin_author_broadening_valid($event_rows, $row);
        $row['author_withdrawal_standing'] = noelclark_v1_mail_room_admin_author_withdrawal_standing($event_rows, $row);
    }

    if (empty($responses['ok'])) {
        $responses = array(
            'ok'   => true,
            'rows' => array(),
        );
    }

    $effective = function_exists('noelclark_v1_mail_room_public_effective_permission')
        ? noelclark_v1_mail_room_public_effective_permission($row, $event_rows)
        : array('mode' => 'no', 'credit' => '');

    return array(
        'ok'        => true,
        'view'      => noelclark_v1_mail_room_admin_letter_view($row, $responses),
        'row'       => $row,
        'events'    => $event_rows,
        'effective' => $effective,
    );
}

/**
 * @param string $date Validated date or empty.
 * @return string NULL or a prepare placeholder.
 */
function noelclark_v1_mail_room_admin_publication_date_sql($date) {
    return $date === '' ? 'NULL' : '%s';
}

/**
 * Insert the first publication row. The identifier is generated once.
 *
 * @param int                  $mr_id Internal letter id.
 * @param array<string, mixed> $state Publication state. Its slug is replaced.
 * @param string               $now   GMT timestamp.
 * @return array{ok: true, state: array<string, mixed>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_admin_publication_insert($mr_id, $state, $now) {
    global $wpdb;

    $table = noelclark_v1_mail_room_table('mr_publications');
    $draft_date = noelclark_v1_mail_room_publication_text($state['draft_published_on']);
    $live_date  = noelclark_v1_mail_room_publication_text($state['live_published_on']);

    for ($attempt = 0; $attempt < NOELCLARK_V1_MAIL_ROOM_REF_INSERT_ATTEMPTS; $attempt++) {
        $slug = noelclark_v1_mail_room_publication_new_slug('');

        if ($slug === '') {
            return array(
                'ok'   => false,
                'code' => 'storage',
            );
        }

        $date_sql = array();
        $values   = array(
            (int) $mr_id,
            $slug,
            (string) $state['draft_title'],
            (string) $state['draft_body'],
        );

        if ($draft_date === '') {
            $date_sql[] = 'NULL';
        } else {
            $date_sql[] = '%s';
            $values[]   = $draft_date;
        }

        $values[] = (string) $state['live_title'];
        $values[] = (string) $state['live_body'];

        if ($live_date === '') {
            $date_sql[] = 'NULL';
        } else {
            $date_sql[] = '%s';
            $values[]   = $live_date;
        }

        $values[] = (string) $state['live_approval_mode'];
        $values[] = (string) $state['visibility'];
        $values[] = 'everyone';
        $values[] = (string) $state['unpublished_reason'];
        $values[] = (string) $state['permission_hold_reason'];
        $values[] = $now;
        $wpdb->last_error = '';
        $inserted = $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table} (mr_id, public_slug, draft_title, draft_body, draft_published_on, "
                . 'live_title, live_body, live_published_on, live_approval_mode, visibility, audience, '
                . 'unpublished_reason, permission_hold_reason, updated_at) VALUES ('
                . '%d, %s, %s, %s, ' . $date_sql[0] . ', %s, %s, ' . $date_sql[1]
                . ', %s, %s, %s, %s, %s, %s)',
                ...$values
            )
        );

        if ($inserted !== false) {
            $state['public_slug'] = $slug;
            $state['audience']    = 'everyone';

            return array(
                'ok'    => true,
                'state' => $state,
            );
        }

        if (!noelclark_v1_mail_room_is_duplicate_key_error((string) $wpdb->last_error)) {
            if (function_exists('noelclark_v1_mail_room_admin_log')) {
                noelclark_v1_mail_room_admin_log('publication_write_error');
            } else {
                error_log('mail_room_publication publication_write_error');
            }

            return array(
                'ok'   => false,
                'code' => 'storage',
            );
        }
    }

    if (function_exists('noelclark_v1_mail_room_admin_log')) {
        noelclark_v1_mail_room_admin_log('publication_write_error');
    } else {
        error_log('mail_room_publication publication_write_error');
    }

    return array(
        'ok'   => false,
        'code' => 'storage',
    );
}

/**
 * Save draft columns only.
 *
 * @param int                  $mr_id Internal letter id.
 * @param array<string, mixed> $state Publication state with a slug.
 * @param string               $now   GMT timestamp.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_update_draft($mr_id, $state, $now) {
    global $wpdb;

    $table = noelclark_v1_mail_room_table('mr_publications');
    $date  = noelclark_v1_mail_room_publication_text($state['draft_published_on']);
    $sql   = "UPDATE {$table} SET draft_title = %s, draft_body = %s, draft_published_on = "
        . noelclark_v1_mail_room_admin_publication_date_sql($date);
    $values = array(
        (string) $state['draft_title'],
        (string) $state['draft_body'],
    );

    if ($date !== '') {
        $values[] = $date;
    }

    if (noelclark_v1_mail_room_admin_publication_v5_columns_ready()) {
        $cdate = noelclark_v1_mail_room_publication_text(
            isset($state['draft_correspondence_date']) ? $state['draft_correspondence_date'] : ''
        );
        $sql .= ', draft_correspondence_date = ' . ($cdate === '' ? 'NULL' : '%s');
        if ($cdate !== '') {
            $values[] = $cdate;
        }
        $sql .= ', draft_recipient_public = %s';
        $values[] = noelclark_v1_mail_room_publication_string(
            isset($state['draft_recipient_public']) ? $state['draft_recipient_public'] : ''
        );
    }

    $sql .= ', audience = %s, updated_at = %s WHERE mr_id = %d';
    $values[] = 'everyone';
    $values[] = $now;
    $values[] = (int) $mr_id;
    $updated  = $wpdb->query($wpdb->prepare($sql, ...$values));

    return $updated !== false && $wpdb->last_error === '';
}

/**
 * Store the approved copy. Draft columns match that approved copy.
 *
 * @param int                  $mr_id Internal letter id.
 * @param array<string, mixed> $state Approved state.
 * @param string               $now   GMT timestamp.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_update_approval($mr_id, $state, $now) {
    global $wpdb;

    $table = noelclark_v1_mail_room_table('mr_publications');
    $date  = noelclark_v1_mail_room_publication_text($state['live_published_on']);
    $sql   = "UPDATE {$table} SET draft_title = %s, draft_body = %s, draft_published_on = "
        . noelclark_v1_mail_room_admin_publication_date_sql($date);
    $values = array(
        (string) $state['draft_title'],
        (string) $state['draft_body'],
    );

    if ($date !== '') {
        $values[] = $date;
    }

    $sql .= ', live_title = %s, live_body = %s, live_published_on = '
        . noelclark_v1_mail_room_admin_publication_date_sql($date);
    $values[] = (string) $state['live_title'];
    $values[] = (string) $state['live_body'];

    if ($date !== '') {
        $values[] = $date;
    }

    if (noelclark_v1_mail_room_admin_publication_v5_columns_ready()) {
        $cdate = noelclark_v1_mail_room_publication_text(
            isset($state['live_correspondence_date']) ? $state['live_correspondence_date'] : ''
        );
        $recipient = noelclark_v1_mail_room_publication_string(
            isset($state['live_recipient_public']) ? $state['live_recipient_public'] : ''
        );
        $sql .= ', draft_correspondence_date = ' . ($cdate === '' ? 'NULL' : '%s');
        if ($cdate !== '') {
            $values[] = $cdate;
        }
        $sql .= ', live_correspondence_date = ' . ($cdate === '' ? 'NULL' : '%s');
        if ($cdate !== '') {
            $values[] = $cdate;
        }
        $sql .= ', draft_recipient_public = %s, live_recipient_public = %s';
        $values[] = $recipient;
        $values[] = $recipient;
    }

    $sql .= ', live_approval_mode = %s, visibility = %s, audience = %s, unpublished_reason = %s, '
        . 'permission_hold_reason = %s, approved_at = %s, updated_at = %s WHERE mr_id = %d';
    $values[] = (string) $state['live_approval_mode'];
    $values[] = (string) $state['visibility'];
    $values[] = 'everyone';
    $values[] = '';
    $values[] = '';
    $values[] = $now;
    $values[] = $now;
    $values[] = (int) $mr_id;
    $updated  = $wpdb->query($wpdb->prepare($sql, ...$values));

    return $updated !== false && $wpdb->last_error === '';
}

/**
 * Record unpublish without changing the approved text.
 *
 * @param int    $mr_id  Internal letter id.
 * @param string $reason Why it was unpublished.
 * @param string $now    GMT timestamp.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_update_unpublish($mr_id, $reason, $now) {
    global $wpdb;

    $table   = noelclark_v1_mail_room_table('mr_publications');
    $updated = $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET visibility = %s, unpublished_reason = %s, audience = %s, updated_at = %s WHERE mr_id = %d",
            'unpublished',
            $reason,
            'everyone',
            $now,
            (int) $mr_id
        )
    );

    return $updated !== false && $wpdb->last_error === '';
}

/**
 * @param int                  $mr_id   Internal letter id.
 * @param string               $type    Event type.
 * @param array<string, mixed> $payload Event payload.
 * @param string               $now     GMT timestamp.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_insert_history($mr_id, $type, $payload, $now) {
    $json = wp_json_encode($payload);

    if (!is_string($json) || $json === '') {
        return false;
    }

    $event_id = noelclark_v1_mail_room_insert_with_opaque_ref(
        noelclark_v1_mail_room_table('mr_events'),
        array(
            'mr_id'        => (int) $mr_id,
            'event_type'   => $type,
            'payload_json' => $json,
            'created_at'   => $now,
        ),
        'event_ref',
        array('%d', '%s', '%s', '%s')
    );

    return $event_id !== false && (int) $event_id >= 1;
}

/**
 * Set editorial status to Published inside an open publication transaction (§15–§16).
 *
 * Caller owns START TRANSACTION / COMMIT / ROLLBACK. Does not change publication
 * visibility. Refuses unexpected from/to pairs.
 *
 * @param int    $mr_id Internal letter id.
 * @param string $from  Prior editorial status (publishable under §16).
 * @param string $to    Next editorial status (must be published).
 * @param string $now   GMT timestamp.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_set_editorial_published($mr_id, $from, $to, $now) {
    global $wpdb;

    $from = trim((string) $from);
    $to   = trim((string) $to);

    $allowed_from = array('new', 'reviewed', 'selected', 'not_selected');

    if ($to !== 'published' || !in_array($from, $allowed_from, true)) {
        return false;
    }

    if (!noelclark_v1_mail_room_editorial_transition_allowed($from, $to)) {
        return false;
    }

    $state  = noelclark_v1_mail_room_table('mr_state');
    $events = noelclark_v1_mail_room_table('mr_events');
    $updated = $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$state} SET editorial_status = %s, updated_at = %s "
            . 'WHERE mr_id = %d AND editorial_status = %s',
            $to,
            $now,
            (int) $mr_id,
            $from
        )
    );

    if ($updated === false || $wpdb->last_error !== '' || (int) $updated < 1) {
        return false;
    }

    $payload = wp_json_encode(
        array(
            'from' => $from,
            'to'   => $to,
        )
    );

    if (!is_string($payload) || $payload === '') {
        return false;
    }

    $event_id = noelclark_v1_mail_room_insert_with_opaque_ref(
        $events,
        array(
            'mr_id'        => (int) $mr_id,
            'event_type'   => NOELCLARK_V1_MAIL_ROOM_EVENT_EDITORIAL_STATUS_CHANGED,
            'payload_json' => $payload,
            'created_at'   => $now,
        ),
        'event_ref',
        array('%d', '%s', '%s', '%s')
    );

    return $event_id !== false && (int) $event_id >= 1;
}

/**
 * @param string $mr_ref Normalized reference.
 * @param string $value  Notice value.
 * @param string $reason Optional reason.
 * @return void
 */
function noelclark_v1_mail_room_admin_publication_redirect($mr_ref, $value, $reason = '') {
    $notice = array('pub' => $value);

    if ($reason !== '') {
        $notice['pub_reason'] = $reason;
    }

    noelclark_v1_mail_room_admin_redirect_after_status($mr_ref, $notice);
}

/**
 * Whether private revision history is required for draft/publish consistency.
 *
 * Schema 4 / pre-migration: false (revision table absent — do not block writes).
 * Schema 5 ready: true (failed revision inserts must fail the coordinating write).
 *
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_revisions_required() {
    return function_exists('noelclark_v1_mail_room_publication_revisions_ready')
        && noelclark_v1_mail_room_publication_revisions_ready();
}

/**
 * Lock one publication row inside an open transaction (concurrent admin guard).
 *
 * @param int $mr_id Letter id.
 * @return array{ok: true, updated_at: string}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_admin_publication_lock_row($mr_id) {
    global $wpdb;

    $mr_id = (int) $mr_id;

    if ($mr_id < 1) {
        return array(
            'ok'   => false,
            'code' => 'not_found',
        );
    }

    $table = noelclark_v1_mail_room_table('mr_publications');
    $row   = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT updated_at FROM {$table} WHERE mr_id = %d LIMIT 1 FOR UPDATE",
            $mr_id
        ),
        ARRAY_A
    );

    if (!is_array($row) || !isset($row['updated_at'])) {
        return array(
            'ok'   => false,
            'code' => 'not_found',
        );
    }

    return array(
        'ok'         => true,
        'updated_at' => (string) $row['updated_at'],
    );
}

/**
 * Record a private draft revision coordinated with a draft write.
 *
 * @param int                  $mr_id Letter id.
 * @param array<string, mixed> $state Publication state after write.
 * @param string               $now   GMT datetime.
 * @return array{ok: bool, skipped?: bool, code?: string}
 */
function noelclark_v1_mail_room_admin_publication_record_draft_revision($mr_id, $state, $now) {
    if (!function_exists('noelclark_v1_mail_room_publication_revision_record')) {
        // Pre-module load: schema-4 compatible no-op success.
        return array('ok' => true, 'skipped' => true);
    }

    if (!noelclark_v1_mail_room_admin_publication_revisions_required()) {
        return array('ok' => true, 'skipped' => true);
    }

    $payload = noelclark_v1_mail_room_publication_revision_payload_from_publication($state, 'draft');
    $result  = noelclark_v1_mail_room_publication_revision_record(
        (int) $mr_id,
        NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT,
        $payload,
        (string) $now
    );

    if (empty($result['ok']) && function_exists('noelclark_v1_mail_room_admin_log')) {
        noelclark_v1_mail_room_admin_log('publication_revision_write_error');
    }

    return array(
        'ok'      => !empty($result['ok']),
        'skipped' => !empty($result['skipped']),
        'code'    => isset($result['code']) ? (string) $result['code'] : '',
    );
}

/**
 * Record an exact publication snapshot after a successful approve write.
 *
 * @param int                  $mr_id            Letter id.
 * @param array<string, mixed> $state            Approved publication state.
 * @param string               $now              GMT datetime.
 * @param string               $source_event_ref Optional event_ref.
 * @return bool
 */
function noelclark_v1_mail_room_admin_publication_record_publish_revision($mr_id, $state, $now, $source_event_ref = '') {
    if (!function_exists('noelclark_v1_mail_room_publication_revision_record')) {
        return true;
    }

    // Schema 4 / pre-migration: revision table absent — do not block publish.
    if (
        function_exists('noelclark_v1_mail_room_publication_revisions_ready')
        && !noelclark_v1_mail_room_publication_revisions_ready()
    ) {
        return true;
    }

    $payload = noelclark_v1_mail_room_publication_revision_payload_from_publication($state, 'live');
    $result  = noelclark_v1_mail_room_publication_revision_record(
        (int) $mr_id,
        NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED,
        $payload,
        (string) $now,
        (string) $source_event_ref
    );

    return !empty($result['ok']);
}

/**
 * @param string $mr_ref Normalized reference.
 * @return array{ok: true, mr_id: int, letter_body: string, state: array<string, mixed>}|null
 */
function noelclark_v1_mail_room_admin_publication_begin($mr_ref) {
    $loaded = noelclark_v1_mail_room_admin_publication_load($mr_ref);

    if (empty($loaded['ok'])) {
        $code = isset($loaded['code']) ? (string) $loaded['code'] : 'storage';
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', $code === 'not_found' ? 'not_found' : 'storage');

        return null;
    }

    return $loaded;
}

/**
 * Save the working draft. The approved copy is not written.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_draft() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_draft_' . $mr_ref);

    $date = noelclark_v1_mail_room_admin_publication_date(noelclark_v1_mail_room_admin_post_string('draft_published_on'));

    if ($date === null) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'invalid_date');
    }

    $correspondence_raw = noelclark_v1_mail_room_admin_post_string('draft_correspondence_date');
    $correspondence     = function_exists('noelclark_v1_mail_room_correspondence_date_normalize')
        ? noelclark_v1_mail_room_correspondence_date_normalize($correspondence_raw)
        : '';

    if ($correspondence === null) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'invalid_correspondence_date');
    }

    $recipient_public = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_recipient_public'));

    $loaded = noelclark_v1_mail_room_admin_publication_begin($mr_ref);

    if ($loaded === null) {
        return;
    }

    // Ceiling check uses the letter row, not publication state alone.
    $submission = noelclark_v1_mail_room_admin_load_submission($mr_ref);
    if (!empty($submission['ok']) && isset($submission['row']) && is_array($submission['row'])) {
        $recipient_check = function_exists('noelclark_v1_mail_room_prepared_recipient_validate')
            ? noelclark_v1_mail_room_prepared_recipient_validate($submission['row'], $recipient_public)
            : array('ok' => true, 'normalized' => $recipient_public);

        if (empty($recipient_check['ok'])) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'recipient_ceiling');
        }

        $recipient_public = isset($recipient_check['normalized'])
            ? (string) $recipient_check['normalized']
            : $recipient_public;
    }

    // Schema 4: do not pretend v5 presentation fields persist.
    if (!noelclark_v1_mail_room_admin_publication_v5_columns_ready()) {
        $correspondence   = '';
        $recipient_public = '';
    }

    $next = noelclark_v1_mail_room_publication_save_draft(
        $loaded['state'],
        sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_title')),
        sanitize_textarea_field(noelclark_v1_mail_room_admin_post_string('draft_body')),
        $date,
        (string) $correspondence,
        $recipient_public
    );
    $now = current_time('mysql', true);
    $require_revisions = noelclark_v1_mail_room_admin_publication_revisions_required();

    if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
        global $wpdb;

        if ($require_revisions) {
            if ($wpdb->query('START TRANSACTION') === false) {
                noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
            }
        }

        $inserted = noelclark_v1_mail_room_admin_publication_insert((int) $loaded['mr_id'], $next, $now);

        if (empty($inserted['ok'])) {
            if ($require_revisions) {
                $wpdb->query('ROLLBACK');
            }
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $recorded = noelclark_v1_mail_room_admin_publication_record_draft_revision(
            (int) $loaded['mr_id'],
            isset($inserted['state']) && is_array($inserted['state']) ? $inserted['state'] : $next,
            $now
        );

        if (empty($recorded['ok'])) {
            if ($require_revisions) {
                $wpdb->query('ROLLBACK');
            }
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        if ($require_revisions && $wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'draft');
    }

    global $wpdb;

    if ($require_revisions) {
        if ($wpdb->query('START TRANSACTION') === false) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $locked = noelclark_v1_mail_room_admin_publication_lock_row((int) $loaded['mr_id']);

        if (empty($locked['ok'])) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $expected = isset($loaded['state']['updated_at']) ? (string) $loaded['state']['updated_at'] : '';

        if ($expected !== '' && (string) $locked['updated_at'] !== $expected) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'conflict');
        }
    }

    if (!noelclark_v1_mail_room_admin_publication_update_draft((int) $loaded['mr_id'], $next, $now)) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    $recorded = noelclark_v1_mail_room_admin_publication_record_draft_revision((int) $loaded['mr_id'], $next, $now);

    if (empty($recorded['ok'])) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if ($require_revisions && $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'draft');
}

/**
 * Copy the original letter into the draft. The submission row is only read.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_copy() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_copy_' . $mr_ref);
    $loaded = noelclark_v1_mail_room_admin_publication_begin($mr_ref);

    if ($loaded === null) {
        return;
    }

    $now = current_time('mysql', true);
    $require_revisions = noelclark_v1_mail_room_admin_publication_revisions_required();
    $next = noelclark_v1_mail_room_publication_copy_original_into_draft($loaded['state'], $loaded['letter_body']);

    if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
        $inserted = noelclark_v1_mail_room_admin_publication_insert((int) $loaded['mr_id'], $next, $now);

        if (empty($inserted['ok'])) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'copied');
    }

    global $wpdb;

    if ($require_revisions) {
        if ($wpdb->query('START TRANSACTION') === false) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $locked = noelclark_v1_mail_room_admin_publication_lock_row((int) $loaded['mr_id']);

        if (empty($locked['ok'])) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $expected = isset($loaded['state']['updated_at']) ? (string) $loaded['state']['updated_at'] : '';

        if ($expected !== '' && (string) $locked['updated_at'] !== $expected) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'conflict');
        }
    }

    // Preserve the currently saved draft in private history before replacing it.
    $recorded = noelclark_v1_mail_room_admin_publication_record_draft_revision(
        (int) $loaded['mr_id'],
        $loaded['state'],
        $now
    );

    if (empty($recorded['ok'])) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if (!noelclark_v1_mail_room_admin_publication_update_draft((int) $loaded['mr_id'], $next, $now)) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if ($require_revisions && $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'copied');
}

/**
 * Approve the saved draft when the current letter view allows it.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_approve() {
    global $wpdb;

    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_approve_' . $mr_ref);
    $loaded = noelclark_v1_mail_room_admin_publication_begin($mr_ref);

    if ($loaded === null) {
        return;
    }

    $preflight = noelclark_v1_mail_room_admin_publication_current_view($mr_ref);

    if (empty($preflight['ok'])) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    $pre_effective = isset($preflight['effective']) && is_array($preflight['effective'])
        ? $preflight['effective']
        : array('mode' => 'no', 'credit' => '');
    $pre_mode   = isset($pre_effective['mode']) ? (string) $pre_effective['mode'] : 'no';
    $pre_credit = isset($pre_effective['credit']) ? (string) $pre_effective['credit'] : '';

    if ($pre_mode !== 'anonymous' && $pre_mode !== 'named') {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'permission');
    }

    $posted_title = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_title'));
    if ($posted_title === '') {
        $posted_title = noelclark_v1_mail_room_publication_safe_title_fallback();
    }
    $posted_body_raw = isset($_POST['draft_body']) && is_string($_POST['draft_body'])
        ? wp_unslash($_POST['draft_body'])
        : '';
    $posted_body_for_token = sanitize_textarea_field($posted_body_raw);
    $posted_cdate = function_exists('noelclark_v1_mail_room_correspondence_date_normalize')
        ? noelclark_v1_mail_room_correspondence_date_normalize(noelclark_v1_mail_room_admin_post_string('draft_correspondence_date'))
        : '';
    $posted_recipient = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_recipient_public'));
    $token_payload = array(
        'title'               => $posted_title,
        'body'                => $posted_body_for_token,
        'published_on'        => isset($loaded['state']['draft_published_on']) ? (string) $loaded['state']['draft_published_on'] : '',
        'correspondence_date' => is_string($posted_cdate) ? $posted_cdate : '',
        'recipient'           => $posted_recipient,
        'permission_mode'     => $pre_mode,
        'permission_credit'   => $pre_credit,
        'visibility'          => isset($loaded['state']['visibility']) ? (string) $loaded['state']['visibility'] : '',
        'protective_hold'     => isset($preflight['row']['protective_hold']) ? (string) $preflight['row']['protective_hold'] : '',
        'withdrawal_status'   => isset($preflight['row']['withdrawal_request_status']) ? (string) $preflight['row']['withdrawal_request_status'] : '',
        'updated_at'          => isset($loaded['state']['updated_at']) ? (string) $loaded['state']['updated_at'] : '',
    );

    if (
        !function_exists('noelclark_v1_mail_room_publication_confirm_matches')
        || !noelclark_v1_mail_room_publication_confirm_matches(
            noelclark_v1_mail_room_admin_post_string('pub_confirm_token'),
            $token_payload
        )
    ) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'stale_confirm');
    }

    // Publish must operate on the exact reviewed version. When draft fields are
    // posted with Publish, persist them first so unsaved redactions are not skipped.
    $posted_body = isset($_POST['draft_body']) && is_string($_POST['draft_body'])
        ? wp_unslash($_POST['draft_body'])
        : '';
    $has_review_payload = array_key_exists('draft_body', $_POST) || array_key_exists('draft_title', $_POST);

    if ($has_review_payload) {
        $date = noelclark_v1_mail_room_admin_publication_date(
            noelclark_v1_mail_room_admin_post_string('draft_published_on')
        );

        if ($date === null) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'invalid_date');
        }

        $correspondence_raw = noelclark_v1_mail_room_admin_post_string('draft_correspondence_date');
        $correspondence     = function_exists('noelclark_v1_mail_room_correspondence_date_normalize')
            ? noelclark_v1_mail_room_correspondence_date_normalize($correspondence_raw)
            : '';

        if ($correspondence === null) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'invalid_correspondence_date');
        }

        $recipient_public = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_recipient_public'));
        $submission       = noelclark_v1_mail_room_admin_load_submission($mr_ref);

        if (!empty($submission['ok']) && isset($submission['row']) && is_array($submission['row'])) {
            $recipient_check = function_exists('noelclark_v1_mail_room_prepared_recipient_validate')
                ? noelclark_v1_mail_room_prepared_recipient_validate($submission['row'], $recipient_public)
                : array('ok' => true, 'normalized' => $recipient_public);

            if (empty($recipient_check['ok'])) {
                noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'recipient_ceiling');
            }

            $recipient_public = isset($recipient_check['normalized'])
                ? (string) $recipient_check['normalized']
                : $recipient_public;
        }

        if (!noelclark_v1_mail_room_admin_publication_v5_columns_ready()) {
            $correspondence   = '';
            $recipient_public = '';
        }

        $title = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('draft_title'));

        if ($title === '') {
            $title = noelclark_v1_mail_room_publication_safe_title_fallback();
        }

        $reviewed = noelclark_v1_mail_room_publication_save_draft(
            $loaded['state'],
            $title,
            sanitize_textarea_field($posted_body),
            $date === null ? '' : $date,
            (string) $correspondence,
            $recipient_public
        );
        $now = current_time('mysql', true);

        if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
            $inserted = noelclark_v1_mail_room_admin_publication_insert((int) $loaded['mr_id'], $reviewed, $now);

            if (empty($inserted['ok'])) {
                noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
            }

            $loaded['state'] = $inserted['state'];
        } else {
            $existing_slug = noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']);

            if (!noelclark_v1_mail_room_admin_publication_update_draft((int) $loaded['mr_id'], $reviewed, $now)) {
                if (function_exists('noelclark_v1_mail_room_admin_log')) {
                    noelclark_v1_mail_room_admin_log('publication_write_error');
                }
                noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
            }

            $loaded['state'] = $reviewed;
            $loaded['state']['public_slug'] = $existing_slug;
        }
    }

    $current = noelclark_v1_mail_room_admin_publication_current_view($mr_ref);

    if (empty($current['ok'])) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    // Authoritative public-exposure permission (not letter-view messaging alone).
    $effective = isset($current['effective']) && is_array($current['effective'])
        ? $current['effective']
        : array('mode' => 'no', 'credit' => '');
    $permission_mode   = isset($effective['mode']) ? (string) $effective['mode'] : 'no';
    $permission_credit = isset($effective['credit']) ? (string) $effective['credit'] : '';

    if ($permission_mode !== 'anonymous' && $permission_mode !== 'named') {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'permission');
    }

    $fallback_published_on = gmdate('Y-m-d', (int) current_time('timestamp', true));
    $decision   = noelclark_v1_mail_room_publication_approve(
        $loaded['state'],
        $permission_mode,
        $permission_credit,
        (string) get_current_user_id(),
        $fallback_published_on
    );

    if (empty($decision['ok'])) {
        $code = isset($decision['code']) ? (string) $decision['code'] : 'permission';
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', $code);
    }

    $now   = current_time('mysql', true);
    $state = $decision['publication'];
    $started = $wpdb->query('START TRANSACTION');

    if ($started === false) {
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    $submissions = noelclark_v1_mail_room_table('mr_submissions');
    $state_table = noelclark_v1_mail_room_table('mr_state');
    $locked = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT st.mr_id, st.editorial_status, st.operative_treatment, st.operative_public_credit, "
            . 'st.withdrawal_request_status, st.protective_hold, '
            . 's.sharing_choice, s.public_credit '
            . "FROM {$state_table} st "
            . "INNER JOIN {$submissions} s ON s.id = st.mr_id "
            . 'WHERE s.mr_ref = %s LIMIT 1 FOR UPDATE',
            $mr_ref
        ),
        ARRAY_A
    );

    if (!is_array($locked) || !isset($locked['mr_id'], $locked['editorial_status']) || (int) $locked['mr_id'] < 1) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    // Stale-tab / race guard: re-load events and re-evaluate under the locked state row.
    $locked_events_loaded = noelclark_v1_mail_room_admin_load_events($mr_ref);
    $locked_events        = (!empty($locked_events_loaded['ok']) && isset($locked_events_loaded['rows']) && is_array($locked_events_loaded['rows']))
        ? $locked_events_loaded['rows']
        : array();
    $locked_effective = function_exists('noelclark_v1_mail_room_public_effective_permission')
        ? noelclark_v1_mail_room_public_effective_permission($locked, $locked_events)
        : array('mode' => 'no', 'credit' => '');

    if (
        !isset($locked_effective['mode'])
        || (
            (string) $locked_effective['mode'] !== 'anonymous'
            && (string) $locked_effective['mode'] !== 'named'
        )
    ) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'permission');
    }

    if (
        (string) $locked_effective['mode'] !== $permission_mode
        || (
            $permission_mode === 'named'
            && trim((string) $locked_effective['credit']) !== trim($permission_credit)
        )
    ) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'permission');
    }

    $editorial = noelclark_v1_mail_room_publication_editorial_on_approve((string) $locked['editorial_status']);

    if (empty($editorial['ok'])) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'editorial_transition');
    }

    if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
        $inserted = noelclark_v1_mail_room_admin_publication_insert((int) $loaded['mr_id'], $state, $now);

        if (empty($inserted['ok'])) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $state = $inserted['state'];
        $decision['payload']['public_slug'] = $state['public_slug'];
    }

    $saved = noelclark_v1_mail_room_admin_publication_update_approval((int) $loaded['mr_id'], $state, $now)
        && noelclark_v1_mail_room_admin_publication_insert_history(
            (int) $loaded['mr_id'],
            (string) $decision['event_type'],
            $decision['payload'],
            $now
        );

    if ($saved && !empty($editorial['change'])) {
        $saved = noelclark_v1_mail_room_admin_publication_set_editorial_published(
            (int) $locked['mr_id'],
            (string) $editorial['from'],
            (string) $editorial['to'],
            $now
        );
    }

    // Exact public presentation snapshot for private Review All / future publish confirmation.
    if ($saved) {
        $saved = noelclark_v1_mail_room_admin_publication_record_publish_revision(
            (int) $loaded['mr_id'],
            $state,
            $now,
            isset($decision['payload']['event_ref']) ? (string) $decision['payload']['event_ref'] : ''
        );
    }

    if (!$saved || $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    $success = noelclark_v1_mail_room_admin_publication_owner_action(
        isset($loaded['state']['visibility']) ? (string) $loaded['state']['visibility'] : ''
    );
    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, $success['success']);
}

/**
 * Unpublish the approved copy and record who, why, and when.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_unpublish() {
    global $wpdb;

    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_unpublish_' . $mr_ref);
    $loaded = noelclark_v1_mail_room_admin_publication_begin($mr_ref);

    if ($loaded === null) {
        return;
    }

    $decision = noelclark_v1_mail_room_publication_unpublish(
        $loaded['state'],
        sanitize_textarea_field(noelclark_v1_mail_room_admin_post_string('unpublish_reason')),
        (string) get_current_user_id()
    );

    if (empty($decision['ok'])) {
        $code = isset($decision['code']) ? (string) $decision['code'] : 'empty_reason';
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', $code);
    }

    $now = current_time('mysql', true);
    $wpdb->query('START TRANSACTION');
    $saved = noelclark_v1_mail_room_admin_publication_update_unpublish(
        (int) $loaded['mr_id'],
        (string) $decision['publication']['unpublished_reason'],
        $now
    ) && noelclark_v1_mail_room_admin_publication_insert_history(
        (int) $loaded['mr_id'],
        (string) $decision['event_type'],
        $decision['payload'],
        $now
    );

    if (!$saved || $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'unpublished');
}

/**
 * Logged-out publication posts are refused.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_reject_publication() {
    wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
}
add_action('admin_post_noelclark_v1_mail_room_save_publication_draft', 'noelclark_v1_mail_room_admin_handle_publication_draft');
add_action('admin_post_nopriv_noelclark_v1_mail_room_save_publication_draft', 'noelclark_v1_mail_room_admin_reject_publication');
add_action('admin_post_noelclark_v1_mail_room_copy_publication_original', 'noelclark_v1_mail_room_admin_handle_publication_copy');
add_action('admin_post_nopriv_noelclark_v1_mail_room_copy_publication_original', 'noelclark_v1_mail_room_admin_reject_publication');
add_action('admin_post_noelclark_v1_mail_room_approve_publication', 'noelclark_v1_mail_room_admin_handle_publication_approve');
add_action('admin_post_nopriv_noelclark_v1_mail_room_approve_publication', 'noelclark_v1_mail_room_admin_reject_publication');
add_action('admin_post_noelclark_v1_mail_room_unpublish_publication', 'noelclark_v1_mail_room_admin_handle_publication_unpublish');
add_action('admin_post_nopriv_noelclark_v1_mail_room_unpublish_publication', 'noelclark_v1_mail_room_admin_reject_publication');
add_action('admin_post_noelclark_v1_mail_room_restore_publication_revision', 'noelclark_v1_mail_room_admin_handle_publication_restore_revision');
add_action('admin_post_nopriv_noelclark_v1_mail_room_restore_publication_revision', 'noelclark_v1_mail_room_admin_reject_publication');

/**
 * Restore a private review version into the working draft only.
 *
 * Never changes live public fields, operative permission, credit, or holds.
 * The immutable original submission is never overwritten.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_restore_revision() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('mr'));

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_restore_revision_' . $mr_ref);
    $loaded = noelclark_v1_mail_room_admin_publication_begin($mr_ref);

    if ($loaded === null) {
        return;
    }

    $key     = sanitize_text_field(noelclark_v1_mail_room_admin_post_string('revision_key'));
    $resolved = noelclark_v1_mail_room_publication_revision_resolve(
        (int) $loaded['mr_id'],
        (string) $loaded['letter_body'],
        $key
    );

    if (empty($resolved['ok']) || !isset($resolved['choice']) || !is_array($resolved['choice'])) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'revision_missing');
    }

    $choice = $resolved['choice'];
    $now    = current_time('mysql', true);
    $require_revisions = noelclark_v1_mail_room_admin_publication_revisions_required();

    $title = trim((string) $choice['title']);

    if ($title === '' && (string) $choice['key'] === NOELCLARK_V1_MAIL_ROOM_REVISION_ORIGINAL) {
        $title = noelclark_v1_mail_room_publication_safe_title_fallback();
    }

    $next = noelclark_v1_mail_room_publication_save_draft(
        $loaded['state'],
        $title,
        (string) $choice['body'],
        isset($choice['published_on']) ? (string) $choice['published_on'] : '',
        isset($choice['correspondence_date']) ? (string) $choice['correspondence_date'] : '',
        isset($choice['recipient_public']) ? (string) $choice['recipient_public'] : ''
    );

    if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
        $inserted = noelclark_v1_mail_room_admin_publication_insert((int) $loaded['mr_id'], $next, $now);

        if (empty($inserted['ok'])) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'revision_restored');
    }

    global $wpdb;

    if ($require_revisions) {
        if ($wpdb->query('START TRANSACTION') === false) {
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $locked = noelclark_v1_mail_room_admin_publication_lock_row((int) $loaded['mr_id']);

        if (empty($locked['ok'])) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
        }

        $expected = isset($loaded['state']['updated_at']) ? (string) $loaded['state']['updated_at'] : '';

        if ($expected !== '' && (string) $locked['updated_at'] !== $expected) {
            $wpdb->query('ROLLBACK');
            noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'conflict');
        }
    }

    // Keep the currently saved draft in private history when it would be replaced.
    $recorded = noelclark_v1_mail_room_admin_publication_record_draft_revision(
        (int) $loaded['mr_id'],
        $loaded['state'],
        $now
    );

    if (empty($recorded['ok'])) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if (!noelclark_v1_mail_room_admin_publication_update_draft((int) $loaded['mr_id'], $next, $now)) {
        if ($require_revisions) {
            $wpdb->query('ROLLBACK');
        }
        noelclark_v1_mail_room_admin_log('publication_write_error');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if ($require_revisions && $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'revision_restored');
}

/**
 * After a permission save has committed, record a hide when the letter view requires one.
 *
 * A failed history write does not undo the permission save.
 *
 * @param string $mr_ref Normalized reference.
 * @return void
 */
function noelclark_v1_mail_room_publication_sync_after_permission($mr_ref) {
    try {
        noelclark_v1_mail_room_publication_sync_after_permission_write($mr_ref);
    } catch (Throwable $e) {
        noelclark_v1_mail_room_admin_log('publication_hold_log_failed');
    }

    // Safe recovery: if a granted withdrawal left visibility approved, finish WITHDRAWN.
    try {
        if (function_exists('noelclark_v1_mail_room_admin_publication_recover_withdrawn_availability')) {
            $recovered = noelclark_v1_mail_room_admin_publication_recover_withdrawn_availability($mr_ref);

            if (empty($recovered['ok'])) {
                noelclark_v1_mail_room_admin_log('withdrawal_unpublish_recovery_failed');
            }
        }
    } catch (Throwable $e) {
        noelclark_v1_mail_room_admin_log('withdrawal_unpublish_recovery_failed');
    }
}

/**
 * @param string $mr_ref Normalized reference.
 * @return void
 */
function noelclark_v1_mail_room_publication_sync_after_permission_write($mr_ref) {
    global $wpdb;

    $loaded = noelclark_v1_mail_room_admin_publication_load($mr_ref);

    if (empty($loaded['ok']) || (string) $loaded['state']['visibility'] !== 'approved') {
        // Still sync protective_hold on state even when not currently approved.
        noelclark_v1_mail_room_admin_sync_protective_hold_column($mr_ref);

        return;
    }

    $current = noelclark_v1_mail_room_admin_publication_current_view($mr_ref);

    if (empty($current['ok'])) {
        noelclark_v1_mail_room_admin_log('publication_hold_log_failed');

        return;
    }

    noelclark_v1_mail_room_admin_sync_protective_hold_column($mr_ref, $current);

    $effective = isset($current['effective']) && is_array($current['effective'])
        ? $current['effective']
        : array('mode' => 'no', 'credit' => '');
    $applied   = noelclark_v1_mail_room_publication_apply_permission(
        $loaded['state'],
        isset($effective['mode']) ? (string) $effective['mode'] : 'no',
        isset($effective['credit']) ? (string) $effective['credit'] : ''
    );
    $reason = (string) $applied['publication']['permission_hold_reason'];
    $table  = noelclark_v1_mail_room_table('mr_publications');
    $now    = current_time('mysql', true);
    $updated = $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET permission_hold_reason = %s, updated_at = %s WHERE mr_id = %d AND visibility = %s",
            $reason,
            $now,
            (int) $loaded['mr_id'],
            'approved'
        )
    );

    if ($updated === false || $wpdb->last_error !== '') {
        noelclark_v1_mail_room_admin_log('publication_hold_log_failed');

        return;
    }

    if (empty($applied['record_hold'])) {
        return;
    }

    $saved = noelclark_v1_mail_room_admin_publication_insert_history(
        (int) $loaded['mr_id'],
        (string) $applied['event_type'],
        array(
            'user_id'     => (string) get_current_user_id(),
            'reason'      => (string) $applied['reason'],
            'public_slug' => (string) $loaded['state']['public_slug'],
        ),
        $now
    );

    if (!$saved) {
        noelclark_v1_mail_room_admin_log('publication_hold_log_failed');
    }
}

/**
 * Sync mr_state.protective_hold from open author-request holds (schema 4 column).
 *
 * Does not alter sharing_choice, operative credit, or editorial Published.
 * Unknown/manual protective_hold values outside the auto token set are preserved
 * and continue to fail closed for public eligibility.
 *
 * @param string                                                                   $mr_ref  Normalized reference.
 * @param array{row?: array<string, mixed>, events?: array<int, array<string, mixed>>}|null $current Optional current_view payload.
 * @return bool
 */
function noelclark_v1_mail_room_admin_sync_protective_hold_column($mr_ref, $current = null) {
    global $wpdb;

    $mr_ref = trim((string) $mr_ref);

    if ($mr_ref === '') {
        return false;
    }

    if (!is_array($current) || empty($current['ok'])) {
        $current = noelclark_v1_mail_room_admin_publication_current_view($mr_ref);
    }

    if (empty($current['ok']) || !isset($current['row']) || !is_array($current['row'])) {
        return false;
    }

    $row        = $current['row'];
    $event_rows = isset($current['events']) && is_array($current['events']) ? $current['events'] : array();
    $author_hold = isset($row['author_request_hold'])
        ? (string) $row['author_request_hold']
        : (
            function_exists('noelclark_v1_mail_room_admin_author_hold_for_row')
                ? (string) noelclark_v1_mail_room_admin_author_hold_for_row($event_rows, $row)
                : 'none'
        );
    $auto_token = function_exists('noelclark_v1_mail_room_protective_hold_token_from_author_hold')
        ? noelclark_v1_mail_room_protective_hold_token_from_author_hold($author_hold)
        : '';
    $existing = isset($row['protective_hold']) && $row['protective_hold'] !== null
        ? trim((string) $row['protective_hold'])
        : '';
    $auto_tokens = array('takedown_request', 'anonymous_request', 'credit_dispute');

    if ($auto_token !== '') {
        $next = $auto_token;
    } elseif ($existing !== '' && !in_array($existing, $auto_tokens, true)) {
        $next = $existing;
    } else {
        $next = '';
    }

    if ($next === $existing) {
        return true;
    }

    $state_table = noelclark_v1_mail_room_table('mr_state');
    $submissions = noelclark_v1_mail_room_table('mr_submissions');
    $now         = current_time('mysql', true);

    if ($next === '') {
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$state_table} st INNER JOIN {$submissions} s ON s.id = st.mr_id "
                . 'SET st.protective_hold = NULL WHERE s.mr_ref = %s',
                $mr_ref
            )
        );
    } else {
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$state_table} st INNER JOIN {$submissions} s ON s.id = st.mr_id "
                . 'SET st.protective_hold = %s WHERE s.mr_ref = %s',
                $next,
                $mr_ref
            )
        );
    }

    if ($updated === false || $wpdb->last_error !== '') {
        noelclark_v1_mail_room_admin_log('protective_hold_sync_failed');

        return false;
    }

    unset($now);

    return true;
}

/**
 * After an owner-granted withdrawal requiring public removal: unpublish as WITHDRAWN.
 *
 * Editorial Published is retained. Live text is retained. Original submission is untouched.
 *
 * When $in_outer_transaction is true, writes participate in the caller's open
 * transaction (preferred for grant+WITHDRAWN atomicity). When false, opens a
 * dedicated transaction (recovery / retry path).
 *
 * @param string $mr_ref               Normalized reference.
 * @param string $user_id              Acting administrator id.
 * @param string $now                  GMT timestamp.
 * @param bool   $in_outer_transaction Join caller's open DB transaction.
 * @return array{ok: bool, code?: string, skipped?: bool}
 */
function noelclark_v1_mail_room_admin_publication_apply_withdrawn_availability(
    $mr_ref,
    $user_id,
    $now,
    $in_outer_transaction = false
) {
    global $wpdb;

    $loaded = noelclark_v1_mail_room_admin_publication_load($mr_ref);

    if (empty($loaded['ok'])) {
        return array('ok' => true, 'skipped' => true, 'code' => 'no_publication');
    }

    if ((string) $loaded['state']['visibility'] !== 'approved') {
        return array('ok' => true, 'skipped' => true, 'code' => 'not_approved');
    }

    $decision = noelclark_v1_mail_room_publication_unpublish(
        $loaded['state'],
        'Withdrawal granted — public artifact removed',
        (string) $user_id,
        NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN
    );

    if (empty($decision['ok'])) {
        return array(
            'ok'   => false,
            'code' => isset($decision['code']) ? (string) $decision['code'] : 'unpublish_failed',
        );
    }

    if (!$in_outer_transaction) {
        $started = $wpdb->query('START TRANSACTION');

        if ($started === false) {
            return array('ok' => false, 'code' => 'storage');
        }
    }

    $saved = noelclark_v1_mail_room_admin_publication_update_unpublish(
        (int) $loaded['mr_id'],
        (string) $decision['publication']['unpublished_reason'],
        $now
    ) && noelclark_v1_mail_room_admin_publication_insert_history(
        (int) $loaded['mr_id'],
        (string) $decision['event_type'],
        $decision['payload'],
        $now
    );

    if (!$saved) {
        if (!$in_outer_transaction) {
            $wpdb->query('ROLLBACK');
        }

        return array('ok' => false, 'code' => 'storage');
    }

    if (!$in_outer_transaction) {
        if ($wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');

            return array('ok' => false, 'code' => 'storage');
        }
    }

    return array('ok' => true);
}

/**
 * Idempotent recovery: finish WITHDRAWN unpublish when grant already committed.
 *
 * @param string $mr_ref Normalized reference.
 * @return array{ok: bool, code?: string, skipped?: bool}
 */
function noelclark_v1_mail_room_admin_publication_recover_withdrawn_availability($mr_ref) {
    $loaded = noelclark_v1_mail_room_admin_publication_load($mr_ref);

    if (empty($loaded['ok'])) {
        return array('ok' => true, 'skipped' => true, 'code' => 'no_publication');
    }

    $submission = noelclark_v1_mail_room_admin_load_submission($mr_ref);

    if (empty($submission['ok']) || !isset($submission['row']) || !is_array($submission['row'])) {
        return array('ok' => false, 'code' => 'storage');
    }

    if (!noelclark_v1_mail_room_publication_needs_withdrawn_completion($submission['row'], $loaded['state'])) {
        return array('ok' => true, 'skipped' => true, 'code' => 'not_needed');
    }

    return noelclark_v1_mail_room_admin_publication_apply_withdrawn_availability(
        $mr_ref,
        (string) get_current_user_id(),
        current_time('mysql', true),
        false
    );
}

/**
 * Latest matching history row, if the letter's events loaded.
 *
 * @param array<string, mixed> $events Event loader result.
 * @param string               $type   Event type.
 * @return array<string, mixed>|null
 */
function noelclark_v1_mail_room_admin_publication_latest_event($events, $type) {
    if (empty($events['ok']) || !isset($events['rows']) || !is_array($events['rows'])) {
        return null;
    }

    $latest = null;

    foreach ($events['rows'] as $event) {
        if (is_array($event) && isset($event['event_type']) && (string) $event['event_type'] === $type) {
            $latest = $event;
        }
    }

    return $latest;
}

/**
 * @return void
 */
function noelclark_v1_mail_room_admin_render_publication_notice() {
    $saved = noelclark_v1_mail_room_admin_request_string('pub');

    if ($saved === 'draft') {
        noelclark_v1_mail_room_admin_notice('success', 'Draft saved. The approved version is unchanged.');

        return;
    }

    if ($saved === 'prepared') {
        noelclark_v1_mail_room_admin_notice('success', 'Public version prepared. Review the proposed presentation before publishing.');

        return;
    }

    if ($saved === 'copied') {
        noelclark_v1_mail_room_admin_notice('success', 'The original letter was copied into the draft. The original submission is unchanged.');

        return;
    }

    if ($saved === 'revision_restored') {
        noelclark_v1_mail_room_admin_notice('success', 'That version was copied into the draft for editing. The live public letter and original submission are unchanged.');

        return;
    }

    if ($saved === 'approved') {
        noelclark_v1_mail_room_admin_notice('success', 'Published. This version is now available in the public Contemporary Mail Room.');

        return;
    }

    if ($saved === 'changes_published') {
        noelclark_v1_mail_room_admin_notice('success', 'Published changes. The public letter now shows this confirmed version.');

        return;
    }

    if ($saved === 'republished') {
        noelclark_v1_mail_room_admin_notice('success', 'Republished. This version is now available in the public Contemporary Mail Room.');

        return;
    }

    if ($saved === 'unpublished') {
        noelclark_v1_mail_room_admin_notice('success', 'Unpublished. The reason and time are in the publication history.');

        return;
    }

    if ($saved !== 'error') {
        return;
    }

    $reasons = array(
        'empty_title'  => 'Add a public title before approving.',
        'empty_body'   => 'Add the public letter text before approving.',
        'permission'   => 'Current writer permission does not allow publication.',
        'editorial_transition' => 'This letter cannot be published from its current state. Previously published letters may be republished without changing that history.',
        'empty_reason' => 'Unpublish needs a reason.',
        'not_published'=> 'There is no approved version to unpublish.',
        'invalid_date' => 'Use a real publication date, or leave it blank.',
        'invalid_correspondence_date' => 'Use a real correspondence date (YYYY, YYYY-MM, or YYYY-MM-DD), or leave it blank for Undated.',
        'recipient_ceiling' => 'That public recipient wording is not allowed under the writer’s recipient approval.',
        'revision_missing' => 'That saved version could not be found for this letter.',
        'conflict'     => 'This draft was changed in another window. Reload the letter and try again.',
        'stale_confirm'=> 'The public version changed after preview. Review it again, then confirm.',
        'storage'      => 'The public version could not be saved.',
        'not_found'    => 'This letter could not be loaded.',
    );
    $reason  = sanitize_key(noelclark_v1_mail_room_admin_request_string('pub_reason'));
    $message = isset($reasons[$reason]) ? $reasons[$reason] : $reasons['storage'];

    noelclark_v1_mail_room_admin_notice('error', $message);
}

/**
 * Administrator-only public-presentation preview.
 *
 * Renders mounts for mail-room-admin-preview.js, which reuses the public
 * contemporary envelope/letter CSS class contract and the same FNV pickStable
 * identity as mail-room.js. Does not publish and does not expose a public draft URL.
 *
 * @param string $title               Draft title.
 * @param string $body                Draft letter text.
 * @param string $correspondence_date Draft correspondence date token.
 * @param string $byline              Public sender treatment.
 * @param string $recipient           Public recipient treatment.
 * @param string $public_slug         Assigned public slug for variant stability.
 * @return void
 */
function noelclark_v1_mail_room_admin_render_publication_preview(
    $title,
    $body,
    $correspondence_date,
    $byline,
    $recipient = '',
    $public_slug = '',
    $permission_mode = ''
) {
    $date_label = function_exists('noelclark_v1_mail_room_correspondence_date_public_label')
        ? noelclark_v1_mail_room_correspondence_date_public_label($correspondence_date)
        : 'Undated';
    $to_label = $recipient !== '' ? $recipient : (
        function_exists('noelclark_v1_mail_room_public_name_withheld')
            ? noelclark_v1_mail_room_public_name_withheld()
            : 'Name Withheld'
    );
    $slug = trim((string) $public_slug);
    $artifact = null;

    if ($slug !== '' && $byline !== '') {
        // Public-safe payload only. Never include private FEYO recipient text.
        // draft_title remains an internal required field; do not surface it in
        // the opened-letter preview (matches approved visitor presentation).
        $artifact = array(
            'id'            => $slug,
            'from'          => $byline,
            'to'            => $to_label,
            'date'          => $date_label,
            'era'           => 'contemporary',
            'presentation'  => 'contemporary-letter',
            'transcription' => (string) $body,
        );
    }

    $artifact_json = $artifact !== null
        ? wp_json_encode($artifact, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        : '';
    ?>
    <div
        id="nc-mr-pub-public-preview"
        class="nc-mr-pub__preview nc-mr-pub__public-preview"
        aria-label="Proposed public presentation"
        data-preview-artifact="<?php echo $artifact_json !== false && is_string($artifact_json) ? esc_attr($artifact_json) : ''; ?>"
    >
        <p class="eyebrow">Proposed public presentation</p>
        <?php if ((string) $permission_mode === 'anonymous') : ?>
            <p class="nc-mr-pub__preview-note">Review for identifying details before publishing anonymously.</p>
        <?php endif; ?>
        <?php if ($byline === '') : ?>
            <p class="nc-mr-pub__preview-note">Current permission does not allow a public presentation.</p>
        <?php elseif ($slug === '' || (string) $body === '') : ?>
            <p class="nc-mr-pub__preview-note">Public version is not prepared yet.</p>
        <?php else : ?>
            <div id="nc-mr-pub-preview-envelope" class="nc-mr-pub__stage nc-mr-pub__stage--envelope" aria-label="Envelope presentation"></div>
            <div id="nc-mr-pub-preview-letter" class="nc-mr-pub__stage nc-mr-pub__stage--letter" aria-label="Opened letter presentation"></div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Public version section. Placed after the original letter.
 *
 * @param array<string, mixed> $row    Submission row.
 * @param array<string, mixed> $view   Letter view already shown on this page.
 * @param array<string, mixed> $parsed Parsed admin request.
 * @param array<string, mixed> $events Letter events.
 * @return void
 */
function noelclark_v1_mail_room_admin_render_publication($row, $view, $parsed, $events) {
    $mode = isset($view['mode']) ? (string) $view['mode'] : 'no';

    // RED / private effective permission: hide the entire Public Version section.
    if ($mode !== 'anonymous' && $mode !== 'named') {
        return;
    }

    $mr_ref = (string) $row['mr_ref'];
    $loaded = noelclark_v1_mail_room_admin_publication_load($mr_ref);

    if (empty($loaded['ok'])) {
        echo '<section class="card nc-mr-admin__publication" aria-label="Public version">';
        echo '<h3 class="nc-mr-admin__letter-title">Public version</h3>';
        noelclark_v1_mail_room_admin_notice('error', 'The public version could not be loaded.');
        echo '</section>';

        return;
    }

    $state = $loaded['state'];
    $ephemeral = false;
    $preview_id = noelclark_v1_mail_room_publication_text($state['public_slug']);
    $prepared = $preview_id !== ''
        && noelclark_v1_mail_room_publication_text($state['draft_body']) !== '';

    // Merely opening must not write. Use a nonpersistent preview when needed.
    if (!$prepared && function_exists('noelclark_v1_mail_room_admin_publication_ephemeral_proposal')) {
        $ephemeral_result = noelclark_v1_mail_room_admin_publication_ephemeral_proposal(
            $row,
            $view,
            $state,
            isset($loaded['letter_body']) ? (string) $loaded['letter_body'] : ''
        );

        if (!empty($ephemeral_result['ok']) && !empty($ephemeral_result['ephemeral'])) {
            $ephemeral = true;
            $state = $ephemeral_result['publication'];
            $preview_id = (string) $ephemeral_result['preview_id'];
        }
    }

    $permission  = noelclark_v1_mail_room_admin_inbox_permission($view);
    $event_rows  = (isset($events['rows']) && is_array($events['rows'])) ? $events['rows'] : array();
    $effective   = function_exists('noelclark_v1_mail_room_public_effective_permission')
        ? noelclark_v1_mail_room_public_effective_permission($row, $event_rows)
        : array('mode' => 'no', 'credit' => '');
    $exposure_mode   = isset($effective['mode']) ? (string) $effective['mode'] : 'no';
    $exposure_credit = isset($effective['credit']) ? (string) $effective['credit'] : '';
    // Surface temporary holds on approved rows even when letter-view messaging stays open.
    if (
        !$ephemeral
        && (string) $state['visibility'] === 'approved'
        && $exposure_mode !== 'anonymous'
        && $exposure_mode !== 'named'
        && noelclark_v1_mail_room_publication_text($state['permission_hold_reason']) === ''
    ) {
        $state['permission_hold_reason'] = 'protective_hold';
    }
    $label       = $ephemeral
        ? 'Draft'
        : noelclark_v1_mail_room_publication_status_label($state, $exposure_mode, $exposure_credit);
    $byline      = noelclark_v1_mail_room_publication_preview_byline($exposure_mode, $exposure_credit);
    $draft_title = noelclark_v1_mail_room_publication_text($state['draft_title']);

    if ($draft_title === '') {
        $draft_title = noelclark_v1_mail_room_publication_safe_title_fallback();
    }

    $draft_body = noelclark_v1_mail_room_publication_text($state['draft_body']);
    $can_approve = !$ephemeral
        && ($exposure_mode === 'anonymous' || $exposure_mode === 'named')
        && $byline !== ''
        && $draft_title !== ''
        && $draft_body !== ''
        && noelclark_v1_mail_room_publication_text($state['public_slug']) !== '';
    $slug              = noelclark_v1_mail_room_publication_text($state['public_slug']);
    $removed           = noelclark_v1_mail_room_admin_publication_latest_event($events, NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED);
    $removed_at        = is_array($removed) && isset($removed['created_at'])
        ? noelclark_v1_mail_room_admin_eastern_parts($removed['created_at'])
        : null;
    $is_live_published = ((string) $state['visibility'] === 'approved');
    $publish_action    = noelclark_v1_mail_room_admin_publication_owner_action(
        isset($state['visibility']) ? (string) $state['visibility'] : ''
    );
    $v5_ready          = noelclark_v1_mail_room_admin_publication_v5_columns_ready();
    $schema4_live_lock = $is_live_published && !$v5_ready;
    $writer_choice     = isset($row['recipient_display_choice']) && $row['recipient_display_choice'] !== null
        ? trim((string) $row['recipient_display_choice'])
        : '';
    $operative         = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';
    $operative_wording = isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null
        ? trim((string) $row['operative_recipient_wording'])
        : '';
    $allowed_recipient = function_exists('noelclark_v1_mail_room_operative_recipient_allowed_choices')
        ? noelclark_v1_mail_room_operative_recipient_allowed_choices($writer_choice)
        : array('private');
    $option_labels = array(
        'as_written' => 'Show as written',
        'alternate'  => 'Show alternate designation',
        'private'    => 'Withhold — Name Withheld',
    );
    $current_public_recipient = function_exists('noelclark_v1_mail_room_public_recipient_display')
        ? noelclark_v1_mail_room_public_recipient_display($row)
        : 'Name Withheld';
    $draft_recipient = isset($state['draft_recipient_public']) ? (string) $state['draft_recipient_public'] : '';

    if ($draft_recipient === '') {
        $draft_recipient = $current_public_recipient;
    }

    $draft_cdate = isset($state['draft_correspondence_date']) ? (string) $state['draft_correspondence_date'] : '';
    $writer_alternate = isset($row['recipient_public_wording']) && $row['recipient_public_wording'] !== null
        ? trim((string) $row['recipient_public_wording'])
        : '';
    $preview_recipient = $v5_ready
        ? ($draft_recipient !== '' ? $draft_recipient : $current_public_recipient)
        : $current_public_recipient;
    // Public preview may only receive the canonical public-safe label.
    // Missing → Name Not Provided; explicit private / legacy → Name Withheld.
    if (function_exists('noelclark_v1_mail_room_recipient_consent_class')) {
        $consent = noelclark_v1_mail_room_recipient_consent_class($row);

        if ($consent !== 'authorized' || $operative === '' || $operative === 'private') {
            $preview_recipient = $current_public_recipient;
        }
    }

    $preview_cdate = $v5_ready ? $draft_cdate : '';
    $letter_body   = isset($loaded['letter_body']) ? (string) $loaded['letter_body'] : '';
    $revision_rows = (!$ephemeral && function_exists('noelclark_v1_mail_room_publication_revision_rows'))
        ? noelclark_v1_mail_room_publication_revision_rows((int) $loaded['mr_id'])
        : array();
    $review_choices = function_exists('noelclark_v1_mail_room_publication_revision_review_choices')
        ? noelclark_v1_mail_room_publication_revision_review_choices($letter_body, $revision_rows)
        : array();
    $show_review_all = function_exists('noelclark_v1_mail_room_publication_review_all_visible')
        && noelclark_v1_mail_room_publication_review_all_visible($review_choices);
    $selected_revision = sanitize_text_field(noelclark_v1_mail_room_admin_request_string('pub_rev'));
    $reviewing         = null;
    $scan_fields = array(
        'title'               => $draft_title,
        'body'                => $draft_body,
        'recipient'           => $preview_recipient,
        'byline'              => $byline,
        'correspondence_date' => $preview_cdate,
    );
    $scan = function_exists('noelclark_v1_mail_room_editorial_scan_public_fields')
        ? noelclark_v1_mail_room_editorial_scan_public_fields($scan_fields, $row, $exposure_mode)
        : array('count' => 0, 'summary' => '', 'findings' => array());
    $compare_ops = function_exists('noelclark_v1_mail_room_editorial_compare_text')
        ? noelclark_v1_mail_room_editorial_compare_text($letter_body, $draft_body)
        : array();
    $compare_fields = function_exists('noelclark_v1_mail_room_editorial_compare_fields')
        ? noelclark_v1_mail_room_editorial_compare_fields(
            array(
                'title'               => '',
                'recipient'           => isset($row['recipient_original']) ? (string) $row['recipient_original'] : '',
                'correspondence_date' => isset($row['correspondence_date']) ? (string) $row['correspondence_date'] : '',
                'byline'              => '',
            ),
            $scan_fields
        )
        : array();
    $confirm_payload = array(
        'title'               => $draft_title,
        'body'                => $draft_body,
        'published_on'        => isset($state['draft_published_on']) ? (string) $state['draft_published_on'] : '',
        'correspondence_date' => $preview_cdate,
        'recipient'           => $v5_ready ? ($draft_recipient !== '' ? $draft_recipient : $current_public_recipient) : '',
        'permission_mode'     => $exposure_mode,
        'permission_credit'   => $exposure_credit,
        'visibility'          => isset($state['visibility']) ? (string) $state['visibility'] : '',
        'protective_hold'     => isset($row['protective_hold']) ? (string) $row['protective_hold'] : '',
        'withdrawal_status'   => isset($row['withdrawal_request_status']) ? (string) $row['withdrawal_request_status'] : '',
        'updated_at'          => isset($state['updated_at']) ? (string) $state['updated_at'] : '',
    );
    $confirm_token = function_exists('noelclark_v1_mail_room_publication_confirm_fingerprint')
        ? noelclark_v1_mail_room_publication_confirm_fingerprint($confirm_payload)
        : '';
    $safeguard_needles = function_exists('noelclark_v1_mail_room_editorial_identity_needles')
        ? noelclark_v1_mail_room_editorial_identity_needles($row, $exposure_mode)
        : array();

    if ($show_review_all && $selected_revision !== '') {
        $resolved_review = noelclark_v1_mail_room_publication_revision_resolve(
            (int) $loaded['mr_id'],
            $letter_body,
            $selected_revision
        );

        if (!empty($resolved_review['ok']) && isset($resolved_review['choice']) && is_array($resolved_review['choice'])) {
            $reviewing = $resolved_review['choice'];
        }
    }

    $admin_recipient = function_exists('noelclark_v1_mail_room_admin_recipient_presentation')
        ? noelclark_v1_mail_room_admin_recipient_presentation($row, true)
        : array(
            'primary'   => "Recipient's Public Name: Withheld",
            'secondary' => '',
        );
    ?>
    <section class="card nc-mr-admin__publication" aria-label="Public version">
        <?php noelclark_v1_mail_room_admin_render_publication_notice(); ?>
        <div class="nc-mr-admin__letter-head">
            <h3 class="nc-mr-admin__letter-title">Public version</h3>
            <span class="pill nc-mr-pub__status"><?php echo esc_html($label); ?></span>
        </div>
        <p class="nc-mr-pub__permission"><?php echo esc_html((string) $permission['label']); ?></p>
        <?php if ($label === 'Published' && (string) $state['live_approval_mode'] === 'anonymous' && (string) $view['mode'] === 'named') : ?>
            <p class="nc-mr-pub__permission">Public credit remains Name Withheld until credited publication is approved.</p>
        <?php endif; ?>
        <?php if ($label === 'Hidden because of writer permission' && (string) $state['live_approval_mode'] === 'named' && (string) $view['mode'] === 'anonymous') : ?>
            <p class="nc-mr-pub__permission">Hidden until an anonymous-safe version is approved.</p>
        <?php endif; ?>
        <?php if ((string) $state['visibility'] === 'unpublished' && (string) $state['unpublished_reason'] !== '') : ?>
            <p class="nc-mr-pub__permission">
                <?php echo esc_html('Unpublish reason: ' . (string) $state['unpublished_reason']); ?>
                <?php if ($removed_at !== null) : ?>
                    <?php echo esc_html(' Recorded ' . $removed_at['date'] . ' · ' . $removed_at['time'] . '.'); ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ($ephemeral) : ?>
            <p class="nc-mr-pub__permission">Proposed preview only. Opening this letter did not change stored records.</p>
        <?php endif; ?>

        <div class="nc-mr-pub__workspace">
            <div class="nc-mr-pub__workspace-preview">
                <?php
                noelclark_v1_mail_room_admin_render_publication_preview(
                    $draft_title,
                    $draft_body !== '' ? $draft_body : (isset($loaded['letter_body']) ? (string) $loaded['letter_body'] : ''),
                    $preview_cdate,
                    $byline,
                    $preview_recipient,
                    $preview_id,
                    $mode
                );
                ?>
            </div>

            <div class="nc-mr-pub__workspace-edit">
                <div class="nc-mr-pub__recipient-prepare">
                    <p class="eyebrow">Recipient</p>
                    <p class="nc-mr-admin__recipient-primary"><?php echo esc_html((string) $admin_recipient['primary']); ?></p>
                    <?php if (!empty($admin_recipient['secondary'])) : ?>
                        <p class="nc-mr-admin__recipient-secondary"><?php echo esc_html((string) $admin_recipient['secondary']); ?></p>
                    <?php endif; ?>
                    <?php
                    // Only offer recipient controls when a meaningful alternative exists
                    // (authorized public name vs withhold/redact). Missing-name / private-only
                    // letters automatically use Name Withheld — no routine Save required.
                    $has_public_recipient_choice = in_array('as_written', $allowed_recipient, true)
                        || in_array('alternate', $allowed_recipient, true);
                    ?>
                    <?php if ($schema4_live_lock) : ?>
                        <?php if ($operative !== '' && $operative !== 'private') : ?>
                            <form class="nc-mr-pub__recipient" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('noelclark_v1_mail_room_operative_recipient_' . $mr_ref); ?>
                                <input type="hidden" name="action" value="noelclark_v1_mail_room_set_operative_recipient">
                                <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                                <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                                <input type="hidden" name="operative_recipient_display" value="private">
                                <input type="hidden" name="operative_recipient_wording" value="">
                                <button type="submit" class="btn">Withhold — Name Withheld</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif (!$ephemeral && $has_public_recipient_choice) : ?>
                        <form class="nc-mr-pub__recipient" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('noelclark_v1_mail_room_operative_recipient_' . $mr_ref); ?>
                            <input type="hidden" name="action" value="noelclark_v1_mail_room_set_operative_recipient">
                            <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                            <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                            <fieldset class="nc-mr-admin__recipient-options">
                                <legend class="visually-hidden">Recipient presentation</legend>
                                <?php
                                $default_operative = $operative !== ''
                                    ? $operative
                                    : (in_array($writer_choice, array('as_written', 'alternate'), true) ? $writer_choice : 'private');
                                ?>
                                <?php foreach ($allowed_recipient as $option) : ?>
                                    <label class="nc-mr-admin__recipient-option">
                                        <input
                                            type="radio"
                                            name="operative_recipient_display"
                                            value="<?php echo esc_attr($option); ?>"
                                            <?php checked($default_operative, $option); ?>
                                        >
                                        <?php echo esc_html(isset($option_labels[$option]) ? $option_labels[$option] : $option); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <label class="eyebrow" for="nc-mr-pub-recipient-wording">Optional redaction</label>
                            <input
                                id="nc-mr-pub-recipient-wording"
                                class="nc-mr-pub__title"
                                type="text"
                                name="operative_recipient_wording"
                                maxlength="200"
                                value="<?php echo esc_attr($operative_wording !== '' ? $operative_wording : ($writer_choice === 'alternate' ? $writer_alternate : '')); ?>"
                            >
                            <button type="submit" class="btn">Save recipient</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($ephemeral) : ?>
                    <form class="nc-mr-pub__prepare" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('noelclark_v1_mail_room_publication_prepare_' . $mr_ref); ?>
                        <input type="hidden" name="action" value="noelclark_v1_mail_room_prepare_publication">
                        <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                        <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                        <button type="submit" class="btn">Prepare public version</button>
                    </form>
                <?php else : ?>
                    <form class="nc-mr-pub__draft" id="nc-mr-pub-review-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('noelclark_v1_mail_room_publication_draft_' . $mr_ref); ?>
                        <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                        <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                        <input type="hidden" name="draft_title" id="nc-mr-pub-title" value="<?php echo esc_attr($draft_title); ?>">
                        <label class="eyebrow" for="nc-mr-pub-body">Public letter text</label>
                        <textarea id="nc-mr-pub-body" class="nc-mr-pub__body" name="draft_body" rows="14"><?php echo esc_textarea($draft_body); ?></textarea>
                        <?php if ($v5_ready) : ?>
                            <label class="eyebrow" for="nc-mr-pub-recipient">Public recipient</label>
                            <input id="nc-mr-pub-recipient" class="nc-mr-pub__title" type="text" name="draft_recipient_public" value="<?php echo esc_attr($draft_recipient !== '' ? $draft_recipient : $current_public_recipient); ?>" maxlength="200">
                            <label class="eyebrow" for="nc-mr-pub-cdate">Correspondence date</label>
                            <input id="nc-mr-pub-cdate" class="nc-mr-pub__date-input" type="text" name="draft_correspondence_date" value="<?php echo esc_attr($draft_cdate); ?>" placeholder="YYYY, YYYY-MM, YYYY-MM-DD, or blank">
                        <?php else : ?>
                            <input type="hidden" name="draft_recipient_public" value="">
                            <input type="hidden" name="draft_correspondence_date" value="">
                            <p class="nc-mr-pub__preview-note">Correspondence date: Undated</p>
                        <?php endif; ?>
                        <input type="hidden" name="draft_published_on" value="<?php echo esc_attr((string) $state['draft_published_on']); ?>">
                        <button
                            type="submit"
                            class="btn"
                            name="action"
                            value="noelclark_v1_mail_room_save_publication_draft"
                            formnovalidate
                        >Save edits</button>
                    </form>

                    <?php if (!$ephemeral) : ?>
                        <div class="nc-mr-pub__scan" id="nc-mr-pub-scan">
                            <p class="eyebrow">Identifying details</p>
                            <p class="nc-mr-pub__preview-note"><?php echo esc_html((string) $scan['summary']); ?></p>
                            <?php if (!empty($scan['findings'])) : ?>
                                <ul class="nc-mr-pub__scan-list">
                                    <?php foreach ($scan['findings'] as $finding) : ?>
                                        <li><?php echo esc_html((string) $finding['label'] . ' in ' . (string) $finding['where'] . ': ' . (string) $finding['excerpt']); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <details class="nc-mr-pub__compare">
                            <summary>Compare with original letter</summary>
                            <p class="nc-mr-pub__preview-note">Read-only comparison. This does not change the draft or the published letter.</p>
                            <?php if (!empty($compare_fields)) : ?>
                                <ul class="nc-mr-pub__compare-fields">
                                    <?php foreach ($compare_fields as $change) : ?>
                                        <li><?php echo esc_html((string) $change['field'] . ': ' . (string) $change['original'] . ' → ' . (string) $change['edited']); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div class="nc-mr-pub__compare-body"><?php
                                foreach ($compare_ops as $op) {
                                    $text = esc_html((string) $op['text']);
                                    if ($op['type'] === 'added') {
                                        echo '<span class="nc-mr-pub__compare-added">' . $text . '</span>';
                                    } elseif ($op['type'] === 'removed') {
                                        echo '<span class="nc-mr-pub__compare-removed">' . $text . '</span>';
                                    } else {
                                        echo $text;
                                    }
                                }
                            ?></div>
                        </details>
                        <script>
                        window.noelclarkV1MailRoomAdminSafeguards = <?php
                            echo wp_json_encode(
                                array(
                                    'title'             => $draft_title,
                                    'body'              => $draft_body,
                                    'recipient'         => $preview_recipient,
                                    'recipientInput'    => $v5_ready ? ($draft_recipient !== '' ? $draft_recipient : $current_public_recipient) : '',
                                    'byline'            => $byline,
                                    'correspondenceDate'=> $preview_cdate,
                                    'publishedOn'       => isset($state['draft_published_on']) ? (string) $state['draft_published_on'] : '',
                                    'permissionMode'    => $exposure_mode,
                                    'permissionCredit'  => $exposure_credit,
                                    'visibility'        => isset($state['visibility']) ? (string) $state['visibility'] : '',
                                    'protectiveHold'    => isset($row['protective_hold']) ? (string) $row['protective_hold'] : '',
                                    'withdrawalStatus'  => isset($row['withdrawal_request_status']) ? (string) $row['withdrawal_request_status'] : '',
                                    'updatedAt'         => isset($state['updated_at']) ? (string) $state['updated_at'] : '',
                                    'needles'           => $safeguard_needles,
                                ),
                                JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                            );
                        ?>;
                        </script>
                    <?php endif; ?>

                    <details class="nc-mr-pub__recovery"<?php echo ($show_review_all && $reviewing !== null) ? ' open' : ''; ?>>
                        <summary>Restore Original Letter</summary>
                        <p class="nc-mr-pub__preview-note">Undo all edits and return to the letter as it was originally submitted. If the letter has already been published, the published version will remain unchanged.</p>
                        <form
                            class="nc-mr-pub__copy"
                            method="post"
                            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                            onsubmit="return window.confirm('Restore the original letter?\nAll edits to this draft will be lost.');"
                        >
                            <?php wp_nonce_field('noelclark_v1_mail_room_publication_copy_' . $mr_ref); ?>
                            <input type="hidden" name="action" value="noelclark_v1_mail_room_copy_publication_original">
                            <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                            <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                            <button type="submit" class="btn">Restore original into draft</button>
                        </form>
                        <?php if ($show_review_all) : ?>
                            <details class="nc-mr-pub__review-all"<?php echo ($reviewing !== null) ? ' open' : ''; ?>>
                                <summary>Review All</summary>
                                <p class="nc-mr-pub__preview-note">Preview previous versions without changing the published letter.</p>
                                <form class="nc-mr-pub__review-pick" method="get" action="">
                                    <input type="hidden" name="page" value="<?php echo esc_attr(NOELCLARK_V1_MAIL_ROOM_ADMIN_PAGE_SLUG); ?>">
                                    <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                                    <?php
                                    $review_filters = isset($parsed['filters']) && is_array($parsed['filters'])
                                        ? $parsed['filters']
                                        : array(
                                            'status' => '',
                                            'share'  => '',
                                            'ref'    => '',
                                        );
                                    $review_page = isset($parsed['page']) ? (int) $parsed['page'] : 1;
                                    foreach (noelclark_v1_mail_room_admin_context_args($review_filters, $review_page) as $ctx_key => $ctx_value) {
                                        if ($ctx_value === '' || $ctx_value === null || ($ctx_key === 'paged' && (int) $ctx_value <= 1)) {
                                            continue;
                                        }

                                        echo '<input type="hidden" name="' . esc_attr((string) $ctx_key) . '" value="' . esc_attr((string) $ctx_value) . '">';
                                    }
                                    ?>
                                    <label class="eyebrow" for="nc-mr-pub-rev">Letter versions</label>
                                    <select id="nc-mr-pub-rev" name="pub_rev" onchange="this.form.submit()">
                                        <option value=""><?php echo esc_html('Choose a version…'); ?></option>
                                        <?php foreach ($review_choices as $choice) : ?>
                                            <option
                                                value="<?php echo esc_attr((string) $choice['key']); ?>"
                                                title="<?php echo esc_attr((string) $choice['label']); ?>"
                                                <?php selected($selected_revision, (string) $choice['key']); ?>
                                            >
                                                <?php echo esc_html((string) $choice['label']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript><button type="submit" class="btn">Show version</button></noscript>
                                </form>
                                <?php if (is_array($reviewing)) : ?>
                                    <div class="nc-mr-pub__review-panel" aria-live="polite">
                                        <p class="eyebrow"><?php echo esc_html((string) $reviewing['label']); ?></p>
                                        <?php
                                        $review_title = trim((string) $reviewing['title']);
                                        $generic_title = function_exists('noelclark_v1_mail_room_publication_safe_title_fallback')
                                            ? noelclark_v1_mail_room_publication_safe_title_fallback()
                                            : 'A letter';
                                        if ($review_title !== '' && strcasecmp($review_title, $generic_title) !== 0) :
                                            ?>
                                            <p class="nc-mr-pub__preview-title"><?php echo esc_html($review_title); ?></p>
                                        <?php endif; ?>
                                        <?php if ($v5_ready && trim((string) $reviewing['recipient_public']) !== '') : ?>
                                            <p class="nc-mr-pub__preview-note"><?php echo esc_html('Recipient: ' . (string) $reviewing['recipient_public']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($v5_ready) : ?>
                                            <p class="nc-mr-pub__preview-note"><?php
                                                $review_cdate = trim((string) $reviewing['correspondence_date']);
                                                echo esc_html(
                                                    'Correspondence date: '
                                                    . (
                                                        $review_cdate !== '' && function_exists('noelclark_v1_mail_room_correspondence_date_public_label')
                                                            ? noelclark_v1_mail_room_correspondence_date_public_label($review_cdate)
                                                            : 'Undated'
                                                    )
                                                );
                                            ?></p>
                                        <?php endif; ?>
                                        <div class="nc-mr-pub__review-body"><?php echo nl2br(esc_html((string) $reviewing['body'])); ?></div>
                                        <form
                                            class="nc-mr-pub__copy"
                                            method="post"
                                            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                                            onsubmit="return window.confirm('Copy this version into the draft?\nThe live public letter will stay unchanged.');"
                                        >
                                            <?php wp_nonce_field('noelclark_v1_mail_room_publication_restore_revision_' . $mr_ref); ?>
                                            <input type="hidden" name="action" value="noelclark_v1_mail_room_restore_publication_revision">
                                            <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                                            <input type="hidden" name="revision_key" value="<?php echo esc_attr((string) $reviewing['key']); ?>">
                                            <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                                            <button type="submit" class="btn">Restore this version into draft</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </details>
                        <?php endif; ?>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($can_approve) : ?>
            <div class="nc-mr-pub__confirm" hidden data-nc-mr-pub-confirm>
                <p class="nc-mr-pub__confirm-text"><?php echo esc_html('Preview the public version above. Confirm publishes this exact version. Cancel leaves the live letter unchanged.'); ?></p>
                <div class="nc-mr-admin__status-confirm-actions">
                    <button type="button" class="btn" data-nc-mr-pub-confirm-submit><?php echo esc_html($publish_action['confirm']); ?></button>
                    <button type="button" class="btn ghost" data-nc-mr-pub-confirm-cancel><?php echo esc_html('Cancel'); ?></button>
                </div>
            </div>
            <form class="nc-mr-pub__approve" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-nc-mr-pub-approve-form>
                <?php wp_nonce_field('noelclark_v1_mail_room_publication_approve_' . $mr_ref); ?>
                <input type="hidden" name="action" value="noelclark_v1_mail_room_approve_publication">
                <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                <input type="hidden" name="draft_title" value="<?php echo esc_attr($draft_title); ?>">
                <input type="hidden" name="draft_published_on" value="<?php echo esc_attr((string) $state['draft_published_on']); ?>">
                <?php if ($v5_ready) : ?>
                    <input type="hidden" name="draft_recipient_public" id="nc-mr-pub-approve-recipient" value="<?php echo esc_attr($draft_recipient !== '' ? $draft_recipient : $current_public_recipient); ?>">
                    <input type="hidden" name="draft_correspondence_date" value="<?php echo esc_attr($draft_cdate); ?>">
                <?php else : ?>
                    <input type="hidden" name="draft_recipient_public" value="">
                    <input type="hidden" name="draft_correspondence_date" value="">
                <?php endif; ?>
                <textarea class="nc-mr-pub__approve-body" name="draft_body" hidden><?php echo esc_textarea($draft_body); ?></textarea>
                <input type="hidden" name="pub_confirm_token" id="nc-mr-pub-confirm-token" value="<?php echo esc_attr($confirm_token); ?>">
                <button type="submit" class="btn" id="nc-mr-pub-publish" hidden><?php echo esc_html($publish_action['label']); ?></button>
            </form>
            <script>
            (function () {
              var review = document.getElementById("nc-mr-pub-body");
              var form = document.querySelector("[data-nc-mr-pub-approve-form]");
              var confirmBox = document.querySelector("[data-nc-mr-pub-confirm]");
              var section = document.querySelector(".nc-mr-admin__publication");
              if (!form) {
                return;
              }
              var sync = function () {
                if (!review) {
                  return;
                }
                var bodyField = form.querySelector('textarea[name="draft_body"]');
                if (bodyField) {
                  bodyField.value = review.value;
                }
                var recipient = document.getElementById("nc-mr-pub-recipient");
                var approveRecipient = document.getElementById("nc-mr-pub-approve-recipient");
                if (recipient && approveRecipient) {
                  approveRecipient.value = recipient.value;
                }
                var cdate = document.getElementById("nc-mr-pub-cdate");
                var draftCdate = form.querySelector('input[name="draft_correspondence_date"]');
                if (cdate && draftCdate) {
                  draftCdate.value = cdate.value;
                }
              };
              if (review) {
                review.addEventListener("input", sync);
              }
              form.addEventListener("submit", sync);
              window.ncMrActivatePublishConfirm = function () {
                sync();
                if (section) {
                  section.classList.add("is-publish-confirm");
                  if (section.scrollIntoView) {
                    section.scrollIntoView({ behavior: "smooth", block: "start" });
                  }
                }
                if (confirmBox) {
                  confirmBox.hidden = false;
                  var submitBtn = confirmBox.querySelector("[data-nc-mr-pub-confirm-submit]");
                  if (submitBtn) {
                    window.setTimeout(function () { submitBtn.focus(); }, 120);
                  }
                }
              };
              window.ncMrCancelPublishConfirm = function () {
                if (section) {
                  section.classList.remove("is-publish-confirm");
                }
                if (confirmBox) {
                  confirmBox.hidden = true;
                }
              };
              if (confirmBox) {
                confirmBox.addEventListener("click", function (event) {
                  var submit = event.target.closest("[data-nc-mr-pub-confirm-submit]");
                  var cancel = event.target.closest("[data-nc-mr-pub-confirm-cancel]");
                  if (cancel) {
                    event.preventDefault();
                    window.ncMrCancelPublishConfirm();
                    return;
                  }
                  if (submit) {
                    event.preventDefault();
                    if (submit.getAttribute("data-nc-mr-busy") === "1") {
                      return;
                    }
                    submit.setAttribute("data-nc-mr-busy", "1");
                    sync();
                    var ready = (typeof window.ncMrPreparePublishConfirm === "function")
                      ? window.ncMrPreparePublishConfirm()
                      : Promise.resolve(true);
                    ready.then(function (ok) {
                      if (!ok) {
                        submit.removeAttribute("data-nc-mr-busy");
                        return;
                      }
                      form.setAttribute("data-nc-mr-confirm-ready", "1");
                      if (typeof form.requestSubmit === "function") {
                        form.requestSubmit();
                      } else {
                        form.submit();
                      }
                    });
                  }
                });
              }
              document.addEventListener("keydown", function (event) {
                if (event.key === "Escape") {
                  window.ncMrCancelPublishConfirm();
                }
              });
            })();
            </script>
        <?php elseif ($byline === '' && !$ephemeral) : ?>
            <p class="nc-mr-pub__permission">Publish is unavailable under current permission.</p>
        <?php endif; ?>

        <?php if (!$ephemeral && (string) $state['visibility'] === 'approved') : ?>
            <form class="nc-mr-pub__unpublish" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" hidden>
                <?php wp_nonce_field('noelclark_v1_mail_room_publication_unpublish_' . $mr_ref); ?>
                <input type="hidden" name="action" value="noelclark_v1_mail_room_unpublish_publication">
                <input type="hidden" name="mr" value="<?php echo esc_attr($mr_ref); ?>">
                <?php noelclark_v1_mail_room_admin_render_return_inputs($parsed); ?>
                <textarea id="nc-mr-pub-reason" class="nc-mr-pub__reason" name="unpublish_reason" rows="2" hidden></textarea>
            </form>
        <?php endif; ?>
    </section>
    <?php
}
