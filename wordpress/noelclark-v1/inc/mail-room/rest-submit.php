<?php
/**
 * Mail Room letter-submit REST adapter.
 *
 * Thin public POST endpoint that maps JSON into
 * noelclark_v1_mail_room_accept_letter(). Does not change accept rules.
 * Does not send mail inline; notification remains queued by the accept service.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var string REST namespace. */
const NOELCLARK_V1_MAIL_ROOM_REST_NAMESPACE = 'noelclark/v1';

/** @var string REST route (relative to namespace). */
const NOELCLARK_V1_MAIL_ROOM_REST_SUBMIT_ROUTE = '/mail-room/submit';

/** @var string Nonce action for Mail Room letter submit. */
const NOELCLARK_V1_MAIL_ROOM_SUBMIT_NONCE_ACTION = 'noelclark_v1_mail_room_letter_submit';

/**
 * Submission Terms version accepted by the runtime.
 *
 * Must match wp_nc_legal_documents.version_label for doc_type
 * mail_room_submission_terms (seeded by seed-submission-terms-prod.php).
 * Server-enforced (client cannot override).
 */
const NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION = 'mail-room-submission-terms-2026-10-11-prod1';

/**
 * Build a public Mail Room form nonce that is not bound to WP user/session.
 *
 * wp_create_nonce() hashes the current user id and session token. That breaks
 * the owner workflow where the public Mail Room HTML is rendered for a
 * logged-in admin (after visiting the inbox) but the public REST POST omits
 * X-WP-Nonce — WordPress then forces the REST user to 0, so user-scoped
 * verification fails as nonce_error. Public letter/questionnaire CSRF only
 * needs a time-limited site secret token from the rendered form.
 *
 * @param string $action Nonce action.
 * @return string
 */
function noelclark_v1_mail_room_create_public_form_nonce($action) {
    $action = is_string($action) ? $action : '';
    $tick   = function_exists('wp_nonce_tick') ? (int) wp_nonce_tick() : 0;

    return substr(wp_hash($tick . '|' . $action . '|mail-room-public', 'nonce'), -12, 10);
}

/**
 * Verify a public Mail Room form nonce (current or previous tick).
 *
 * @param string $nonce  Candidate nonce.
 * @param string $action Nonce action.
 * @return bool
 */
function noelclark_v1_mail_room_verify_public_form_nonce($nonce, $action) {
    if (!is_string($nonce) || $nonce === '' || !is_string($action) || $action === '') {
        return false;
    }

    if (!function_exists('wp_nonce_tick') || !function_exists('wp_hash')) {
        return false;
    }

    $tick = (int) wp_nonce_tick();

    foreach (array($tick, $tick - 1) as $candidate_tick) {
        if ($candidate_tick < 1) {
            continue;
        }

        $expected = substr(wp_hash($candidate_tick . '|' . $action . '|mail-room-public', 'nonce'), -12, 10);

        if (hash_equals($expected, $nonce)) {
            return true;
        }
    }

    return false;
}

/**
 * Register Mail Room REST routes.
 *
 * @return void
 */
function noelclark_v1_mail_room_register_rest_routes() {
    register_rest_route(
        NOELCLARK_V1_MAIL_ROOM_REST_NAMESPACE,
        NOELCLARK_V1_MAIL_ROOM_REST_SUBMIT_ROUTE,
        array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => 'noelclark_v1_mail_room_rest_submit_letter',
            'permission_callback' => '__return_true',
        )
    );
}
add_action('rest_api_init', 'noelclark_v1_mail_room_register_rest_routes');

/**
 * Localized frontend config for Mail Room submit.
 *
 * @return array<string, string>
 */
function noelclark_v1_mail_room_submit_frontend_config() {
    $commercial_notice = function_exists('noelclark_v1_mail_room_commercial_submission_notice_active')
        ? noelclark_v1_mail_room_commercial_submission_notice_active(NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION)
        : false;

    return array(
        'submitUrl'               => esc_url_raw(
            rest_url(NOELCLARK_V1_MAIL_ROOM_REST_NAMESPACE . NOELCLARK_V1_MAIL_ROOM_REST_SUBMIT_ROUTE)
        ),
        'nonce'                   => noelclark_v1_mail_room_create_public_form_nonce(
            NOELCLARK_V1_MAIL_ROOM_SUBMIT_NONCE_ACTION
        ),
        // Localized for compatibility only. Public submit JS must not send
        // X-WP-Nonce; a stale wp_rest nonce with admin cookies yields
        // rest_cookie_invalid_nonce before Mail Room validation runs.
        'restNonce'               => wp_create_nonce('wp_rest'),
        'legalDocumentVersion'    => NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION,
        'commercialNoticeEnabled' => $commercial_notice ? '1' : '',
        'commercialNoticeText'    => function_exists('noelclark_v1_mail_room_commercial_submission_notice_text')
            ? noelclark_v1_mail_room_commercial_submission_notice_text()
            : '',
    );
}

/**
 * Map REST JSON into the internal accept_letter input array.
 *
 * @param WP_REST_Request $request Request.
 * @return array{ok: true, input: array<string, mixed>}|array{ok: false, code: string, status: int}
 */
