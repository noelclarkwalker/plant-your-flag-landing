<?php
/**
 * Commercial publication eligibility (derived; private admin only).
 *
 * Eligibility follows accepted Submission Terms, operative sharing permission,
 * documented subsequent authorization, and protective restrictions.
 * No separate writer commercial-permission question. No duplicate rights flag.
 * Does not activate Terms. Does not grant rights by editorial status alone.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Event type for a documented commercial authorization grant.
 *
 * Recording this event requires documented evidence fields. There is no
 * status-toggle that invents legal authorization.
 */
const NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED = 'commercial_authorization_documented';

/**
 * Commercial indicator values (private admin only).
 *
 * @return array<string, string> Stored key => owner-facing label.
 */
function noelclark_v1_mail_room_commercial_publication_labels() {
    return array(
        'authorized'                     => 'Authorized',
        'not_authorized'                 => 'Not authorized',
        'additional_permission_required' => 'Additional permission required',
    );
}

/**
 * Runtime Terms versions that grant commercial publication eligibility.
 *
 * Intentionally empty while prod1 remains active and no revised commercial
 * Terms version has been registered and activated. Never include synthetic
 * offline fixtures here.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_commercial_capable_terms_versions() {
    return array();
}

/**
 * Offline-only commercial Terms fixtures (never used in deployed runtime).
 *
 * Enabled only when NOELCLARK_V1_MAIL_ROOM_OFFLINE_COMMERCIAL_TERMS_FIXTURES
 * is defined true by the offline harness before this file loads.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_commercial_offline_terms_fixtures() {
    if (
        !defined('NOELCLARK_V1_MAIL_ROOM_OFFLINE_COMMERCIAL_TERMS_FIXTURES')
        || NOELCLARK_V1_MAIL_ROOM_OFFLINE_COMMERCIAL_TERMS_FIXTURES !== true
    ) {
        return array();
    }

    return array(
        'mail-room-submission-terms-SYNTHETIC-commercial-offline',
    );
}

/**
 * Whether an accepted Terms version grants commercial publication eligibility.
 *
 * @param mixed $version Stored legal_document_version.
 * @return bool
 */
function noelclark_v1_mail_room_terms_grants_commercial_publication($version) {
    $version = trim((string) $version);

    if ($version === '') {
        return false;
    }

    $allow = array_merge(
        noelclark_v1_mail_room_commercial_capable_terms_versions(),
        noelclark_v1_mail_room_commercial_offline_terms_fixtures()
    );

    return in_array($version, $allow, true);
}

/**
 * Sharing tier used for commercial derivation: private | anonymous | named | unknown.
 *
 * Caps operative treatment by the original writer choice (cannot broaden).
 *
 * @param array<string, mixed> $row Submission + state.
 * @return string
 */
function noelclark_v1_mail_room_commercial_share_tier($row) {
    if (!is_array($row)) {
        return 'unknown';
    }

    $original = isset($row['sharing_choice']) ? trim((string) $row['sharing_choice']) : '';
    $operative = isset($row['operative_treatment']) && $row['operative_treatment'] !== null
        ? trim((string) $row['operative_treatment'])
        : $original;

    $map = array(
        'not_public'   => 'private',
        'private'      => 'private',
        'anonymous'    => 'anonymous',
        'named_credit' => 'named',
        'named'        => 'named',
    );

    $original_tier  = isset($map[$original]) ? $map[$original] : 'unknown';
    $operative_tier = isset($map[$operative]) ? $map[$operative] : 'unknown';

    if ($original_tier === 'unknown' && $operative_tier === 'unknown') {
        return 'unknown';
    }

    $rank = array(
        'private'   => 0,
        'anonymous' => 1,
        'named'     => 2,
        'unknown'   => -1,
    );

    $o_rank = isset($rank[$original_tier]) ? $rank[$original_tier] : -1;
    $e_rank = isset($rank[$operative_tier]) ? $rank[$operative_tier] : -1;

    if ($o_rank < 0) {
        return $operative_tier === 'unknown' ? 'unknown' : $operative_tier;
    }

    // Operative may only restrict, never expand past original.
    if ($e_rank < 0 || $e_rank > $o_rank) {
        return $original_tier;
    }

    return $operative_tier;
}

