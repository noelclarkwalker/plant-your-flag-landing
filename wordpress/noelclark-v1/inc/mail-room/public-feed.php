<?php
/**
 * Public Contemporary Mail Room feed from approved publication records.
 *
 * Builds an allowlisted artifact list for the public stage. Seed correspondence
 * in mail-room-data.js stays untouched. This file never joins participants and
 * never exposes drafts, private notes, emails, mr_ref, or internal ids.
 *
 * Eligibility uses publication_public_view() plus the same protective permission
 * gates as the administrative letter view (pending withdrawal, reducing
 * permission requests, author holds, consent ceiling).
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/permission-ceiling.php';
require_once __DIR__ . '/author-request-rules.php';

/**
 * Scalar pairs from an event payload. Public feed only.
 *
 * @param mixed $payload_json Stored payload_json.
 * @return array<string, string>
 */
function noelclark_v1_mail_room_public_event_payload_pairs($payload_json) {
    if (!is_string($payload_json) || $payload_json === '') {
        return array();
    }

    $decoded = json_decode($payload_json, true);

    if (!is_array($decoded)) {
        return array();
    }

    $pairs = array();

    foreach ($decoded as $key => $value) {
        if (is_bool($value)) {
            $pairs[(string) $key] = $value ? 'true' : 'false';
        } elseif (is_scalar($value)) {
            $pairs[(string) $key] = (string) $value;
        } elseif ($value === null) {
            $pairs[(string) $key] = '';
        }
    }

    return $pairs;
}

/**
 * Normalized permission events for reduction checks. Oldest first.
 *
 * @param array<int, array<string, mixed>> $rows Event rows.
 * @return array<int, array{type: string, requested: string, outcome: string}>
 */
function noelclark_v1_mail_room_public_permission_event_list($rows) {
    $events = array();

    if (!is_array($rows)) {
        return $events;
    }

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['event_type'])) {
            continue;
        }

        $type  = (string) $row['event_type'];
        $pairs = noelclark_v1_mail_room_public_event_payload_pairs(
            isset($row['payload_json']) ? $row['payload_json'] : ''
        );

        $events[] = array(
            'type'      => $type,
            'requested' => isset($pairs['requested']) ? (string) $pairs['requested'] : '',
            'outcome'   => isset($pairs['outcome']) ? (string) $pairs['outcome'] : '',
        );
    }

    return $events;
}

/**
 * Open author-request types still marked still_to_do.
 *
 * @param array<int, array<string, mixed>> $event_rows Event rows, oldest first.
 * @return array<int, string>
 */
function noelclark_v1_mail_room_public_author_open_types($event_rows) {
    $logged   = array();
    $progress = array();

    if (!is_array($event_rows)) {
        return array();
    }

    foreach ($event_rows as $event) {
        if (!is_array($event) || !isset($event['event_type'])) {
            continue;
        }

        $type  = (string) $event['event_type'];
        $pairs = noelclark_v1_mail_room_public_event_payload_pairs(
            isset($event['payload_json']) ? $event['payload_json'] : ''
        );

        if (!isset($pairs['request_key']) || $pairs['request_key'] === '') {
            continue;
        }

        $key = (string) $pairs['request_key'];

        if ($type === NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_LOGGED) {
            $logged[$key] = isset($pairs['request_type']) ? (string) $pairs['request_type'] : '';
            continue;
        }

        if ($type !== NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_REQUEST_PROGRESS || !isset($logged[$key])) {
            continue;
        }

        $latest = isset($pairs['progress']) ? (string) $pairs['progress'] : '';

        if ($latest === 'still_to_do' || $latest === 'done' || $latest === 'not_doing') {
            $progress[$key] = $latest;
        }
    }

    $types = array();

    foreach ($logged as $key => $request_type) {
        $latest = isset($progress[$key]) ? (string) $progress[$key] : 'still_to_do';

        if ($latest === 'still_to_do') {
            $types[] = (string) $request_type;
        }
    }

    return $types;
}

/**
 * Whether a broader or different operative credit has a confirmation event.
 *
 * @param array<int, array<string, mixed>> $event_rows Event rows.
 * @param string                           $credit     Operative credit under review.
 * @return bool
 */
