<?php
/**
 * Public presentation helpers for Mail Room visitor correspondence.
 *
 * Pure helpers for Name Withheld attribution, recipient ceilings,
 * correspondence-date precision, and allowlisted public labels.
 * No database writes. No Terms activation.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public-facing withheld identity label (sender or recipient).
 *
 * Permission identifiers stay anonymous / private. This is display only.
 *
 * @return string
 */
function noelclark_v1_mail_room_public_name_withheld() {
    return 'Name Withheld';
}

/**
 * Public-facing label when recipient information was never supplied.
 *
 * Distinct from Name Withheld (deliberate privacy). Display only.
 *
 * @return string
 */
function noelclark_v1_mail_room_public_name_not_provided() {
    return 'Name Not Provided';
}

/**
 * Public Undated label when no correspondence date is approved.
 *
 * @return string
 */
function noelclark_v1_mail_room_public_undated_label() {
    return 'Undated';
}

/**
 * Proposed Terms version for recipient + correspondence-date collection.
 *
 * Distinct from historic prod1 (active) and unrecovered prod2.
 * Not active. Do not change NOELCLARK_V1_MAIL_ROOM_SUBMIT_LEGAL_VERSION.
 *
 * @return string
 */
function noelclark_v1_mail_room_proposed_terms_version() {
    return 'mail-room-submission-terms-2026-12-09-prod3';
}

/**
 * Normalize a stored correspondence-date token.
 *
 * Representation:
 * - '' / null → missing (render Undated publicly; do not invent components)
 * - YYYY → year only
 * - YYYY-MM → month precision
 * - YYYY-MM-DD → full calendar day
 *
 * Rejects impossible calendar dates. Never invents January 1 or day 01.
 *
 * @param mixed $raw Raw stored or posted value.
 * @return string|null Normalized token, '' for empty, or null when invalid.
 */
function noelclark_v1_mail_room_correspondence_date_normalize($raw) {
    if ($raw === null) {
        return '';
    }

    $raw = trim((string) $raw);

    if ($raw === '') {
        return '';
    }

    if (preg_match('/^(\d{4})$/', $raw, $parts)) {
        $year = (int) $parts[1];

        if ($year < 1000 || $year > 9999) {
            return null;
        }

        return sprintf('%04d', $year);
    }

    if (preg_match('/^(\d{4})-(\d{2})$/', $raw, $parts)) {
        $year  = (int) $parts[1];
        $month = (int) $parts[2];

        if ($year < 1000 || $year > 9999 || $month < 1 || $month > 12) {
            return null;
        }

        return sprintf('%04d-%02d', $year, $month);
    }

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $parts)) {
        $year  = (int) $parts[1];
        $month = (int) $parts[2];
        $day   = (int) $parts[3];

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    return null;
}

/**
 * Precision of a normalized correspondence-date token.
 *
 * @param string $token Normalized token or empty.
 * @return string 'none'|'year'|'month'|'day'
 */
function noelclark_v1_mail_room_correspondence_date_precision($token) {
    $token = (string) $token;

    if ($token === '') {
        return 'none';
    }

    if (preg_match('/^\d{4}$/', $token)) {
        return 'year';
    }

    if (preg_match('/^\d{4}-\d{2}$/', $token)) {
        return 'month';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $token)) {
        return 'day';
    }

    return 'none';
}

/**
 * Public display string for a correspondence date. Never fabricates components.
 *
 * @param mixed $raw Stored token.
 * @return string Human label or Undated.
 */
function noelclark_v1_mail_room_correspondence_date_public_label($raw) {
    $token = noelclark_v1_mail_room_correspondence_date_normalize($raw);

    if ($token === null || $token === '') {
        return noelclark_v1_mail_room_public_undated_label();
    }

    $months = array(
        1  => 'January',
        2  => 'February',
        3  => 'March',
        4  => 'April',
        5  => 'May',
        6  => 'June',
        7  => 'July',
        8  => 'August',
        9  => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    );

    $precision = noelclark_v1_mail_room_correspondence_date_precision($token);

    if ($precision === 'year') {
        return $token;
    }

    if ($precision === 'month' && preg_match('/^(\d{4})-(\d{2})$/', $token, $parts)) {
        $month = (int) $parts[2];

        return $months[$month] . ' ' . $parts[1];
    }

    if ($precision === 'day' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $token, $parts)) {
        $month = (int) $parts[2];
        $day   = (int) $parts[3];

        return $months[$month] . ' ' . $day . ', ' . $parts[1];
    }

    return noelclark_v1_mail_room_public_undated_label();
}

