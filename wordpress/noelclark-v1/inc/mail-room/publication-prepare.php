<?php
/**
 * Automatic public-version preparation for eligible Mail Room letters.
 *
 * Always loaded so REST accept can prepare drafts after COMMIT without a
 * wp-admin bootstrap. Reuses the existing publication store writers. Does not
 * publish. Failures never undo accepted correspondence.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Privacy-safe operational log for preparation.
 *
 * @param string $class Stable class.
 * @return void
 */
function noelclark_v1_mail_room_publication_prepare_log($class) {
    if (function_exists('noelclark_v1_mail_room_admin_log')) {
        noelclark_v1_mail_room_admin_log($class);

        return;
    }

    error_log('mail_room_publication ' . $class);
}

/**
 * Internal publication row load. No capability check.
 *
 * @param string $mr_ref Normalized reference.
 * @return array{ok: true, mr_id: int, letter_body: string, state: array<string, mixed>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_publication_row_load($mr_ref) {
    global $wpdb;

    $submissions  = noelclark_v1_mail_room_table('mr_submissions');
    $publications = noelclark_v1_mail_room_table('mr_publications');
    $extra        = '';

    if (
        function_exists('noelclark_v1_mail_room_admin_publication_v5_columns_ready')
        && noelclark_v1_mail_room_admin_publication_v5_columns_ready()
    ) {
        $extra = ', p.draft_correspondence_date, p.live_correspondence_date, '
            . 'p.draft_recipient_public, p.live_recipient_public';
    }

    $row = $wpdb->get_row(
        $wpdb->prepare(
            'SELECT s.id AS mr_id, s.letter_body, p.public_slug, p.draft_title, p.draft_body, '
            . 'p.draft_published_on, p.live_title, p.live_body, p.live_published_on, '
            . 'p.live_approval_mode, p.visibility, p.audience, p.unpublished_reason, '
            . 'p.permission_hold_reason, p.approved_at, p.updated_at'
            . $extra . ' '
            . "FROM {$submissions} s "
            . "LEFT JOIN {$publications} p ON p.mr_id = s.id "
            . 'WHERE s.mr_ref = %s LIMIT 1',
            $mr_ref
        ),
        ARRAY_A
    );

    if ($row === null && $wpdb->last_error !== '') {
        noelclark_v1_mail_room_publication_prepare_log('publication_read_error');

        return array(
            'ok'   => false,
            'code' => 'storage',
        );
    }

    if (!is_array($row) || !isset($row['mr_id'])) {
        return array(
            'ok'   => false,
            'code' => 'not_found',
        );
    }

    $slug  = isset($row['public_slug']) && $row['public_slug'] !== null
        ? (string) $row['public_slug']
        : '';
    $state = noelclark_v1_mail_room_publication_blank($slug);

    if ($slug !== '') {
        $fields = array(
            'draft_title',
            'draft_body',
            'draft_published_on',
            'draft_correspondence_date',
            'draft_recipient_public',
            'live_title',
            'live_body',
            'live_published_on',
            'live_correspondence_date',
            'live_recipient_public',
            'live_approval_mode',
            'visibility',
            'audience',
            'unpublished_reason',
            'permission_hold_reason',
            'updated_at',
        );

        foreach ($fields as $field) {
            if (isset($row[$field]) && $row[$field] !== null) {
                $state[$field] = (string) $row[$field];
            }
        }
    }

    return array(
        'ok'          => true,
        'mr_id'       => (int) $row['mr_id'],
        'letter_body' => isset($row['letter_body']) ? (string) $row['letter_body'] : '',
        'state'       => $state,
    );
}

/**
 * Persist an automatic public draft for one accepted letter when eligible.
 *
 * Safe point: after acceptance has committed. Failures never roll back the
 * letter. Idempotent: existing drafts, live copies, and owner edits are kept.
 * Does not publish. Does not create rows for RED / ineligible permission.
 *
 * @param int $mr_id Internal letter id.
 * @return array{ok: bool, action: string, code: string, public_slug: string}
 */