function noelclark_v1_mail_room_public_credit_broadening_confirmed($event_rows, $credit) {
    $credit = trim((string) $credit);

    if ($credit === '' || !is_array($event_rows)) {
        return false;
    }

    foreach ($event_rows as $event) {
        if (!is_array($event) || !isset($event['event_type'])) {
            continue;
        }

        if ((string) $event['event_type'] !== NOELCLARK_V1_MAIL_ROOM_EVENT_AUTHOR_CREDIT_CONFIRMED) {
            continue;
        }

        $pairs = noelclark_v1_mail_room_public_event_payload_pairs(
            isset($event['payload_json']) ? $event['payload_json'] : ''
        );

        if (isset($pairs['credit']) && trim((string) $pairs['credit']) === $credit) {
            return true;
        }

        if (isset($pairs['public_credit']) && trim((string) $pairs['public_credit']) === $credit) {
            return true;
        }
    }

    return false;
}

/**
 * Withdrawal / takedown lock items for standing checks.
 *
 * @param array<int, array<string, mixed>> $event_rows Event rows, oldest first.
 * @param array<string, mixed>             $row        Submission + state fields.
 * @return array<int, array{kind: string, state: string}>
 */
function noelclark_v1_mail_room_public_withdrawal_items($event_rows, $row) {
    $items           = array();
    $withdrawal_open = false;
    $original        = isset($row['sharing_choice']) ? (string) $row['sharing_choice'] : '';
    $original_credit = isset($row['public_credit']) ? (string) $row['public_credit'] : '';
    $current         = isset($row['operative_treatment']) ? (string) $row['operative_treatment'] : '';
    $current_credit  = isset($row['operative_public_credit']) ? (string) $row['operative_public_credit'] : '';

    if (
        isset($row['withdrawal_request_status'])
        && (string) $row['withdrawal_request_status'] === NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING
    ) {
        $items[] = array(
            'kind'  => 'withdrawal',
            'state' => 'pending',
        );
    }

    if (!is_array($event_rows)) {
        return $items;
    }

    foreach ($event_rows as $event) {
        if (!is_array($event) || !isset($event['event_type'])) {
            continue;
        }

        $event_type = (string) $event['event_type'];
        $pairs      = noelclark_v1_mail_room_public_event_payload_pairs(
            isset($event['payload_json']) ? $event['payload_json'] : ''
        );

        if ($event_type === NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_REQUESTED) {
            if ($withdrawal_open) {
                $items[] = array(
                    'kind'  => 'withdrawal',
                    'state' => 'pending',
                );
            }

            $withdrawal_open = true;
            continue;
        }

        if ($event_type === NOELCLARK_V1_MAIL_ROOM_EVENT_WITHDRAWAL_DECIDED && $withdrawal_open) {
            $outcome = isset($pairs['outcome']) ? (string) $pairs['outcome'] : '';

            if ($outcome === 'granted') {
                $state = 'granted';
            } elseif ($outcome === 'declined') {
                $state = 'declined';
            } else {
                $state = 'unreadable';
            }

            $items[] = array(
                'kind'  => 'withdrawal',
                'state' => $state,
            );
            $withdrawal_open = false;
            continue;
        }

        if ($event_type === NOELCLARK_V1_MAIL_ROOM_EVENT_PERMISSION_CHANGE_REQUESTED) {
            $requested = isset($pairs['requested']) ? (string) $pairs['requested'] : '';

            if (
                noelclark_v1_mail_room_permission_request_reduces(
                    $original,
                    $original_credit,
                    $current,
                    $current_credit,
                    $requested
                )
            ) {
                $items[] = array(
                    'kind'  => 'reduction',
                    'state' => 'pending',
                );
            }
        }
    }

    if ($withdrawal_open) {
        $items[] = array(
            'kind'  => 'withdrawal',
            'state' => 'pending',
        );
    }

    return $items;
}

/**
 * Effective publication permission for one letter, aligned with letter-view gates.
 *
 * @param array<string, mixed>             $row        Submission + state fields.
 * @param array<int, array<string, mixed>> $event_rows Events for this letter, oldest first.
 * @return array{mode: string, credit: string}
 */