/**
 * Whether an editorial public date is allowed given the writer original.
 *
 * An editorial correction may not invent unsupported precision or a different
 * date when the writer supplied one. Empty original allows owner-prepared
 * dates for public version until writer collection is active.
 *
 * @param string $original Normalized writer original or empty.
 * @param string $proposed Normalized proposed public date or empty.
 * @return bool
 */
function noelclark_v1_mail_room_correspondence_date_editorial_allowed($original, $proposed) {
    $original = noelclark_v1_mail_room_correspondence_date_normalize($original);
    $proposed = noelclark_v1_mail_room_correspondence_date_normalize($proposed);

    if ($original === null || $proposed === null) {
        return false;
    }

    if ($proposed === '') {
        return true;
    }

    if ($original === '') {
        return true;
    }

    if ($original === $proposed) {
        return true;
    }

    $orig_p = noelclark_v1_mail_room_correspondence_date_precision($original);
    $prop_p = noelclark_v1_mail_room_correspondence_date_precision($proposed);

    // May reduce precision (day→month→year) when components match; never expand.
    if ($orig_p === 'day' && ($prop_p === 'month' || $prop_p === 'year')) {
        return strpos($original, $proposed) === 0;
    }

    if ($orig_p === 'month' && $prop_p === 'year') {
        return strpos($original, $proposed) === 0;
    }

    return false;
}

/**
 * Classify writer recipient consent for admin and public logic.
 *
 * @param array<string, mixed> $row Submission + state fields.
 * @return string 'authorized'|'explicit_private'|'legacy_unknown'|'missing'
 */
function noelclark_v1_mail_room_recipient_consent_class($row) {
    if (!is_array($row)) {
        return 'missing';
    }

    $choice = isset($row['recipient_display_choice']) && $row['recipient_display_choice'] !== null
        ? trim((string) $row['recipient_display_choice'])
        : '';

    if ($choice === 'private') {
        return 'explicit_private';
    }

    if ($choice === 'as_written' || $choice === 'alternate') {
        return 'authorized';
    }

    $has_original = isset($row['recipient_original']) && $row['recipient_original'] !== null
        && trim((string) $row['recipient_original']) !== '';
    $has_wording = isset($row['recipient_public_wording']) && $row['recipient_public_wording'] !== null
        && trim((string) $row['recipient_public_wording']) !== '';

    if ($has_original || $has_wording) {
        return 'legacy_unknown';
    }

    return 'missing';
}

/**
 * Allowed operative recipient display choices under the writer ceiling.
 *
 * @param string $writer_choice Writer recipient_display_choice or empty.
 * @return string[]
 */
function noelclark_v1_mail_room_operative_recipient_allowed_choices($writer_choice) {
    $writer_choice = trim((string) $writer_choice);

    if ($writer_choice === 'as_written') {
        return array('as_written', 'private');
    }

    if ($writer_choice === 'alternate') {
        return array('alternate', 'private');
    }

    // Explicit private, missing, or legacy without consent: privacy only.
    return array('private');
}

/**
 * Whether proposed operative recipient settings respect the writer ceiling.
 *
 * Expanding beyond the writer's choice is refused. Within an authorized
 * as_written or alternate choice, empty wording uses the authorized text;
 * non-empty different wording is treated as a privacy-protective redaction
 * (owner may further withhold detail). Complete withholding uses private.
 *
 * Inventing a public identity when the writer chose private / missing /
 * legacy-without-consent remains refused by the ceiling check.
 *
 * @param string $writer_choice  Writer recipient_display_choice.
 * @param string $writer_original Writer recipient_original.
 * @param string $writer_alternate Writer recipient_public_wording.
 * @param string $operative_choice Proposed operative_recipient_display.
 * @param string $operative_wording Proposed operative_recipient_wording.
 * @return array{ok: bool, code: string}
 */