function noelclark_v1_mail_room_admin_publication_prepare_for_mr_id($mr_id) {
    global $wpdb;

    $result = array(
        'ok'          => false,
        'action'      => 'skipped',
        'code'        => 'storage',
        'public_slug' => '',
    );

    $mr_id = (int) $mr_id;

    if ($mr_id < 1) {
        $result['code'] = 'not_found';

        return $result;
    }

    if (
        !function_exists('noelclark_v1_mail_room_admin_publication_insert')
        || !function_exists('noelclark_v1_mail_room_admin_publication_update_draft')
    ) {
        $result['code'] = 'store_unavailable';

        return $result;
    }

    $submissions  = noelclark_v1_mail_room_table('mr_submissions');
    $state_table  = noelclark_v1_mail_room_table('mr_state');
    $events_table = noelclark_v1_mail_room_table('mr_events');

    $row = $wpdb->get_row(
        $wpdb->prepare(
            'SELECT s.id AS mr_id, s.mr_ref, s.letter_body, s.sharing_choice, s.public_credit, '
            . 's.recipient_original, s.recipient_display_choice, s.recipient_public_wording, '
            . 'st.editorial_status, st.operative_treatment, st.operative_public_credit, '
            . 'st.withdrawal_request_status, st.operative_recipient_display, '
            . 'st.operative_recipient_wording, st.protective_hold '
            . "FROM {$submissions} s "
            . "INNER JOIN {$state_table} st ON st.mr_id = s.id "
            . 'WHERE s.id = %d LIMIT 1',
            $mr_id
        ),
        ARRAY_A
    );

    if (!is_array($row) || !isset($row['mr_ref'])) {
        $result['code'] = ($wpdb->last_error !== '') ? 'storage' : 'not_found';

        return $result;
    }

    $event_rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT event_type, payload_json, created_at FROM {$events_table} WHERE mr_id = %d ORDER BY id ASC",
            $mr_id
        ),
        ARRAY_A
    );

    if (!is_array($event_rows)) {
        $event_rows = array();
    }

    $permission = function_exists('noelclark_v1_mail_room_public_effective_permission')
        ? noelclark_v1_mail_room_public_effective_permission($row, $event_rows)
        : array('mode' => 'no', 'credit' => '');
    $mode = isset($permission['mode']) ? (string) $permission['mode'] : 'no';

    if (!noelclark_v1_mail_room_publication_eligible_for_prepare($mode)) {
        $result['ok']     = true;
        $result['action'] = 'skipped';
        $result['code']   = 'not_eligible';

        return $result;
    }

    // Protective hold / pending withdrawal already collapse mode to no above.
    // Recheck at the write boundary after loading the current publication row.

    $operative = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';

    if ($operative === '') {
        $default_operative = noelclark_v1_mail_room_publication_default_operative_recipient($row);

        if ($default_operative !== '') {
            $validated = function_exists('noelclark_v1_mail_room_operative_recipient_validate')
                ? noelclark_v1_mail_room_operative_recipient_validate(
                    isset($row['recipient_display_choice']) ? (string) $row['recipient_display_choice'] : '',
                    isset($row['recipient_original']) ? (string) $row['recipient_original'] : '',
                    isset($row['recipient_public_wording']) ? (string) $row['recipient_public_wording'] : '',
                    $default_operative,
                    ''
                )
                : array('ok' => true);

            if (!empty($validated['ok'])) {
                $updated = $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$state_table} SET operative_recipient_display = %s, "
                        . 'operative_recipient_wording = NULL, updated_at = %s WHERE mr_id = %d '
                        . 'AND (operative_recipient_display IS NULL OR operative_recipient_display = %s)',
                        $default_operative,
                        current_time('mysql', true),
                        $mr_id,
                        ''
                    )
                );

                if ($updated !== false) {
                    $row['operative_recipient_display'] = $default_operative;
                    $row['operative_recipient_wording'] = null;
                }
            }
        }
    }

    $loaded = noelclark_v1_mail_room_publication_row_load((string) $row['mr_ref']);

    if (empty($loaded['ok'])) {
        $result['code'] = isset($loaded['code']) ? (string) $loaded['code'] : 'storage';

        return $result;
    }

    // Write-boundary recheck: permission may have changed since the first gate.
    $permission_again = function_exists('noelclark_v1_mail_room_public_effective_permission')
        ? noelclark_v1_mail_room_public_effective_permission($row, $event_rows)
        : array('mode' => 'no', 'credit' => '');
    $mode_again = isset($permission_again['mode']) ? (string) $permission_again['mode'] : 'no';

    if (!noelclark_v1_mail_room_publication_eligible_for_prepare($mode_again)) {
        $result['ok']     = true;
        $result['action'] = 'skipped';
        $result['code']   = 'not_eligible';

        return $result;
    }

    $mode = $mode_again;

    $recipient_public = function_exists('noelclark_v1_mail_room_public_recipient_display')
        ? noelclark_v1_mail_room_public_recipient_display($row)
        : 'Name Withheld';

    // Never persist privately supplied recipient identity as a public label.
    if (
        function_exists('noelclark_v1_mail_room_public_name_withheld')
        && $recipient_public !== noelclark_v1_mail_room_public_name_withheld()
    ) {
        $consent = function_exists('noelclark_v1_mail_room_recipient_consent_class')
            ? noelclark_v1_mail_room_recipient_consent_class($row)
            : 'missing';
        $operative_now = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
            ? trim((string) $row['operative_recipient_display'])
            : '';

        if ($consent !== 'authorized' || $operative_now === '' || $operative_now === 'private') {
            $recipient_public = noelclark_v1_mail_room_public_name_withheld();
        }
    }

    $correspondence = '';
    $v5_ready       = function_exists('noelclark_v1_mail_room_admin_publication_v5_columns_ready')
        && noelclark_v1_mail_room_admin_publication_v5_columns_ready();

    if (
        $v5_ready
        && isset($row['correspondence_date'])
        && $row['correspondence_date'] !== null
        && function_exists('noelclark_v1_mail_room_correspondence_date_normalize')
    ) {
        $normalized = noelclark_v1_mail_room_correspondence_date_normalize($row['correspondence_date']);
        $correspondence = is_string($normalized) ? $normalized : '';
    }

    $recipient_for_draft = $v5_ready ? $recipient_public : '';

    $proposal = noelclark_v1_mail_room_publication_prepare_proposal(
        $loaded['state'],
        isset($loaded['letter_body']) ? (string) $loaded['letter_body'] : '',
        $mode,
        $recipient_for_draft !== '' ? $recipient_for_draft : $recipient_public,
        $correspondence,
        ''
    );

    if (empty($proposal['ok'])) {
        $result['ok']     = true;
        $result['action'] = isset($proposal['action']) ? (string) $proposal['action'] : 'skipped';
        $result['code']   = isset($proposal['code']) ? (string) $proposal['code'] : 'not_eligible';

        return $result;
    }

    if ((string) $proposal['action'] !== 'prepared') {
        $result['ok']          = true;
        $result['action']      = (string) $proposal['action'];
        $result['code']        = isset($proposal['code']) ? (string) $proposal['code'] : '';
        $result['public_slug'] = noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']);

        return $result;
    }

    $now   = current_time('mysql', true);
    $state = $proposal['publication'];

    if (!$v5_ready) {
        $state['draft_correspondence_date'] = '';
        $state['draft_recipient_public']    = '';
    }

    if (noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']) === '') {
        $inserted = noelclark_v1_mail_room_admin_publication_insert($mr_id, $state, $now);

        if (empty($inserted['ok'])) {
            noelclark_v1_mail_room_publication_prepare_log('publication_prepare_error');
            $result['code'] = 'storage';

            return $result;
        }

        $result['ok']          = true;
        $result['action']      = 'prepared';
        $result['code']        = '';
        $result['public_slug'] = noelclark_v1_mail_room_publication_text($inserted['state']['public_slug']);

        return $result;
    }

    if (!noelclark_v1_mail_room_admin_publication_update_draft($mr_id, $state, $now)) {
        noelclark_v1_mail_room_publication_prepare_log('publication_prepare_error');
        $result['code'] = 'storage';

        return $result;
    }

    $result['ok']          = true;
    $result['action']      = 'prepared';
    $result['code']        = '';
    $result['public_slug'] = noelclark_v1_mail_room_publication_text($loaded['state']['public_slug']);

    return $result;
}