function noelclark_v1_mail_room_public_effective_permission($row, $event_rows) {
    $result = array(
        'mode'   => 'no',
        'credit' => '',
    );

    // Fail closed: missing/ambiguous editorial or permission fields never authorize exposure.
    if (!is_array($row) || !isset($row['editorial_status']) || $row['editorial_status'] === null || trim((string) $row['editorial_status']) === '') {
        return $result;
    }

    if (!isset($row['operative_treatment']) || trim((string) $row['operative_treatment']) === '') {
        return $result;
    }

    if (!isset($row['sharing_choice']) || trim((string) $row['sharing_choice']) === '') {
        return $result;
    }

    $protective = isset($row['protective_hold']) && $row['protective_hold'] !== null
        ? trim((string) $row['protective_hold'])
        : '';

    if ($protective !== '') {
        return $result;
    }

    if (
        isset($row['withdrawal_request_status'])
        && (string) $row['withdrawal_request_status'] === NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING
    ) {
        return $result;
    }

    $original_choice = isset($row['sharing_choice']) ? (string) $row['sharing_choice'] : '';
    $original_credit = isset($row['public_credit']) && $row['public_credit'] !== null
        ? (string) $row['public_credit']
        : '';
    $current_treatment = isset($row['operative_treatment']) ? (string) $row['operative_treatment'] : '';
    $current_credit    = isset($row['operative_public_credit']) && $row['operative_public_credit'] !== null
        ? (string) $row['operative_public_credit']
        : '';

    $open_types = noelclark_v1_mail_room_public_author_open_types($event_rows);
    $anon_reduces = noelclark_v1_mail_room_permission_request_reduces(
        $original_choice,
        $original_credit,
        $current_treatment,
        $current_credit,
        'anonymous'
    );
    $hold = noelclark_v1_mail_room_author_request_hold($open_types, $anon_reduces);

    // Temporary protective holds: takedown, reducing-anonymous, and credit disputes.
    // Credit holds hide the artifact without changing the stored credit or sharing choice.
    if ($hold === 'takedown' || $hold === 'anonymous' || $hold === 'credit') {
        return $result;
    }

    $normalized = noelclark_v1_mail_room_public_permission_event_list($event_rows);

    if (
        noelclark_v1_mail_room_permission_reduction_is_pending(
            $original_choice,
            $original_credit,
            $current_treatment,
            $current_credit,
            $normalized
        )
    ) {
        return $result;
    }

    $standing = noelclark_v1_mail_room_author_withdrawal_standing(
        noelclark_v1_mail_room_public_withdrawal_items($event_rows, $row)
    );

    if ($standing !== '' && $standing !== 'clear') {
        return $result;
    }

    $original_rank = noelclark_v1_mail_room_permission_choice_rank($original_choice, $original_credit);
    $current_rank  = noelclark_v1_mail_room_permission_choice_rank($current_treatment, $current_credit);

    if ($original_rank < 0 || $current_rank < 0) {
        return $result;
    }

    $effective_choice = $current_treatment;
    $effective_credit = $current_credit;

    if ($current_rank > $original_rank) {
        $effective_choice = $original_choice;
        $effective_credit = $original_credit;
    }

    $credit_relation = noelclark_v1_mail_room_author_credit_relation(
        trim((string) $effective_credit),
        trim((string) $original_credit),
        trim((string) $original_credit)
    );

    if (
        ($credit_relation === 'broader' || $credit_relation === 'different')
        && !noelclark_v1_mail_room_public_credit_broadening_confirmed($event_rows, $effective_credit)
    ) {
        $effective_credit = $original_credit;
    }

    if ($effective_choice === 'anonymous') {
        $result['mode'] = 'anonymous';

        return $result;
    }

    if ($effective_choice === 'named_credit' && trim((string) $effective_credit) !== '') {
        $result['mode']   = 'named';
        $result['credit'] = trim((string) $effective_credit);

        return $result;
    }

    return $result;
}

/**
 * Authoritative visitor-submission live eligibility (admin Currently Public ≡ public feed).
 *
 * Curated catalog / seed artifacts are not evaluated here — they never enter this path.
 *
 * @param array<string, mixed>             $row               Submission + state (+ optional protective_hold).
 * @param array<int, array<string, mixed>> $event_rows        Events oldest-first.
 * @param array<string, mixed>|null        $publication_state Publication row fields (visibility, live_*).
 * @return array{live: bool, mode: string, credit: string, reason: string}
 */
