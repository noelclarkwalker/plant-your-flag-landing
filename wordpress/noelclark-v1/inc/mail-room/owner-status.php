<?php
/**
 * Owner-facing Mail Room status (presentation + filter mapping).
 *
 * Underlying editorial_status / availability / holds remain authoritative in
 * storage. This module maps them to the simplified visible statuses:
 * Unread, Read, Published, Unpublished, Withdrawn, On Hold.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var string Owner status: not opened. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD = 'unread';

/** @var string Owner status: opened; not currently public. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ = 'read';

/** @var string Owner status: live on the website. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED = 'published';

/** @var string Owner status: administratively removed from public view. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED = 'unpublished';

/** @var string Owner status: removed after granted writer withdrawal. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN = 'withdrawn';

/** @var string Owner status: temporarily hidden under a protective hold. */
const NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD = 'on_hold';

/**
 * Owner-facing status labels (everyday vocabulary).
 *
 * @return array<string, string>
 */
function noelclark_v1_mail_room_owner_status_labels() {
    return array(
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD      => 'Unread',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ        => 'Read',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED   => 'Published',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED => 'Unpublished',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN   => 'Withdrawn',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD     => 'On Hold',
    );
}

/**
 * Short meanings for the inbox glossary.
 *
 * @return array<string, string>
 */
function noelclark_v1_mail_room_owner_status_meanings() {
    return array(
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD      => 'Not opened yet.',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ        => 'Opened. Not currently on the website.',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED   => 'Currently available on the website.',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED => 'Previously published and administratively removed.',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN   => 'Removed after a granted writer request.',
        NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD     => 'Temporarily hidden under a protective hold.',
    );
}

/**
 * Icon modifier class key reused from existing CSS status icons.
 *
 * @param string $owner_status Owner status key.
 * @return string Legacy icon modifier (new|reviewed|published|…).
 */
function noelclark_v1_mail_room_owner_status_icon_key($owner_status) {
    switch ((string) $owner_status) {
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD:
            return 'new';
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ:
            return 'reviewed';
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED:
            return 'published';
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED:
            return 'not_selected';
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN:
            return 'not_selected';
        case NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD:
            return 'selected';
        default:
            return 'reviewed';
    }
}

/**
 * Typed availability from the latest unpublish event, when present.
 *
 * @param array<int, array<string, mixed>> $events Event rows.
 * @return string withdrawn|removed|''.
 */
function noelclark_v1_mail_room_owner_status_latest_availability($events) {
    if (!is_array($events) || !function_exists('noelclark_v1_mail_room_publication_availability_from_payload')) {
        return '';
    }

    $latest = '';

    foreach ($events as $event) {
        if (!is_array($event) || !isset($event['event_type'])) {
            continue;
        }

        if ((string) $event['event_type'] !== NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED) {
            continue;
        }

        $payload = array();

        if (isset($event['payload_json'])) {
            $decoded = json_decode((string) $event['payload_json'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        } elseif (isset($event['payload']) && is_array($event['payload'])) {
            $payload = $event['payload'];
        }

        $availability = noelclark_v1_mail_room_publication_availability_from_payload($payload);

        if ($availability !== '') {
            $latest = $availability;
        }
    }

    return $latest;
}

/**
 * Derive the single primary owner-facing status for a letter.
 *
 * @param array<string, mixed>             $row    Submission/state/publication fields.
 * @param array<int, array<string, mixed>> $events Letter events (may be empty).
 * @return string Owner status key.
 */
function noelclark_v1_mail_room_owner_status_from_row($row, $events = array()) {
    if (!is_array($row)) {
        return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ;
    }

    $editorial = isset($row['editorial_status']) ? trim((string) $row['editorial_status']) : '';
    $hold      = isset($row['protective_hold']) ? trim((string) $row['protective_hold']) : '';
    $visibility = isset($row['publication_visibility'])
        ? trim((string) $row['publication_visibility'])
        : (isset($row['visibility']) ? trim((string) $row['visibility']) : '');
    $live_body = '';

    if (isset($row['live_body']) && $row['live_body'] !== null) {
        $live_body = trim((string) $row['live_body']);
    }

    $availability = noelclark_v1_mail_room_owner_status_latest_availability($events);

    // Protective hold wins as the current situation when a public copy exists.
    if ($hold !== '' && ($visibility === 'approved' || $editorial === 'published')) {
        return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_ON_HOLD;
    }

    if ($visibility === 'approved' && $live_body !== '') {
        // Still verify operative permission does not leave a "published but private" contradiction.
        $operative = isset($row['operative_treatment']) ? trim((string) $row['operative_treatment']) : '';

        if ($operative === 'not_public' || $operative === 'private' || $operative === 'no') {
            if ($availability === NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN) {
                return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN;
            }

            return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED;
        }

        return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_PUBLISHED;
    }

    if ($visibility === 'unpublished' || ($editorial === 'published' && $visibility !== 'approved')) {
        if ($availability === NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN) {
            return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_WITHDRAWN;
        }

        if ($editorial === 'published' || $visibility === 'unpublished') {
            return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNPUBLISHED;
        }
    }

    if ($editorial === '' || $editorial === 'new') {
        return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_UNREAD;
    }

    return NOELCLARK_V1_MAIL_ROOM_OWNER_STATUS_READ;
}

/**
 * Whether an owner-status filter key is valid.
 *
 * @param string $key Candidate.
 * @return bool
 */
function noelclark_v1_mail_room_owner_status_is_valid($key) {
    $labels = noelclark_v1_mail_room_owner_status_labels();

    return isset($labels[trim((string) $key)]);
}

/**
 * Editorial statuses that count as owner "Read" (opened, not a public state).
 *
 * Legacy selected / not_selected remain stored but display as Read.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_owner_status_read_editorials() {
    return array('reviewed', 'selected', 'not_selected');
}

/**
 * Whether current editorial state may advance to Published on approve.
 *
 * Direct publish: any opened (or still-unread, after auto-read) eligible letter.
 * Legacy selected remains valid. Terminal published allows republish without change.
 *
 * @param string $editorial Stored editorial_status.
 * @return bool
 */
function noelclark_v1_mail_room_owner_status_may_publish_from_editorial($editorial) {
    $editorial = trim((string) $editorial);

    return in_array(
        $editorial,
        array('new', 'reviewed', 'selected', 'not_selected', 'published'),
        true
    );
}