function noelclark_v1_mail_room_operative_recipient_validate(
    $writer_choice,
    $writer_original,
    $writer_alternate,
    $operative_choice,
    $operative_wording
) {
    $result = array(
        'ok'   => false,
        'code' => 'ceiling',
    );

    $operative_choice  = trim((string) $operative_choice);
    $operative_wording = trim((string) $operative_wording);
    $allowed           = noelclark_v1_mail_room_operative_recipient_allowed_choices($writer_choice);

    if (!in_array($operative_choice, $allowed, true)) {
        return $result;
    }

    if ($operative_choice === 'private') {
        $result['ok']   = true;
        $result['code'] = '';

        return $result;
    }

    if ($operative_choice === 'as_written') {
        $original = trim((string) $writer_original);

        if ($original === '') {
            $result['code'] = 'missing_original';

            return $result;
        }

        if ($operative_wording === '' || noelclark_v1_mail_room_recipient_text_equals($operative_wording, $original)) {
            $result['ok']   = true;
            $result['code'] = '';

            return $result;
        }

        $withheld = noelclark_v1_mail_room_public_name_withheld();

        if (noelclark_v1_mail_room_recipient_text_equals($operative_wording, $withheld)) {
            $result['ok']   = true;
            $result['code'] = 'withheld';

            return $result;
        }

        if (noelclark_v1_mail_room_is_privacy_redaction($original, $operative_wording)) {
            $result['ok']   = true;
            $result['code'] = 'redaction';

            return $result;
        }

        $result['code'] = 'unauthorized_identity';

        return $result;
    }

    if ($operative_choice === 'alternate') {
        $alternate = trim((string) $writer_alternate);

        if ($alternate === '') {
            $result['code'] = 'missing_alternate';

            return $result;
        }

        if ($operative_wording === '' || noelclark_v1_mail_room_recipient_text_equals($operative_wording, $alternate)) {
            $result['ok']   = true;
            $result['code'] = '';

            return $result;
        }

        $withheld = noelclark_v1_mail_room_public_name_withheld();

        if (noelclark_v1_mail_room_recipient_text_equals($operative_wording, $withheld)) {
            $result['ok']   = true;
            $result['code'] = 'withheld';

            return $result;
        }

        if (noelclark_v1_mail_room_is_privacy_redaction($alternate, $operative_wording)) {
            $result['ok']   = true;
            $result['code'] = 'redaction';

            return $result;
        }

        $result['code'] = 'unauthorized_identity';

        return $result;
    }

    return $result;
}

/**
 * Whether a prepared public recipient label is within the current ceiling.
 *
 * Used for draft_recipient_public persistence. Missing consent normalizes to
 * Name Not Provided. Explicit private / legacy-unknown / private operative
 * force Name Withheld. Authorized ceilings allow exact authorized wording,
 * Name Withheld, or a privacy-protective redaction string.
 *
 * @param array<string, mixed> $row Submission + state.
 * @param string               $proposed Prepared public recipient label.
 * @return array{ok: bool, code: string, normalized: string}
 */