function noelclark_v1_mail_room_visitor_submission_public_eligibility($row, $event_rows, $publication_state = null) {
    $out = array(
        'live'   => false,
        'mode'   => 'no',
        'credit' => '',
        'reason' => 'not_eligible',
    );

    if (!is_array($publication_state)) {
        $publication_state = array(
            'visibility'         => isset($row['visibility']) ? (string) $row['visibility'] : '',
            'live_approval_mode' => isset($row['live_approval_mode']) ? (string) $row['live_approval_mode'] : '',
            'live_title'         => isset($row['live_title']) ? (string) $row['live_title'] : '',
            'live_body'          => isset($row['live_body']) ? (string) $row['live_body'] : '',
            'live_published_on'  => isset($row['live_published_on']) && $row['live_published_on'] !== null
                ? (string) $row['live_published_on']
                : '',
        );
    }

    $visibility = isset($publication_state['visibility']) ? trim((string) $publication_state['visibility']) : '';
    $live_title = isset($publication_state['live_title']) ? trim((string) $publication_state['live_title']) : '';
    $live_body  = isset($publication_state['live_body']) ? trim((string) $publication_state['live_body']) : '';

    if ($visibility !== 'approved' || $live_title === '' || $live_body === '') {
        $out['reason'] = 'not_approved_live';

        return $out;
    }

    $permission = noelclark_v1_mail_room_public_effective_permission($row, is_array($event_rows) ? $event_rows : array());
    $out['mode']   = isset($permission['mode']) ? (string) $permission['mode'] : 'no';
    $out['credit'] = isset($permission['credit']) ? (string) $permission['credit'] : '';

    if ($out['mode'] !== 'anonymous' && $out['mode'] !== 'named') {
        $out['reason'] = 'permission_or_hold';

        return $out;
    }

    $view = noelclark_v1_mail_room_publication_public_view(
        $publication_state,
        $out['mode'],
        $out['credit']
    );

    if (empty($view['public'])) {
        $out['reason'] = 'public_view_hidden';

        return $out;
    }

    $out['live']   = true;
    $out['reason'] = 'live';

    return $out;
}

/**
 * Map author-request hold / protective state to a protective_hold token (schema 4 column).
 *
 * Does not change sharing choices, credits, or editorial history.
 *
 * @param string $author_hold Result of author_request_hold (takedown|anonymous|credit|none|…).
 * @return string Empty when no automatic protective hold applies.
 */
function noelclark_v1_mail_room_protective_hold_token_from_author_hold($author_hold) {
    $author_hold = trim((string) $author_hold);

    if ($author_hold === 'takedown') {
        return 'takedown_request';
    }

    if ($author_hold === 'anonymous') {
        return 'anonymous_request';
    }

    if ($author_hold === 'credit') {
        return 'credit_dispute';
    }

    return '';
}

/**
 * Approved public recipient label for visitor correspondence.
 *
 * Always returns a public-safe string. Missing → Name Not Provided;
 * explicit private / legacy → Name Withheld. Does not fall back to private
 * original fields outside authorized operative use.
 *
 * @param array<string, mixed> $row Submission + state (+ optional live recipient).
 * @return string
 */
function noelclark_v1_mail_room_public_recipient_label($row) {
    if (function_exists('noelclark_v1_mail_room_public_recipient_display')) {
        return noelclark_v1_mail_room_public_recipient_display($row);
    }

    return 'Name Withheld';
}

/**
 * Public correspondence date label for an artifact.
 *
 * Uses live_correspondence_date only. Never falls back to accepted_at,
 * draft_published_on, or live_published_on.
 *
 * @param array<string, mixed> $row Publication + submission fields.
 * @return string
 */
function noelclark_v1_mail_room_public_correspondence_date_label($row) {
    $raw = '';

    if (is_array($row) && isset($row['live_correspondence_date']) && $row['live_correspondence_date'] !== null) {
        $raw = (string) $row['live_correspondence_date'];
    }

    if (function_exists('noelclark_v1_mail_room_correspondence_date_public_label')) {
        return noelclark_v1_mail_room_correspondence_date_public_label($raw);
    }

    return $raw !== '' ? $raw : 'Undated';
}