/**
 * Decode an event payload array.
 *
 * @param array<string, mixed> $event Event row.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_commercial_event_payload($event) {
    if (!is_array($event)) {
        return array();
    }

    if (isset($event['payload']) && is_array($event['payload'])) {
        return $event['payload'];
    }

    if (isset($event['payload_json'])) {
        $decoded = json_decode((string) $event['payload_json'], true);

        return is_array($decoded) ? $decoded : array();
    }

    return array();
}

/**
 * Whether one event is a trustworthy documented commercial grant.
 *
 * Fail closed: nonempty evidence_source alone is insufficient. Requires
 * commercial scope, a timestamp, and (when expected) matching mr_id.
 *
 * @param array<string, mixed> $event          Event row.
 * @param int|null             $expected_mr_id Required submission id when known.
 * @return bool
 */
function noelclark_v1_mail_room_commercial_event_is_trusted_grant($event, $expected_mr_id = null) {
    if (!is_array($event)) {
        return false;
    }

    $type = isset($event['event_type']) ? (string) $event['event_type'] : '';

    if ($type !== NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED) {
        return false;
    }

    if ($expected_mr_id !== null) {
        $event_mr = isset($event['mr_id']) ? (int) $event['mr_id'] : 0;

        if ($event_mr < 1 || $event_mr !== (int) $expected_mr_id) {
            return false;
        }
    }

    $payload  = noelclark_v1_mail_room_commercial_event_payload($event);
    $evidence = isset($payload['evidence_source']) ? trim((string) $payload['evidence_source']) : '';
    $scope    = isset($payload['granted_scope']) ? trim((string) $payload['granted_scope']) : '';
    $recorded = isset($payload['recorded_at']) ? trim((string) $payload['recorded_at']) : '';

    if ($recorded === '' && isset($event['created_at'])) {
        $recorded = trim((string) $event['created_at']);
    }

    if ($evidence === '' || strlen($evidence) < 8) {
        return false;
    }

    // Fail closed unless scope explicitly names commercial publication.
    if ($scope !== 'commercial_publication' && $scope !== 'commercial') {
        return false;
    }

    if ($recorded === '') {
        return false;
    }

    return true;
}

/**
 * Whether events contain a trustworthy documented commercial authorization grant.
 *
 * @param array<int, array<string, mixed>>|null $events         Event rows.
 * @param int|null                              $expected_mr_id Submission id when known.
 * @return bool
 */
function noelclark_v1_mail_room_commercial_has_documented_grant($events, $expected_mr_id = null) {
    if (!is_array($events)) {
        return false;
    }

    foreach ($events as $event) {
        if (noelclark_v1_mail_room_commercial_event_is_trusted_grant($event, $expected_mr_id)) {
            return true;
        }
    }

    return false;
}

/**
 * Whether protective conditions block treating eligibility as currently Authorized.
 *
 * @param array<string, mixed> $row Submission + state.
 * @return bool
 */
function noelclark_v1_mail_room_commercial_has_protective_block($row) {
    if (!is_array($row)) {
        return true;
    }

    $withdrawal = isset($row['withdrawal_request_status']) ? trim((string) $row['withdrawal_request_status']) : '';

    $pending_withdrawal = 'pending';

    if (defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING')) {
        $pending_withdrawal = (string) NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING;
    }

    if ($withdrawal === 'pending' || $withdrawal === $pending_withdrawal) {
        return true;
    }

    $hold = isset($row['protective_hold']) && $row['protective_hold'] !== null
        ? trim((string) $row['protective_hold'])
        : '';

    if ($hold !== '') {
        return true;
    }

    if (!empty($row['pending_permission_request']) && is_array($row['pending_permission_request'])) {
        $pending = $row['pending_permission_request'];
        $wanted  = isset($pending['wanted_treatment']) ? (string) $pending['wanted_treatment'] : '';
        $wanted  = $wanted !== '' ? $wanted : (isset($pending['requested_treatment']) ? (string) $pending['requested_treatment'] : '');

        if ($wanted === 'not_public' || $wanted === 'private' || $wanted === 'anonymous') {
            return true;
        }
    }

    if (!empty($row['pending_reducing_permission'])) {
        return true;
    }

    return false;
}

/**
 * Authoritative commercial publication status for detail and inbox filter.
 *
 * @param array<string, mixed>                  $row    Submission + state.
 * @param array<int, array<string, mixed>>|null $events Events for this submission (or null).
 * @return array{status: string, label: string, reason: string}
 */