/**
 * Best-effort automatic preparation after accept. Never throws to the accept path.
 *
 * @param int $mr_id Internal letter id.
 * @return void
 */
function noelclark_v1_mail_room_publication_prepare_after_accept($mr_id) {
    try {
        noelclark_v1_mail_room_admin_publication_prepare_for_mr_id((int) $mr_id);
    } catch (Throwable $e) {
        noelclark_v1_mail_room_publication_prepare_log('publication_prepare_error');
    }
}

/**
 * Nonpersistent preview proposal for an eligible letter missing a stored draft.
 *
 * Merely opening a letter must not write. This builds an in-memory proposal for
 * admin preview only. Permanent slug allocation remains accept-time prepare or
 * an explicit recovery action.
 *
 * @param array<string, mixed> $row          Submission + state row.
 * @param array<string, mixed> $view         Letter view.
 * @param array<string, mixed> $loaded_state Publication load state (may be blank).
 * @param string               $letter_body  Original letter text.
 * @return array{ok: bool, ephemeral: bool, publication: array<string, mixed>, preview_id: string, code: string}
 */
function noelclark_v1_mail_room_admin_publication_ephemeral_proposal($row, $view, $loaded_state, $letter_body) {
    $result = array(
        'ok'          => false,
        'ephemeral'   => true,
        'publication' => is_array($loaded_state) ? $loaded_state : noelclark_v1_mail_room_publication_blank(''),
        'preview_id'  => '',
        'code'        => 'not_eligible',
    );

    $mode = isset($view['mode']) ? (string) $view['mode'] : 'no';

    if (!noelclark_v1_mail_room_publication_eligible_for_prepare($mode)) {
        return $result;
    }

    if (noelclark_v1_mail_room_publication_has_protected_content($result['publication'])) {
        $result['ok']        = true;
        $result['ephemeral'] = false;
        $result['code']      = 'preserved';
        $result['preview_id'] = noelclark_v1_mail_room_publication_text(
            isset($result['publication']['public_slug']) ? $result['publication']['public_slug'] : ''
        );

        return $result;
    }

    if (
        noelclark_v1_mail_room_publication_text(isset($result['publication']['public_slug']) ? $result['publication']['public_slug'] : '') !== ''
        && noelclark_v1_mail_room_publication_text(isset($result['publication']['draft_body']) ? $result['publication']['draft_body'] : '') !== ''
    ) {
        $result['ok']         = true;
        $result['ephemeral']  = false;
        $result['code']       = '';
        $result['preview_id'] = noelclark_v1_mail_room_publication_text($result['publication']['public_slug']);

        return $result;
    }

    $recipient_public = function_exists('noelclark_v1_mail_room_public_recipient_display')
        ? noelclark_v1_mail_room_public_recipient_display(is_array($row) ? $row : array())
        : 'Name Withheld';

    $proposal = noelclark_v1_mail_room_publication_prepare_proposal(
        $result['publication'],
        $letter_body,
        $mode,
        $recipient_public,
        '',
        ''
    );

    if (empty($proposal['ok']) || (string) $proposal['action'] !== 'prepared') {
        $result['code'] = isset($proposal['code']) ? (string) $proposal['code'] : 'not_eligible';

        return $result;
    }

    $mr_ref = isset($row['mr_ref']) ? (string) $row['mr_ref'] : '';
    $preview_id = 'preview-' . substr(hash('sha256', 'mail-room-ephemeral|' . $mr_ref), 0, 32);

    $result['ok']          = true;
    $result['ephemeral']   = true;
    $result['publication'] = $proposal['publication'];
    $result['preview_id']  = $preview_id;
    $result['code']        = 'ephemeral';

    return $result;
}