function noelclark_v1_mail_room_prepared_recipient_validate($row, $proposed) {
    $proposed = trim((string) $proposed);
    $withheld = noelclark_v1_mail_room_public_name_withheld();
    $not_provided = function_exists('noelclark_v1_mail_room_public_name_not_provided')
        ? noelclark_v1_mail_room_public_name_not_provided()
        : 'Name Not Provided';
    $result   = array(
        'ok'         => false,
        'code'       => 'ceiling',
        'normalized' => $withheld,
    );

    if (!is_array($row)) {
        $result['normalized'] = $not_provided;

        if ($proposed === '' || $proposed === $not_provided || $proposed === $withheld) {
            $result['ok']         = true;
            $result['code']       = '';
            $result['normalized'] = $not_provided;
        }

        return $result;
    }

    $consent = noelclark_v1_mail_room_recipient_consent_class($row);
    $operative = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';

    if ($consent === 'missing') {
        $result['normalized'] = $not_provided;

        // Accept empty, Not Provided, or legacy Withheld label; normalize to Not Provided.
        if ($proposed === '' || $proposed === $not_provided || $proposed === $withheld) {
            $result['ok']         = true;
            $result['code']       = '';
            $result['normalized'] = $not_provided;
        }

        return $result;
    }

    if ($consent !== 'authorized' || $operative === '' || $operative === 'private') {
        if ($proposed === '' || $proposed === $withheld) {
            $result['ok']         = true;
            $result['code']       = '';
            $result['normalized'] = $withheld;
        }

        return $result;
    }

    if ($proposed === '') {
        $result['ok']         = true;
        $result['code']       = '';
        $result['normalized'] = '';

        return $result;
    }

    if (noelclark_v1_mail_room_recipient_text_equals($proposed, $withheld)) {
        $result['ok']         = true;
        $result['code']       = 'withheld';
        $result['normalized'] = $withheld;

        return $result;
    }

    $authorized = '';

    if ($operative === 'alternate') {
        $authorized = isset($row['recipient_public_wording']) && $row['recipient_public_wording'] !== null
            ? trim((string) $row['recipient_public_wording'])
            : '';
    } elseif ($operative === 'as_written') {
        $authorized = isset($row['recipient_original']) && $row['recipient_original'] !== null
            ? trim((string) $row['recipient_original'])
            : '';
    }

    // Prefer saved operative wording when it is already a permitted reduction.
    if (isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null) {
        $operative_wording = trim((string) $row['operative_recipient_wording']);

        if (
            $operative_wording !== ''
            && (
                noelclark_v1_mail_room_recipient_text_equals($operative_wording, $authorized)
                || noelclark_v1_mail_room_is_privacy_redaction($authorized, $operative_wording)
            )
        ) {
            $authorized = $operative_wording;
        }
    }

    if ($authorized === '') {
        $result['code'] = 'unauthorized_identity';

        return $result;
    }

    if (noelclark_v1_mail_room_recipient_text_equals($proposed, $authorized)) {
        $result['ok']         = true;
        $result['code']       = '';
        $result['normalized'] = $authorized;

        return $result;
    }

    if (noelclark_v1_mail_room_is_privacy_redaction($authorized, $proposed)) {
        $result['ok']         = true;
        $result['code']       = 'redaction';
        $result['normalized'] = $proposed;

        return $result;
    }

    $result['code'] = 'unauthorized_identity';

    return $result;
}

/**
 * Whether schema-4 published letters allow this ordinary operative recipient edit.
 *
 * Under schema 4, public recipient presentation derives from operative fields.
 * Ordinary preparation must not silently mutate a live letter. Protective
 * withholding to private remains allowed.
 *
 * @param array<string, mixed> $row             Submission + publication state.
 * @param string               $proposed_choice Proposed operative_recipient_display.
 * @param string               $proposed_wording Proposed operative_recipient_wording.
 * @return array{ok: bool, code: string, protective: bool}
 */
function noelclark_v1_mail_room_schema4_live_recipient_edit_allowed($row, $proposed_choice, $proposed_wording) {
    $result = array(
        'ok'         => true,
        'code'       => '',
        'protective' => false,
    );

    if (!is_array($row)) {
        $result['ok']   = false;
        $result['code'] = 'missing';

        return $result;
    }

    $visibility = isset($row['publication_visibility']) ? trim((string) $row['publication_visibility']) : '';

    if ($visibility === '' && isset($row['visibility'])) {
        $visibility = trim((string) $row['visibility']);
    }

    if ($visibility !== 'approved') {
        return $result;
    }

    // Schema 5 draft/live columns make ordinary preparation safe.
    if (
        function_exists('noelclark_v1_mail_room_admin_publication_v5_columns_ready')
        && noelclark_v1_mail_room_admin_publication_v5_columns_ready()
    ) {
        return $result;
    }

    $proposed_choice  = trim((string) $proposed_choice);
    $proposed_wording = trim((string) $proposed_wording);
    $current_choice   = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';
    $current_wording  = isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null
        ? trim((string) $row['operative_recipient_wording'])
        : '';

    if ($proposed_choice === $current_choice && $proposed_wording === $current_wording) {
        return $result;
    }

    if ($proposed_choice === 'private') {
        $result['protective'] = true;

        return $result;
    }

    $result['ok']   = false;
    $result['code'] = 'schema4_live_lock';

    return $result;
}