/**
 * Allowlisted public artifact from an approved public view.
 *
 * @param string               $public_slug Permanent neutral slug.
 * @param array{public: bool, byline: string, title: string, body: string, published_on: string} $view Public view.
 * @param string               $recipient   Approved public recipient (Name Withheld when withheld).
 * @param string               $date_label  Public correspondence date or Undated.
 * @return array<string, mixed>|null
 */
function noelclark_v1_mail_room_public_artifact_from_view($public_slug, $view, $recipient, $date_label = '') {
    $slug = trim((string) $public_slug);

    if ($slug === '' || !is_array($view) || empty($view['public'])) {
        return null;
    }

    $byline = isset($view['byline']) ? trim((string) $view['byline']) : '';
    $title  = isset($view['title']) ? trim((string) $view['title']) : '';
    $body   = isset($view['body']) ? (string) $view['body'] : '';
    $to     = trim((string) $recipient);

    if ($to === '') {
        $to = function_exists('noelclark_v1_mail_room_public_name_withheld')
            ? noelclark_v1_mail_room_public_name_withheld()
            : 'Name Withheld';
    }

    $date = trim((string) $date_label);

    if ($date === '') {
        $date = function_exists('noelclark_v1_mail_room_public_undated_label')
            ? noelclark_v1_mail_room_public_undated_label()
            : 'Undated';
    }

    if ($byline === '' || $title === '' || trim($body) === '') {
        return null;
    }

    $year = null;

    if (function_exists('noelclark_v1_mail_room_correspondence_date_normalize')) {
        // year comes only from correspondence date tokens, never publication dates.
        $token = '';
    }

    if (preg_match('/\b(1[0-9]{3}|20[0-9]{2})\b/', $date, $year_parts)) {
        // Only accept a year that appears in an Undated-excluded label from our formatter.
        if ($date !== 'Undated') {
            $year = (int) $year_parts[1];
        }
    }

    $search_bits = array(
        $byline,
        $to,
        $date,
        $title,
        $body,
    );

    $artifact = array(
        'id'             => $slug,
        'from'           => $byline,
        'to'             => $to,
        'date'           => $date,
        'excerpt'        => false,
        'presentation'   => 'contemporary-letter',
        'provenance'     => 'visitor-submission',
        'era'            => 'contemporary',
        'tags'           => array(),
        'searchText'     => trim(preg_replace('/\s+/u', ' ', implode(' ', $search_bits))),
        'transcription'  => $body,
        'editorialTitle' => $title,
        'afterLetter'    => null,
        'psConnection'   => null,
    );

    if ($year !== null) {
        $artifact['year'] = $year;
    }

    return $artifact;
}

/**
 * Load events for many internal mr_id values. Oldest first per letter.
 *
 * @param array<int, int> $mr_ids Internal ids.
 * @return array<int, array<int, array<string, mixed>>>
 */
function noelclark_v1_mail_room_public_load_events_by_mr_ids($mr_ids) {
    global $wpdb;

    $grouped = array();
    $ids     = array();

    foreach ($mr_ids as $mr_id) {
        $id = (int) $mr_id;

        if ($id > 0) {
            $ids[$id] = $id;
            $grouped[$id] = array();
        }
    }

    if ($ids === array()) {
        return $grouped;
    }

    $events = noelclark_v1_mail_room_table('mr_events');
    $in     = implode(',', array_map('intval', array_values($ids)));
    $rows   = $wpdb->get_results(
        "SELECT mr_id, event_type, payload_json, created_at FROM {$events} "
        . "WHERE mr_id IN ({$in}) ORDER BY id ASC",
        ARRAY_A
    );

    if (!is_array($rows)) {
        return $grouped;
    }

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['mr_id'])) {
            continue;
        }

        $mr_id = (int) $row['mr_id'];

        if (!isset($grouped[$mr_id])) {
            continue;
        }

        $grouped[$mr_id][] = $row;
    }

    return $grouped;
}

/**
 * Allowlisted public artifacts from currently eligible approved publications.
 *
 * @return array<int, array<string, mixed>>
 */