/**
 * Explicit recovery: persist preparation for one letter when the owner asks.
 *
 * Not used on mere detail open. Preserves existing drafts and live versions.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_publication_prepare() {
    if (!function_exists('noelclark_v1_mail_room_admin_can_read') || !noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $mr_ref = function_exists('noelclark_v1_mail_room_admin_normalize_ref')
        ? noelclark_v1_mail_room_admin_normalize_ref(
            function_exists('noelclark_v1_mail_room_admin_post_string')
                ? noelclark_v1_mail_room_admin_post_string('mr')
                : ''
        )
        : null;

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_publication_prepare_' . $mr_ref);

    $loaded = noelclark_v1_mail_room_publication_row_load($mr_ref);

    if (empty($loaded['ok'])) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    $prepared = noelclark_v1_mail_room_admin_publication_prepare_for_mr_id((int) $loaded['mr_id']);

    if (empty($prepared['ok']) || (isset($prepared['code']) && (string) $prepared['code'] === 'storage')) {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'storage');
    }

    if (isset($prepared['code']) && (string) $prepared['code'] === 'not_eligible') {
        noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'error', 'permission');
    }

    noelclark_v1_mail_room_admin_publication_redirect($mr_ref, 'prepared');
}
if (function_exists('add_action')) {
    add_action('admin_post_noelclark_v1_mail_room_prepare_publication', 'noelclark_v1_mail_room_admin_handle_publication_prepare');
    add_action(
        'admin_post_nopriv_noelclark_v1_mail_room_prepare_publication',
        function_exists('noelclark_v1_mail_room_admin_reject_publication')
            ? 'noelclark_v1_mail_room_admin_reject_publication'
            : 'noelclark_v1_mail_room_publication_prepare_log'
    );
}