/**
 * Exact owner-approved administrative recipient presentation.
 *
 * AUTHORIZED PUBLIC RECIPIENT:
 *   Recipient's Public Name: Robert Smith
 *
 * WITHHELD RECIPIENT:
 *   Recipient's Public Name: Withheld
 *   (For Your Eyes Only: Robert Smith)
 *
 * RECIPIENT NOT PROVIDED:
 *   Recipient: Name Not Provided
 *
 * For RED / private correspondence, public-name framing is omitted. Private
 * facts remain administrative only. Public-facing labels remain Name Withheld
 * for deliberate privacy and Name Not Provided when information was never supplied.
 *
 * @param array<string, mixed> $row Submission + state.
 * @param bool                 $publication_eligible Whether public preparation is permitted.
 * @return array{
 *   kind: string,
 *   primary: string,
 *   secondary: string,
 *   public_name: string,
 *   private_name: string,
 *   show_public_controls: bool
 * }
 */
function noelclark_v1_mail_room_admin_recipient_presentation($row, $publication_eligible = true) {
    $result = array(
        'kind'                 => 'not_provided',
        'primary'              => 'Recipient: Name Not Provided',
        'secondary'            => '',
        'public_name'          => '',
        'private_name'         => '',
        'show_public_controls' => false,
    );

    if (!is_array($row)) {
        return $result;
    }

    $original = isset($row['recipient_original']) && $row['recipient_original'] !== null
        ? trim((string) $row['recipient_original'])
        : '';
    $alternate = isset($row['recipient_public_wording']) && $row['recipient_public_wording'] !== null
        ? trim((string) $row['recipient_public_wording'])
        : '';
    $choice = isset($row['recipient_display_choice']) && $row['recipient_display_choice'] !== null
        ? trim((string) $row['recipient_display_choice'])
        : '';
    $operative = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';
    $operative_wording = isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null
        ? trim((string) $row['operative_recipient_wording'])
        : '';
    $consent = noelclark_v1_mail_room_recipient_consent_class($row);
    $private_name = $original !== '' ? $original : '';

    $result['private_name'] = $private_name;

    if (!$publication_eligible) {
        $result['show_public_controls'] = false;

        if ($private_name === '' && $alternate === '' && $choice === '') {
            $result['kind']    = 'not_provided';
            $result['primary'] = 'Recipient: Name Not Provided';

            return $result;
        }

        $result['kind'] = 'private_only';
        $result['primary'] = $private_name !== ''
            ? ('Recipient: ' . $private_name)
            : 'Recipient: Name Not Provided';

        if ($choice === 'alternate' && $alternate !== '' && $alternate !== $private_name) {
            $result['secondary'] = 'Alternate designation on file: ' . $alternate;
        }

        return $result;
    }

    $result['show_public_controls'] = true;

    $authorized_public = '';

    if ($consent === 'authorized' && ($operative === 'as_written' || $operative === 'alternate')) {
        if ($operative_wording !== '') {
            $authorized_public = $operative_wording;
        } elseif ($operative === 'alternate') {
            $authorized_public = $alternate;
        } else {
            $authorized_public = $original;
        }
    } elseif ($consent === 'authorized' && $operative === '' && ($choice === 'as_written' || $choice === 'alternate')) {
        // Proposed preparation before an operative row is saved.
        $authorized_public = $choice === 'alternate' ? $alternate : $original;
    }

    $withheld_public = (
        $consent !== 'authorized'
        || $operative === 'private'
        || ($operative === '' && ($choice === 'private' || $choice === ''))
        || $authorized_public === ''
        || (
            function_exists('noelclark_v1_mail_room_recipient_text_equals')
            && noelclark_v1_mail_room_recipient_text_equals(
                $authorized_public,
                noelclark_v1_mail_room_public_name_withheld()
            )
        )
    );

    if ($consent === 'missing' && $private_name === '' && $alternate === '') {
        $result['kind']                 = 'not_provided';
        $result['primary']              = 'Recipient: Name Not Provided';
        $result['show_public_controls'] = false;

        return $result;
    }

    if (!$withheld_public && $authorized_public !== '') {
        $result['kind']                 = 'authorized';
        $result['public_name']          = $authorized_public;
        $result['primary']              = "Recipient's Public Name: " . $authorized_public;
        $result['show_public_controls'] = true;

        if ($private_name !== '' && $private_name !== $authorized_public) {
            $result['secondary'] = '(For Your Eyes Only: ' . $private_name . ')';
        }

        return $result;
    }

    if ($private_name !== '' || $consent === 'explicit_private' || $consent === 'legacy_unknown' || $consent === 'authorized') {
        $result['kind']        = 'withheld';
        $result['public_name'] = 'Withheld';
        $result['primary']     = "Recipient's Public Name: Withheld";
        // Editorial withhold/redaction controls only when a public alternative exists.
        $result['show_public_controls'] = ($choice === 'as_written' || $choice === 'alternate');

        if ($private_name !== '') {
            $result['secondary'] = '(For Your Eyes Only: ' . $private_name . ')';
        }

        return $result;
    }

    $result['kind']                 = 'not_provided';
    $result['primary']              = 'Recipient: Name Not Provided';
    $result['show_public_controls'] = false;

    return $result;
}