function noelclark_v1_mail_room_public_published_artifacts() {
    global $wpdb;

    if (!isset($wpdb) || !is_object($wpdb)) {
        return array();
    }

    $submissions  = noelclark_v1_mail_room_table('mr_submissions');
    $state        = noelclark_v1_mail_room_table('mr_state');
    $publications = noelclark_v1_mail_room_table('mr_publications');

    $extra_pub_cols = '';

    if (function_exists('noelclark_v1_mail_room_table_column_exists')) {
        if (noelclark_v1_mail_room_table_column_exists('mr_publications', 'live_correspondence_date')) {
            $extra_pub_cols .= ', p.live_correspondence_date';
        }

        if (noelclark_v1_mail_room_table_column_exists('mr_publications', 'live_recipient_public')) {
            $extra_pub_cols .= ', p.live_recipient_public';
        }
    }

    $wpdb->last_error = '';
    $rows = $wpdb->get_results(
        "SELECT p.mr_id, p.public_slug, p.live_title, p.live_body, p.live_published_on, "
        . 'p.live_approval_mode, p.visibility'
        . $extra_pub_cols . ', '
        . 's.sharing_choice, s.public_credit, s.recipient_original, s.recipient_display_choice, '
        . 's.recipient_public_wording, '
        . 'st.editorial_status, st.operative_treatment, st.operative_public_credit, '
        . 'st.operative_recipient_display, st.operative_recipient_wording, '
        . 'st.withdrawal_request_status, st.protective_hold '
        . "FROM {$publications} p "
        . "INNER JOIN {$submissions} s ON s.id = p.mr_id "
        . "INNER JOIN {$state} st ON st.mr_id = p.mr_id "
        . "WHERE p.visibility = 'approved' "
        . "AND p.live_title IS NOT NULL AND p.live_title <> '' "
        . "AND p.live_body IS NOT NULL AND p.live_body <> '' "
        . "AND p.public_slug IS NOT NULL AND p.public_slug <> '' "
        . 'ORDER BY p.approved_at DESC, p.mr_id DESC',
        ARRAY_A
    );

    if ($wpdb->last_error !== '' || !is_array($rows) || $rows === array()) {
        return array();
    }

    $mr_ids = array();

    foreach ($rows as $row) {
        if (is_array($row) && isset($row['mr_id'])) {
            $mr_ids[] = (int) $row['mr_id'];
        }
    }

    $events_by_mr = noelclark_v1_mail_room_public_load_events_by_mr_ids($mr_ids);
    $artifacts    = array();
    $seen_slugs   = array();

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['mr_id'], $row['public_slug'])) {
            continue;
        }

        $slug = trim((string) $row['public_slug']);

        if ($slug === '' || isset($seen_slugs[$slug])) {
            continue;
        }

        $mr_id  = (int) $row['mr_id'];
        $events = isset($events_by_mr[$mr_id]) ? $events_by_mr[$mr_id] : array();
        $publication = array(
            'visibility'         => isset($row['visibility']) ? (string) $row['visibility'] : '',
            'live_approval_mode' => isset($row['live_approval_mode']) ? (string) $row['live_approval_mode'] : '',
            'live_title'         => isset($row['live_title']) ? (string) $row['live_title'] : '',
            'live_body'          => isset($row['live_body']) ? (string) $row['live_body'] : '',
            'live_published_on'  => isset($row['live_published_on']) && $row['live_published_on'] !== null
                ? (string) $row['live_published_on']
                : '',
        );
        $eligibility = noelclark_v1_mail_room_visitor_submission_public_eligibility($row, $events, $publication);

        if (empty($eligibility['live'])) {
            continue;
        }

        $view = noelclark_v1_mail_room_publication_public_view(
            $publication,
            $eligibility['mode'],
            $eligibility['credit']
        );

        if (empty($view['public'])) {
            continue;
        }

        $artifact = noelclark_v1_mail_room_public_artifact_from_view(
            $slug,
            $view,
            noelclark_v1_mail_room_public_recipient_label($row),
            noelclark_v1_mail_room_public_correspondence_date_label($row)
        );

        if ($artifact === null) {
            continue;
        }

        $seen_slugs[$slug] = true;
        $artifacts[]       = $artifact;
    }

    return $artifacts;
}

/**
 * Frontend config fragment for published visitor correspondence.
 *
 * @return array{publishedArtifacts: array<int, array<string, mixed>>}
 */
function noelclark_v1_mail_room_public_frontend_publications() {
    return array(
        'publishedArtifacts' => noelclark_v1_mail_room_public_published_artifacts(),
    );
}