function noelclark_v1_mail_room_rest_map_submit_input(WP_REST_Request $request) {
    $params = $request->get_json_params();

    if (!is_array($params)) {
        return array(
            'ok'     => false,
            'code'   => 'invalid_json',
            'status' => 400,
        );
    }

    $nonce = '';

    if (isset($params['nonce']) && is_string($params['nonce'])) {
        $nonce = $params['nonce'];
    } else {
        $header = $request->get_header('x_noelclark_mail_room_nonce');

        if (is_string($header)) {
            $nonce = $header;
        }
    }

    if ($nonce === '' || !noelclark_v1_mail_room_verify_public_form_nonce($nonce, NOELCLARK_V1_MAIL_ROOM_SUBMIT_NONCE_ACTION)) {
        return array(
            'ok'     => false,
            'code'   => 'nonce_error',
            'status' => 403,
        );
    }

    $string_keys = array(
        'idempotency_key',
        'letter_body',
        'sharing_choice',
        'public_credit',
        'display_name',
        'email',
    );

    $input = array();
    $recipient_active = NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION === NOELCLARK_V1_MAIL_ROOM_RECIPIENT_TERMS_VERSION;
    $date_active      = defined('NOELCLARK_V1_MAIL_ROOM_CORRESPONDENCE_DATE_TERMS_VERSION')
        && NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION === NOELCLARK_V1_MAIL_ROOM_CORRESPONDENCE_DATE_TERMS_VERSION;

    foreach (noelclark_v1_mail_room_recipient_payload_keys() as $recipient_key) {
        $present = array_key_exists($recipient_key, $params);

        if (!$recipient_active && $present) {
            return array(
                'ok'     => false,
                'code'   => 'validation_error',
                'status' => 400,
            );
        }

        if ($recipient_active && (!$present || !is_string($params[$recipient_key]))) {
            return array(
                'ok'     => false,
                'code'   => 'validation_error',
                'status' => 400,
            );
        }
    }

    foreach (noelclark_v1_mail_room_correspondence_date_payload_keys() as $date_key) {
        $present = array_key_exists($date_key, $params);

        if (!$date_active && $present) {
            return array(
                'ok'     => false,
                'code'   => 'validation_error',
                'status' => 400,
            );
        }

        if ($date_active && $present && !is_string($params[$date_key])) {
            return array(
                'ok'     => false,
                'code'   => 'validation_error',
                'status' => 400,
            );
        }
    }

    foreach ($string_keys as $key) {
        if (!array_key_exists($key, $params) || !is_string($params[$key])) {
            return array(
                'ok'     => false,
                'code'   => 'validation_error',
                'status' => 400,
            );
        }

        $input[$key] = $params[$key];
    }

    if ($recipient_active) {
        foreach (noelclark_v1_mail_room_recipient_payload_keys() as $recipient_key) {
            $input[$recipient_key] = $params[$recipient_key];
        }
    }

    if ($date_active) {
        // Optional: missing key treated as empty Undated intent once Terms are active.
        $input['correspondence_date'] = array_key_exists('correspondence_date', $params)
            ? (string) $params['correspondence_date']
            : '';
    }

    // Server-enforced Terms version — ignore any client-supplied value.
    $input['legal_document_version'] = NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION;

    $input['age_attested']   = !empty($params['age_attested']);
    $input['terms_accepted'] = !empty($params['terms_accepted']);

    if (!$input['age_attested'] || !$input['terms_accepted']) {
        return array(
            'ok'     => false,
            'code'   => 'validation_error',
            'status' => 400,
        );
    }

    return array(
        'ok'    => true,
        'input' => $input,
    );
}

/**
 * Map accept_letter failure codes to HTTP status.
 *
 * @param string $code Backend code.
 * @return int
 */
function noelclark_v1_mail_room_rest_status_for_code($code) {
    switch ($code) {
        case 'validation_error':
        case 'invalid_json':
            return 400;
        case 'nonce_error':
            return 403;
        case 'legal_document_unavailable':
            return 503;
        case 'storage_error':
            return 500;
        default:
            return 500;
    }
}

/**
 * REST callback: accept a Mail Room letter.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function noelclark_v1_mail_room_rest_submit_letter(WP_REST_Request $request) {
    if (!function_exists('noelclark_v1_mail_room_accept_letter')) {
        return new WP_REST_Response(
            array(
                'ok'   => false,
                'code' => 'service_unavailable',
            ),
            503
        );
    }

    $mapped = noelclark_v1_mail_room_rest_map_submit_input($request);

    if (empty($mapped['ok'])) {
        return new WP_REST_Response(
            array(
                'ok'   => false,
                'code' => isset($mapped['code']) ? $mapped['code'] : 'validation_error',
            ),
            isset($mapped['status']) ? (int) $mapped['status'] : 400
        );
    }

    $result = noelclark_v1_mail_room_accept_letter($mapped['input']);

    if (empty($result['ok'])) {
        $code = isset($result['code']) ? (string) $result['code'] : 'storage_error';

        return new WP_REST_Response(
            array(
                'ok'   => false,
                'code' => $code,
            ),
            noelclark_v1_mail_room_rest_status_for_code($code)
        );
    }

    // association_token is returned only as the short-lived post-success
    // questionnaire handoff credential. Frontend must keep it in memory only:
    // never display, URL-encode, log, or persist in browser storage.
    $response = array(
        'ok'          => true,
        'replay'      => !empty($result['replay']),
        'mr_ref'      => isset($result['mr_ref']) ? (string) $result['mr_ref'] : '',
        'accepted_at' => isset($result['accepted_at']) ? (string) $result['accepted_at'] : '',
    );

    if (
        isset($result['association_token'])
        && is_string($result['association_token'])
        && $result['association_token'] !== ''
    ) {
        $response['association_token'] = $result['association_token'];
    }

    return new WP_REST_Response($response, 200);
}