function noelclark_v1_mail_room_commercial_publication_status($row, $events = null) {
    $labels = noelclark_v1_mail_room_commercial_publication_labels();
    $result = array(
        'status' => 'not_authorized',
        'label'  => $labels['not_authorized'],
        'reason' => 'missing',
    );

    if (!is_array($row)) {
        return $result;
    }

    $tier = noelclark_v1_mail_room_commercial_share_tier($row);

    if ($tier === 'private') {
        $result['reason'] = 'private_permission';

        return $result;
    }

    if ($tier === 'unknown') {
        $result['status'] = 'additional_permission_required';
        $result['label']  = $labels['additional_permission_required'];
        $result['reason'] = 'unknown_permission';

        return $result;
    }

    if (noelclark_v1_mail_room_commercial_has_protective_block($row)) {
        $result['status'] = 'additional_permission_required';
        $result['label']  = $labels['additional_permission_required'];
        $result['reason'] = 'protective_pending';

        return $result;
    }

    $version = isset($row['legal_document_version']) ? trim((string) $row['legal_document_version']) : '';
    $terms_ok = noelclark_v1_mail_room_terms_grants_commercial_publication($version);
    $mr_id = isset($row['mr_id']) ? (int) $row['mr_id'] : (isset($row['id']) ? (int) $row['id'] : null);
    $documented = noelclark_v1_mail_room_commercial_has_documented_grant(
        $events,
        ($mr_id !== null && $mr_id > 0) ? $mr_id : null
    );

    if ($terms_ok || $documented) {
        $result['status'] = 'authorized';
        $result['label']  = $labels['authorized'];
        $result['reason'] = $terms_ok ? 'expanded_terms' : 'documented_grant';

        return $result;
    }

    $result['status'] = 'additional_permission_required';
    $result['label']  = $labels['additional_permission_required'];
    $result['reason'] = ($version === '') ? 'missing_terms' : 'legacy_or_noncommercial_terms';

    return $result;
}

/**
 * Owner-facing filter options for commercial publication.
 *
 * @return array<string, string>
 */
function noelclark_v1_mail_room_admin_commercial_filter_answers() {
    return noelclark_v1_mail_room_commercial_publication_labels();
}

/**
 * Whether the active submit Terms version should show the commercial notice.
 *
 * @param string $active_version Active NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION.
 * @return bool
 */
function noelclark_v1_mail_room_commercial_submission_notice_active($active_version) {
    return noelclark_v1_mail_room_terms_grants_commercial_publication($active_version);
}

/**
 * Approved submission notice wording (display only when commercial Terms active).
 *
 * @return string
 */
function noelclark_v1_mail_room_commercial_submission_notice_text() {
    return 'By submitting, you agree that letters authorized for public sharing may be considered for and, if selected, published, reproduced and distributed on NoelClark.com and in future publications, projects, exhibitions and other creative works, including but not limited to commercially distributed works, subject to your selected sharing and attribution preferences and the Submission Terms.';
}

/**
 * Future documented commercial authorization workflow (inactive; planning only).
 *
 * Smallest safe integration with existing request/event architecture:
 * 1. Owner records an author/admin request note with evidence (written permission,
 *    date, scope, attribution limits) using the existing request UI once approved.
 * 2. A dedicated event type commercial_authorization_documented is appended with
 *    payload keys: evidence_source, granted_scope=commercial_publication,
 *    attribution_mode, restrictions, recorded_at, recorded_by.
 * 3. Derivation reads that event (trusted grant checks) and still applies later
 *    restrictive operative permission, withdrawal, and protective holds.
 * 4. Withdrawal or restrictive permission after the grant moves status off Authorized.
 * 5. No status toggle. No DB column. Do not activate the recording control until
 *    evidence/legal requirements are owner-approved.
 *
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_commercial_documented_authorization_plan() {
    return array(
        'active' => false,
        'event_type' => NOELCLARK_V1_MAIL_ROOM_EVENT_COMMERCIAL_AUTHORIZATION_DOCUMENTED,
        'required_payload' => array(
            'evidence_source',
            'granted_scope',
            'recorded_at',
        ),
        'optional_payload' => array(
            'attribution_mode',
            'restrictions',
            'recorded_by',
        ),
        'notes' => 'Inactive planning helper only. Does not write events.',
    );
}