/**
 * Approved public recipient label for visitor correspondence.
 *
 * Restrictive consent/operative always wins over a stale live_recipient_public
 * value. When public recipient remains authorized, prefer approved live
 * presentation (draft/live separation), else derive from operative fields.
 *
 * @param array<string, mixed> $row Submission + state (+ optional live fields).
 * @return string
 */
function noelclark_v1_mail_room_public_recipient_display($row) {
    if (!is_array($row)) {
        return noelclark_v1_mail_room_public_name_not_provided();
    }

    $consent = noelclark_v1_mail_room_recipient_consent_class($row);

    // Missing information is not a privacy choice.
    if ($consent === 'missing') {
        return noelclark_v1_mail_room_public_name_not_provided();
    }

    // Explicit private or legacy-without-consent: never expose recipient identity.
    // Historical / legacy records stay Name Withheld (do not rewrite as Not Provided).
    if ($consent !== 'authorized') {
        return noelclark_v1_mail_room_public_name_withheld();
    }

    $operative = isset($row['operative_recipient_display']) && $row['operative_recipient_display'] !== null
        ? trim((string) $row['operative_recipient_display'])
        : '';

    if ($operative === '' || $operative === 'private') {
        return noelclark_v1_mail_room_public_name_withheld();
    }

    // Live approved presentation, only while still within the operative ceiling.
    if (isset($row['live_recipient_public']) && $row['live_recipient_public'] !== null) {
        $live = trim((string) $row['live_recipient_public']);

        if ($live !== '') {
            return $live;
        }
    }

    if ($operative === 'alternate') {
        $wording = isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null
            ? trim((string) $row['operative_recipient_wording'])
            : '';

        if ($wording === '' && isset($row['recipient_public_wording']) && $row['recipient_public_wording'] !== null) {
            $wording = trim((string) $row['recipient_public_wording']);
        }

        return $wording !== '' ? $wording : noelclark_v1_mail_room_public_name_withheld();
    }

    if ($operative === 'as_written') {
        $wording = isset($row['operative_recipient_wording']) && $row['operative_recipient_wording'] !== null
            ? trim((string) $row['operative_recipient_wording'])
            : '';

        if ($wording !== '') {
            return $wording;
        }

        $original = isset($row['recipient_original']) && $row['recipient_original'] !== null
            ? trim((string) $row['recipient_original'])
            : '';

        return $original !== '' ? $original : noelclark_v1_mail_room_public_name_withheld();
    }

    return noelclark_v1_mail_room_public_name_withheld();
}

/**
 * FNV-1a 32-bit hash matching mail-room.js hashId().
 *
 * @param string $str Input.
 * @return int Unsigned 32-bit.
 */
function noelclark_v1_mail_room_presentation_hash_id($str) {
    $h = 2166136261;
    $raw = (string) $str;
    $len = strlen($raw);

    for ($i = 0; $i < $len; $i++) {
        $h ^= ord($raw[$i]);
        $h = ($h * 16777619) & 0xFFFFFFFF;
    }

    return (int) $h;
}

/**
 * Stable pick matching mail-room.js pickStable().
 *
 * @param array<int, mixed> $list Options.
 * @param string            $id   Stability key.
 * @return mixed|null
 */
function noelclark_v1_mail_room_presentation_pick_stable($list, $id) {
    if (!is_array($list) || $list === array()) {
        return null;
    }

    $count = count($list);
    $index = noelclark_v1_mail_room_presentation_hash_id((string) $id) % $count;

    return $list[$index];
}

/**
 * Stable contemporary stamp path relative to theme assets (public algorithm).
 *
 * @param string $public_slug Opaque public slug.
 * @return string
 */
function noelclark_v1_mail_room_presentation_stamp_path($public_slug) {
    $stamps = array(
        'images/mail-room/stamps/contemporary/skyline.webp',
        'images/mail-room/stamps/contemporary/moon.webp',
        'images/mail-room/stamps/contemporary/earth.webp',
        'images/mail-room/stamps/contemporary/mountain.webp',
    );
    $slug = trim((string) $public_slug);
    $picked = noelclark_v1_mail_room_presentation_pick_stable($stamps, $slug . ':stamp');

    return is_string($picked) ? $picked : $stamps[0];
}

/**
 * Envelope variant class matching public id+":env" pick.
 *
 * The four-way hash is unchanged so existing C2, C3, and C4 letters stay stable.
 * Retired C1 Caveat maps to the existing C3 Playfair treatment (Dec 16, 2026).
 *
 * @param string $public_slug Opaque public slug.
 * @return string
 */
function noelclark_v1_mail_room_presentation_envelope_variant($public_slug) {
    $variants = array('c1', 'c2', 'c3', 'c4');
    $slug     = trim((string) $public_slug);
    $picked   = noelclark_v1_mail_room_presentation_pick_stable($variants, $slug . ':env');

    if ($picked === 'c1' || !is_string($picked)) {
        return 'c3';
    }

    return $picked;
}

/**
 * Tokenize recipient wording for redaction comparison.
 *
 * @param string $text Text.
 * @return string[] Lowercase tokens.
 */
function noelclark_v1_mail_room_recipient_text_tokens($text) {
    $text = strtolower(trim(preg_replace('/\s+/u', ' ', (string) $text)));

    if ($text === '') {
        return array();
    }

    $parts = preg_split('/[^\p{L}\p{N}\']+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

    return is_array($parts) ? array_values($parts) : array();
}

/**
 * Whether proposed text is an exact case-insensitive match of authorized text.
 *
 * @param string $authorized Authorized wording.
 * @param string $proposed   Proposed wording.
 * @return bool
 */
function noelclark_v1_mail_room_recipient_text_equals($authorized, $proposed) {
    $left  = strtolower(trim(preg_replace('/\s+/u', ' ', (string) $authorized)));
    $right = strtolower(trim(preg_replace('/\s+/u', ' ', (string) $proposed)));

    return $left === $right;
}

/**
 * Privacy-protective redaction: every proposed token appears in authorized text,
 * and the proposal is a genuine reduction (fewer tokens or shorter), not a
 * replacement identity introducing new words.
 *
 * @param string $authorized Authorized public wording.
 * @param string $proposed   Proposed public wording.
 * @return bool
 */
function noelclark_v1_mail_room_is_privacy_redaction($authorized, $proposed) {
    $authorized = trim((string) $authorized);
    $proposed   = trim((string) $proposed);

    if ($authorized === '' || $proposed === '') {
        return false;
    }

    if (noelclark_v1_mail_room_recipient_text_equals($authorized, $proposed)) {
        return false;
    }

    $auth_tokens = noelclark_v1_mail_room_recipient_text_tokens($authorized);
    $prop_tokens = noelclark_v1_mail_room_recipient_text_tokens($proposed);

    if ($auth_tokens === array() || $prop_tokens === array()) {
        return false;
    }

    if (count($prop_tokens) > count($auth_tokens)) {
        return false;
    }

    $counts = array_count_values($auth_tokens);

    foreach ($prop_tokens as $token) {
        if (!isset($counts[$token]) || (int) $counts[$token] < 1) {
            return false;
        }

        $counts[$token]--;
    }

    if (
        count($prop_tokens) === count($auth_tokens)
        && strlen($proposed) >= strlen($authorized)
    ) {
        return false;
    }

    return true;
}
