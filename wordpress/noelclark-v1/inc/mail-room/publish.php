<?php
/**
 * Mail Room publication rules.
 *
 * One operational row per letter will store a working draft and the last
 * approved copy. These functions decide the row. They do not render a page.
 *
 * Permission comes from noelclark_v1_mail_room_admin_letter_view(). This file
 * reads that view's mode and credit. It does not rank sharing choices, and it
 * does not read the original submission.
 *
 * mode anonymous — the letter view allows anonymous publication.
 * mode named — the letter view allows the credit it returns.
 * mode no — the letter view does not allow publication, including a pending
 * withdrawal, a private choice, or an unreadable permission.
 * mode yes — unused for letters. Treated as not publishable.
 *
 * History is an append-only mr_events row. created_at on that row is when.
 * A failed history write does not decide visibility. publication_public_view()
 * does, and it does not read permission_hold_reason.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var string Append-only approval of the working draft as the live copy. */
const NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_APPROVED = 'publication_approved';

/** @var string Append-only manual unpublish. The payload carries the reason. */
const NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED = 'publication_unpublished';

/** @var string Append-only note that current permission hides the approved copy. */
const NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_HELD = 'publication_held';

/** @var string Public artifact availability: currently publicly available (§20 LIVE). */
const NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_PUBLIC = 'public';

/** @var string Public artifact availability: taken down after a handled withdrawal (§20 WITHDRAWN). */
const NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN = 'withdrawn';

/** @var string Public artifact availability: taken down administratively (§20 REMOVED). */
const NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_REMOVED = 'removed';

/** @var string Public artifact availability: never had a live approved public copy. */
const NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_NEVER = 'never';

/**
 * Allowed editorial transitions (Mail Room Backend Product Authority §16).
 *
 * PUBLISHED is terminal. SELECTED → PUBLISHED is performed by successful
 * publication, not by the ordinary status editor.
 *
 * @return array<string, array<int, string>> From status => allowed next statuses.
 */
function noelclark_v1_mail_room_editorial_allowed_transitions() {
    // Owner workflow: Unread→Read on open; Publish may advance Read→Published
    // without Selected. Legacy selected/not_selected remain valid stored states.
    return array(
        'new'          => array('reviewed', 'selected', 'not_selected', 'published'),
        'reviewed'     => array('selected', 'not_selected', 'published'),
        'selected'     => array('reviewed', 'not_selected', 'published'),
        'not_selected' => array('reviewed', 'selected', 'published'),
        'published'    => array(),
    );
}

/**
 * Whether one editorial status may move to another (§16).
 *
 * @param string $from Current stored status.
 * @param string $to   Proposed stored status.
 * @return bool
 */
function noelclark_v1_mail_room_editorial_transition_allowed($from, $to) {
    $from = trim((string) $from);
    $to   = trim((string) $to);

    if ($from === '' || $to === '' || $from === $to) {
        return false;
    }

    $map = noelclark_v1_mail_room_editorial_allowed_transitions();

    if (!isset($map[$from]) || !is_array($map[$from])) {
        return false;
    }

    return in_array($to, $map[$from], true);
}

/**
 * Editorial effect of a successful publication approve (§15–§16).
 *
 * Direct publish: new/reviewed/selected/not_selected → published.
 * Republish of an already-Published letter: no editorial change.
 * Any other current status: refuse (do not advance).
 *
 * @param string $current_status Locked editorial_status.
 * @return array{ok: true, change: bool, from: string, to: string}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_publication_editorial_on_approve($current_status) {
    $current = trim((string) $current_status);

    if ($current === 'published') {
        return array(
            'ok'     => true,
            'change' => false,
            'from'   => 'published',
            'to'     => 'published',
        );
    }

    // Direct publish: any opened/read editorial state (and Unread after auto-Read).
    $publishable = array('new', 'reviewed', 'selected', 'not_selected');

    if (
        in_array($current, $publishable, true)
        && noelclark_v1_mail_room_editorial_transition_allowed($current, 'published')
    ) {
        return array(
            'ok'     => true,
            'change' => true,
            'from'   => $current,
            'to'     => 'published',
        );
    }

    return array(
        'ok'   => false,
        'code' => 'editorial_transition',
    );
}

/**
 * Derive public-availability bucket from existing publication + operative fields.
 *
 * Withdrawn vs Removed cannot be inferred from visibility alone. Callers that
 * need those buckets must read a typed unpublish event payload (availability).
 *
 * @param string $visibility          Publication visibility (draft|approved|unpublished|'').
 * @param string $live_body           Live approved body, if any.
 * @param string $operative_treatment Operative sharing treatment.
 * @return string One of public|never|unpublished (unclassified take-down).
 */
function noelclark_v1_mail_room_public_availability_from_state($visibility, $live_body, $operative_treatment = '') {
    $visibility = trim((string) $visibility);
    $live_body  = trim((string) $live_body);
    $operative  = trim((string) $operative_treatment);

    if ($visibility === 'approved' && $live_body !== '') {
        if ($operative === 'not_public' || $operative === 'private' || $operative === 'no') {
            return 'unpublished';
        }

        return NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_PUBLIC;
    }

    if ($visibility === 'unpublished' || ($live_body !== '' && $visibility !== 'draft' && $visibility !== '')) {
        return 'unpublished';
    }

    return NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_NEVER;
}

/**
 * Non-editorial cue when a Published letter is not visitor-visible.
 *
 * Does not change stored editorial status. Empty when not applicable.
 *
 * @param array<string, mixed> $row Submission/state/publication fields.
 * @return string
 */
function noelclark_v1_mail_room_published_not_live_note($row) {
    if (!is_array($row) || !isset($row['editorial_status']) || (string) $row['editorial_status'] !== 'published') {
        return '';
    }

    $visibility = isset($row['publication_visibility']) ? (string) $row['publication_visibility'] : '';

    if ($visibility === 'unpublished') {
        return 'Not currently public';
    }

    if ($visibility !== '' && $visibility !== 'approved') {
        return '';
    }

    if (isset($row['_eligibility_live'])) {
        return empty($row['_eligibility_live']) ? 'Not currently public' : '';
    }

    if (isset($row['protective_hold']) && trim((string) $row['protective_hold']) !== '') {
        return 'Temporarily hidden';
    }

    if (
        isset($row['author_request_hold'])
        && in_array((string) $row['author_request_hold'], array('takedown', 'anonymous', 'credit'), true)
    ) {
        return 'Temporarily hidden';
    }

    if (
        isset($row['withdrawal_request_status'])
        && defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING')
        && (string) $row['withdrawal_request_status'] === NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_PENDING
    ) {
        return 'Temporarily hidden';
    }

    if (isset($row['operative_treatment']) && (string) $row['operative_treatment'] === 'not_public') {
        return 'Not currently public';
    }

    return '';
}

/**
 * Whether a granted restrictive state still needs WITHDRAWN availability recorded.
 *
 * Public exposure is already blocked by operative not_public / standing when a
 * grant has committed. An approved visibility row after a failed unpublish is
 * incomplete availability history — recoverable, not publicly exposed.
 *
 * @param array<string, mixed> $row   Submission + state row.
 * @param array<string, mixed> $state Publication state.
 * @return bool
 */
function noelclark_v1_mail_room_publication_needs_withdrawn_completion($row, $state) {
    if (!is_array($row) || !is_array($state)) {
        return false;
    }

    if ((string) $state['visibility'] !== 'approved') {
        return false;
    }

    if (noelclark_v1_mail_room_publication_text($state['live_body']) === '') {
        return false;
    }

    $operative = isset($row['operative_treatment']) ? trim((string) $row['operative_treatment']) : '';

    if ($operative !== 'not_public' && $operative !== 'private' && $operative !== 'no') {
        return false;
    }

    $status = isset($row['withdrawal_request_status']) ? (string) $row['withdrawal_request_status'] : '';

    if (
        defined('NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED')
        && $status === NOELCLARK_V1_MAIL_ROOM_WITHDRAWAL_STATUS_HANDLED
    ) {
        return true;
    }

    return $operative === 'not_public';
}

/**
 * Typed availability class from an unpublish event payload, when recorded.
 *
 * @param mixed $payload Decoded payload_json or array.
 * @return string Empty when absent or unrecognized (do not invent).
 */
function noelclark_v1_mail_room_publication_availability_from_payload($payload) {
    if (is_string($payload) && $payload !== '') {
        $decoded = json_decode($payload, true);
        $payload = is_array($decoded) ? $decoded : null;
    }

    if (!is_array($payload) || !isset($payload['availability'])) {
        return '';
    }

    $value = trim((string) $payload['availability']);

    if ($value === NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_WITHDRAWN || $value === NOELCLARK_V1_MAIL_ROOM_AVAILABILITY_REMOVED) {
        return $value;
    }

    return '';
}

/**
 * Trimmed string. Empty after trim means missing.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function noelclark_v1_mail_room_publication_text($value) {
    return trim((string) $value);
}

/**
 * String without trimming.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function noelclark_v1_mail_room_publication_string($value) {
    return (string) $value;
}

/**
 * Copy a publication state and keep the audience public.
 *
 * @param array<string, mixed> $publication Publication state.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_copy($publication) {
    $next = $publication;
    $next['audience'] = 'everyone';

    return $next;
}

/**
 * Empty working draft. No approved copy, and no public page.
 *
 * @param string $public_slug Permanent neutral identifier, or empty until one is assigned.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_blank($public_slug) {
    $result = array();
    $result['public_slug'] = noelclark_v1_mail_room_publication_string($public_slug);
    $result['draft_title'] = '';
    $result['draft_body'] = '';
    $result['draft_published_on'] = '';
    $result['draft_correspondence_date'] = '';
    $result['draft_recipient_public'] = '';
    $result['live_title'] = '';
    $result['live_body'] = '';
    $result['live_published_on'] = '';
    $result['live_correspondence_date'] = '';
    $result['live_recipient_public'] = '';
    $result['live_approval_mode'] = '';
    $result['visibility'] = 'draft';
    $result['audience'] = 'everyone';
    $result['unpublished_reason'] = '';
    $result['permission_hold_reason'] = '';
    $result['updated_at'] = '';

    return $result;
}

/**
 * Keep an existing identifier. Otherwise use the generated neutral identifier.
 *
 * The generated value must come from noelclark_v1_mail_room_generate_opaque_ref().
 * This function does not accept a name or a private reference.
 *
 * @param string $existing_slug  Identifier already stored for this letter.
 * @param string $generated_slug New neutral identifier.
 * @return string
 */
function noelclark_v1_mail_room_publication_assign_slug($existing_slug, $generated_slug) {
    $existing_slug = noelclark_v1_mail_room_publication_text($existing_slug);

    if ($existing_slug !== '') {
        return $existing_slug;
    }

    return noelclark_v1_mail_room_publication_text($generated_slug);
}

/**
 * Assign the permanent identifier once.
 *
 * @param string $existing_slug Identifier already stored for this letter.
 * @return string
 */
function noelclark_v1_mail_room_publication_new_slug($existing_slug) {
    $generated = '';

    if (function_exists('noelclark_v1_mail_room_generate_opaque_ref')) {
        $generated = noelclark_v1_mail_room_generate_opaque_ref();
    }

    return noelclark_v1_mail_room_publication_assign_slug($existing_slug, $generated);
}

/**
 * Save the working draft. The approved copy and its identifier stay as they are.
 *
 * @param array<string, mixed> $publication  Publication state.
 * @param string               $title        Draft title.
 * @param string               $body         Draft letter text.
 * @param string               $published_on Draft publication date (private admin).
 * @param string               $correspondence_date Optional public correspondence date token.
 * @param string               $recipient_public Optional prepared public recipient label.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_save_draft(
    $publication,
    $title,
    $body,
    $published_on,
    $correspondence_date = '',
    $recipient_public = ''
) {
    $next = noelclark_v1_mail_room_publication_copy($publication);
    $next['draft_title'] = noelclark_v1_mail_room_publication_string($title);
    $next['draft_body'] = noelclark_v1_mail_room_publication_string($body);
    $next['draft_published_on'] = noelclark_v1_mail_room_publication_text($published_on);
    $next['draft_correspondence_date'] = noelclark_v1_mail_room_publication_text($correspondence_date);
    $next['draft_recipient_public'] = noelclark_v1_mail_room_publication_string($recipient_public);

    return $next;
}

/**
 * Copy the original letter text into the working draft only.
 *
 * The caller keeps the original string. This function does not write
 * nc_mr_submissions.
 *
 * @param array<string, mixed> $publication Publication state.
 * @param string               $letter_body Original letter text.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_copy_original_into_draft($publication, $letter_body) {
    $next = noelclark_v1_mail_room_publication_copy($publication);
    $next['draft_body'] = noelclark_v1_mail_room_publication_string($letter_body);

    return $next;
}

/**
 * A refused publication action.
 *
 * @param string $code Refusal code.
 * @return array{ok: false, code: string}
 */
function noelclark_v1_mail_room_publication_refusal($code) {
    $result = array();
    $result['ok'] = false;
    $result['code'] = noelclark_v1_mail_room_publication_string($code);

    return $result;
}

/**
 * Approve the working draft as the live copy when current permission allows it.
 *
 * Refuses an empty title or an empty letter. Permission mode and credit must
 * already be the letter view. Anonymous approval stores no credit.
 *
 * @param array<string, mixed> $publication       Publication state.
 * @param string               $permission_mode   Letter-view mode.
 * @param string               $permission_credit Letter-view credit.
 * @param string               $user_id           Administrator who approved.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_approve($publication, $permission_mode, $permission_credit, $user_id, $fallback_published_on = '') {
    $title = noelclark_v1_mail_room_publication_text($publication['draft_title']);
    $body = noelclark_v1_mail_room_publication_text($publication['draft_body']);
    $mode = noelclark_v1_mail_room_publication_text($permission_mode);
    $credit = noelclark_v1_mail_room_publication_text($permission_credit);
    $published_on = noelclark_v1_mail_room_publication_text($publication['draft_published_on']);

    if ($published_on === '') {
        $published_on = noelclark_v1_mail_room_publication_text($fallback_published_on);
    }

    if ($title === '') {
        return noelclark_v1_mail_room_publication_refusal('empty_title');
    }

    if ($body === '') {
        return noelclark_v1_mail_room_publication_refusal('empty_body');
    }

    if ($mode !== 'anonymous' && $mode !== 'named') {
        return noelclark_v1_mail_room_publication_refusal('permission');
    }

    if ($mode === 'named' && $credit === '') {
        return noelclark_v1_mail_room_publication_refusal('permission');
    }

    $stored_credit = '';

    if ($mode === 'named') {
        $stored_credit = $credit;
    }

    $correspondence_date = noelclark_v1_mail_room_publication_text(
        isset($publication['draft_correspondence_date']) ? $publication['draft_correspondence_date'] : ''
    );
    $recipient_public = noelclark_v1_mail_room_publication_text(
        isset($publication['draft_recipient_public']) ? $publication['draft_recipient_public'] : ''
    );

    $next = noelclark_v1_mail_room_publication_copy($publication);
    $next['draft_title'] = $title;
    $next['draft_body'] = $body;
    $next['draft_published_on'] = $published_on;
    $next['draft_correspondence_date'] = $correspondence_date;
    $next['draft_recipient_public'] = $recipient_public;
    $next['live_title'] = $title;
    $next['live_body'] = $body;
    $next['live_published_on'] = $published_on;
    $next['live_correspondence_date'] = $correspondence_date;
    $next['live_recipient_public'] = $recipient_public;
    $next['live_approval_mode'] = $mode;
    $next['visibility'] = 'approved';
    $next['unpublished_reason'] = '';
    $next['permission_hold_reason'] = '';

    $payload = array();
    $payload['user_id'] = noelclark_v1_mail_room_publication_string($user_id);
    $payload['permission_mode'] = $mode;
    $payload['credit'] = $stored_credit;
    $payload['public_slug'] = noelclark_v1_mail_room_publication_string($publication['public_slug']);
    $payload['title'] = $title;
    $payload['published_on'] = $published_on;
    $payload['correspondence_date'] = $correspondence_date;
    $payload['recipient_public'] = $recipient_public;

    $result = array();
    $result['ok'] = true;
    $result['publication'] = $next;
    $result['event_type'] = NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_APPROVED;
    $result['payload'] = $payload;

    return $result;
}

/**
 * Hide the public letter by hand. The approved copy and the draft stay.
 *
 * Editorial Published status is not rolled back (§15 / §20). Availability is
 * recorded on the event payload when the caller supplies a typed class
 * (withdrawn|removed). The default for the administrative Unpublish action is
 * removed. Do not invent a class for historical rows that lack one.
 *
 * @param array<string, mixed> $publication  Publication state.
 * @param string               $reason       Why it was unpublished.
 * @param string               $user_id      Administrator who unpublished it.
 * @param string               $availability Optional §20 class: withdrawn|removed.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_unpublish($publication, $reason, $user_id, $availability = 'removed') {
    $reason = noelclark_v1_mail_room_publication_text($reason);
    $live_body = noelclark_v1_mail_room_publication_text($publication['live_body']);
    $availability = noelclark_v1_mail_room_publication_availability_from_payload(
        array('availability' => $availability)
    );

    /*
     * Admin UI labels the reason optional (OWNER status Unpublish single confirm).
     * An empty note must still unpublish; record a stable default for history.
     */
    if ($reason === '') {
        $reason = 'Unpublished by administrator';
    }

    if ($live_body === '' || (string) $publication['visibility'] === 'draft') {
        return noelclark_v1_mail_room_publication_refusal('not_published');
    }

    $next = noelclark_v1_mail_room_publication_copy($publication);
    $next['visibility'] = 'unpublished';
    $next['unpublished_reason'] = $reason;

    $payload = array();
    $payload['user_id'] = noelclark_v1_mail_room_publication_string($user_id);
    $payload['reason'] = $reason;
    $payload['public_slug'] = noelclark_v1_mail_room_publication_string($publication['public_slug']);

    if ($availability !== '') {
        $payload['availability'] = $availability;
    }

    $result = array();
    $result['ok'] = true;
    $result['publication'] = $next;
    $result['event_type'] = NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_UNPUBLISHED;
    $result['payload'] = $payload;

    return $result;
}

/**
 * Fields a reader may see. No other keys belong in this result.
 *
 * @param string $byline       Name Withheld, or the current authorized credit.
 * @param string $title        Approved title.
 * @param string $body         Approved letter text.
 * @param string $published_on Approved publication date.
 * @return array{public: true, byline: string, title: string, body: string, published_on: string}
 */
function noelclark_v1_mail_room_publication_shown_view($byline, $title, $body, $published_on) {
    $shown = array();
    $shown['public'] = true;
    $shown['byline'] = noelclark_v1_mail_room_publication_string($byline);
    $shown['title'] = noelclark_v1_mail_room_publication_string($title);
    $shown['body'] = noelclark_v1_mail_room_publication_string($body);
    $shown['published_on'] = noelclark_v1_mail_room_publication_string($published_on);

    return $shown;
}

/**
 * Nothing is public.
 *
 * @return array{public: false, byline: string, title: string, body: string, published_on: string}
 */
function noelclark_v1_mail_room_publication_hidden_view() {
    $hidden = array();
    $hidden['public'] = false;
    $hidden['byline'] = '';
    $hidden['title'] = '';
    $hidden['body'] = '';
    $hidden['published_on'] = '';

    return $hidden;
}

/**
 * What the public address may show for the current letter view.
 *
 * An approved anonymous letter stays Name Withheld when permission later becomes
 * named. The returned fields do not include that credit. A named approval
 * comes down when permission is now anonymous. Any other mode is hidden,
 * including a pending withdrawal. Manual unpublish is hidden even when
 * permission would allow the letter.
 *
 * published_on remains the private admin publication date field on the view
 * object for internal callers; public feed must not expose it as the letter date.
 *
 * @param array<string, mixed> $publication       Publication state.
 * @param string               $permission_mode   Letter-view mode.
 * @param string               $permission_credit Letter-view credit.
 * @return array{public: bool, byline: string, title: string, body: string, published_on: string}
 */
function noelclark_v1_mail_room_publication_public_view($publication, $permission_mode, $permission_credit) {
    $visibility = noelclark_v1_mail_room_publication_string($publication['visibility']);
    $approval = noelclark_v1_mail_room_publication_text($publication['live_approval_mode']);
    $mode = noelclark_v1_mail_room_publication_text($permission_mode);
    $credit = noelclark_v1_mail_room_publication_text($permission_credit);
    $live_title = noelclark_v1_mail_room_publication_text($publication['live_title']);
    $live_body = noelclark_v1_mail_room_publication_text($publication['live_body']);
    $published_on = noelclark_v1_mail_room_publication_text($publication['live_published_on']);
    $withheld = function_exists('noelclark_v1_mail_room_public_name_withheld')
        ? noelclark_v1_mail_room_public_name_withheld()
        : 'Name Withheld';

    if ($visibility !== 'approved' || $live_title === '' || $live_body === '') {
        return noelclark_v1_mail_room_publication_hidden_view();
    }

    if ($approval !== 'anonymous' && $approval !== 'named') {
        return noelclark_v1_mail_room_publication_hidden_view();
    }

    if ($mode === 'anonymous' && $approval === 'anonymous') {
        return noelclark_v1_mail_room_publication_shown_view($withheld, $live_title, $live_body, $published_on);
    }

    if ($mode === 'named' && $approval === 'anonymous') {
        return noelclark_v1_mail_room_publication_shown_view($withheld, $live_title, $live_body, $published_on);
    }

    if ($mode === 'named' && $approval === 'named' && $credit !== '') {
        return noelclark_v1_mail_room_publication_shown_view($credit, $live_title, $live_body, $published_on);
    }

    return noelclark_v1_mail_room_publication_hidden_view();
}

/**
 * Whether the permission change should record a hide.
 *
 * Recording is for an approved letter that the public check now hides.
 * The public check remains the authority when this record is not written.
 * A change from anonymous approval to named permission does not record a hide.
 *
 * @param array<string, mixed> $publication       Publication state.
 * @param string               $permission_mode   Letter-view mode.
 * @param string               $permission_credit Letter-view credit.
 * @return array{record_hold: bool, reason: string}
 */
function noelclark_v1_mail_room_publication_permission_effect($publication, $permission_mode, $permission_credit) {
    $result = array();
    $result['record_hold'] = false;
    $result['reason'] = '';
    $visibility = noelclark_v1_mail_room_publication_string($publication['visibility']);

    if ($visibility !== 'approved') {
        return $result;
    }

    $view = noelclark_v1_mail_room_publication_public_view($publication, $permission_mode, $permission_credit);

    if ($view['public']) {
        return $result;
    }

    $mode = noelclark_v1_mail_room_publication_text($permission_mode);
    $approval = noelclark_v1_mail_room_publication_text($publication['live_approval_mode']);
    $result['record_hold'] = true;
    $result['reason'] = 'not_permitted';

    if ($mode === 'anonymous' && $approval === 'named') {
        $result['reason'] = 'anonymous_switch';
    }

    return $result;
}

/**
 * Store the hide note on the approved row without changing the approved copy.
 *
 * @param array<string, mixed> $publication       Publication state.
 * @param string               $permission_mode   Letter-view mode.
 * @param string               $permission_credit Letter-view credit.
 * @return array<string, mixed>
 */
function noelclark_v1_mail_room_publication_apply_permission($publication, $permission_mode, $permission_credit) {
    $next = noelclark_v1_mail_room_publication_copy($publication);
    $effect = noelclark_v1_mail_room_publication_permission_effect($publication, $permission_mode, $permission_credit);
    $visibility = noelclark_v1_mail_room_publication_string($publication['visibility']);

    if ($effect['record_hold']) {
        $next['permission_hold_reason'] = $effect['reason'];
    } elseif ($visibility === 'approved') {
        $next['permission_hold_reason'] = '';
    }

    $result = array();
    $result['publication'] = $next;
    $result['record_hold'] = $effect['record_hold'];
    $result['reason'] = $effect['reason'];
    $result['event_type'] = '';

    if ($effect['record_hold']) {
        $result['event_type'] = NOELCLARK_V1_MAIL_ROOM_EVENT_PUBLICATION_HELD;
    }

    return $result;
}

/**
 * Read mode and credit from a letter view. A missing view is not publishable.
 *
 * @param mixed $permission_view Letter view, or anything else.
 * @return array{ok: bool, mode: string, credit: string}
 */
function noelclark_v1_mail_room_publication_permission_from_letter_view($permission_view) {
    $result = array();

    if (!is_array($permission_view) || !isset($permission_view['mode'])) {
        $result['ok'] = false;
        $result['mode'] = 'no';
        $result['credit'] = '';

        return $result;
    }

    $credit = '';

    if (isset($permission_view['credit'])) {
        $credit = noelclark_v1_mail_room_publication_string($permission_view['credit']);
    }

    $result['ok'] = true;
    $result['mode'] = noelclark_v1_mail_room_publication_string($permission_view['mode']);
    $result['credit'] = $credit;

    return $result;
}

/**
 * Byline a saved draft would use if approved under the current letter view.
 *
 * Anonymous permission returns Name Withheld and does not use the credit.
 * An empty result means the draft would not be public.
 *
 * @param string $permission_mode   Letter-view mode.
 * @param string $permission_credit Letter-view credit.
 * @return string
 */
function noelclark_v1_mail_room_publication_preview_byline($permission_mode, $permission_credit) {
    $mode = noelclark_v1_mail_room_publication_text($permission_mode);
    $credit = noelclark_v1_mail_room_publication_text($permission_credit);

    if ($mode === 'anonymous') {
        return function_exists('noelclark_v1_mail_room_public_name_withheld')
            ? noelclark_v1_mail_room_public_name_withheld()
            : 'Name Withheld';
    }

    if ($mode === 'named' && $credit !== '') {
        return $credit;
    }

    return '';
}

/**
 * Draft, Published, Unpublished, or hidden because of writer permission.
 *
 * @param array<string, mixed> $publication       Publication state.
 * @param string               $permission_mode   Letter-view mode.
 * @param string               $permission_credit Letter-view credit.
 * @return string
 */
function noelclark_v1_mail_room_publication_status_label($publication, $permission_mode, $permission_credit) {
    $visibility = noelclark_v1_mail_room_publication_string($publication['visibility']);

    if ($visibility === 'unpublished') {
        return 'Unpublished';
    }

    if ($visibility !== 'approved') {
        return 'Draft';
    }

    $view = noelclark_v1_mail_room_publication_public_view($publication, $permission_mode, $permission_credit);

    if ($view['public']) {
        if (noelclark_v1_mail_room_publication_draft_differs_from_live($publication)) {
            return 'Published — unpublished changes';
        }

        return 'Published';
    }

    $hold_reason = isset($publication['permission_hold_reason'])
        ? noelclark_v1_mail_room_publication_text($publication['permission_hold_reason'])
        : '';

    // Approved live copy retained, but not visitor-visible (temporary hold / permission gate).
    // Not WITHDRAWN/REMOVED and not a change to editorial Published history.
    if ($hold_reason !== '') {
        return 'Temporarily held — not publicly available';
    }

    return 'Hidden because of writer permission';
}

/**
 * Whether current permission may receive an automatic public draft.
 *
 * RED / private effective mode is refused. Pending protective holds that
 * resolve to mode no are refused by the caller using the letter view.
 *
 * @param string $permission_mode Letter-view mode.
 * @return bool
 */
function noelclark_v1_mail_room_publication_eligible_for_prepare($permission_mode) {
    $mode = noelclark_v1_mail_room_publication_text($permission_mode);

    return $mode === 'anonymous' || $mode === 'named';
}

/**
 * Safe public title when no editorial title has been chosen.
 *
 * Generic on purpose: do not derive titles from letter text in Phase 2A.
 * Anonymous correspondence must not leak private detail into metadata.
 *
 * @return string
 */
function noelclark_v1_mail_room_publication_safe_title_fallback() {
    return 'A letter';
}

/**
 * Whether the draft currently differs from the approved live copy.
 *
 * @param array<string, mixed> $publication Publication state.
 * @return bool
 */
function noelclark_v1_mail_room_publication_draft_differs_from_live($publication) {
    if (!is_array($publication)) {
        return false;
    }

    $pairs = array(
        array('draft_title', 'live_title'),
        array('draft_body', 'live_body'),
        array('draft_published_on', 'live_published_on'),
        array('draft_correspondence_date', 'live_correspondence_date'),
        array('draft_recipient_public', 'live_recipient_public'),
    );

    foreach ($pairs as $pair) {
        $draft = noelclark_v1_mail_room_publication_text(
            isset($publication[$pair[0]]) ? $publication[$pair[0]] : ''
        );
        $live = noelclark_v1_mail_room_publication_text(
            isset($publication[$pair[1]]) ? $publication[$pair[1]] : ''
        );

        if ($draft !== $live) {
            return true;
        }
    }

    return false;
}

/**
 * Whether an existing publication row already carries draft or live content
 * that automatic preparation must not overwrite.
 *
 * @param array<string, mixed> $publication Publication state.
 * @return bool
 */
function noelclark_v1_mail_room_publication_has_protected_content($publication) {
    if (!is_array($publication)) {
        return false;
    }

    $visibility = noelclark_v1_mail_room_publication_string(
        isset($publication['visibility']) ? $publication['visibility'] : ''
    );

    if ($visibility === 'approved' || $visibility === 'unpublished') {
        return true;
    }

    if (noelclark_v1_mail_room_publication_text(isset($publication['live_title']) ? $publication['live_title'] : '') !== '') {
        return true;
    }

    if (noelclark_v1_mail_room_publication_text(isset($publication['live_body']) ? $publication['live_body'] : '') !== '') {
        return true;
    }

    if (noelclark_v1_mail_room_publication_text(isset($publication['draft_title']) ? $publication['draft_title'] : '') !== '') {
        return true;
    }

    if (noelclark_v1_mail_room_publication_text(isset($publication['draft_body']) ? $publication['draft_body'] : '') !== '') {
        return true;
    }

    return false;
}

/**
 * Build or preserve an automatic public draft proposal.
 *
 * Idempotent. Never publishes. Never mutates live fields. Never overwrites
 * existing draft text, titles, or approved content. Preparation failure is
 * expressed as a skipped/refused result for the caller; the original letter
 * is out of scope here.
 *
 * @param array<string, mixed> $publication Existing publication state (may be blank).
 * @param string               $letter_body Immutable original letter text.
 * @param string               $permission_mode Letter-view mode.
 * @param string               $recipient_public Prepared public recipient label.
 * @param string               $correspondence_date Public correspondence date token or ''.
 * @param string               $title Optional title; empty uses the safe fallback.
 * @return array{ok: bool, action: string, code: string, publication: array<string, mixed>}
 */
function noelclark_v1_mail_room_publication_prepare_proposal(
    $publication,
    $letter_body,
    $permission_mode,
    $recipient_public = '',
    $correspondence_date = '',
    $title = ''
) {
    $state = is_array($publication)
        ? noelclark_v1_mail_room_publication_copy($publication)
        : noelclark_v1_mail_room_publication_blank('');

    $result = array(
        'ok'          => true,
        'action'      => 'unchanged',
        'code'        => '',
        'publication' => $state,
    );

    if (!noelclark_v1_mail_room_publication_eligible_for_prepare($permission_mode)) {
        $result['ok']     = false;
        $result['action'] = 'skipped';
        $result['code']   = 'not_eligible';

        return $result;
    }

    $body = noelclark_v1_mail_room_publication_string($letter_body);

    if ($body === '') {
        $result['ok']     = false;
        $result['action'] = 'skipped';
        $result['code']   = 'empty_body';

        return $result;
    }

    if (noelclark_v1_mail_room_publication_has_protected_content($state)) {
        $result['action'] = 'unchanged';
        $result['code']   = 'preserved';

        return $result;
    }

    $title = noelclark_v1_mail_room_publication_text($title);

    if ($title === '') {
        $title = noelclark_v1_mail_room_publication_safe_title_fallback();
    }

    $recipient_public = noelclark_v1_mail_room_publication_string($recipient_public);

    if ($recipient_public === '') {
        $recipient_public = function_exists('noelclark_v1_mail_room_public_name_withheld')
            ? noelclark_v1_mail_room_public_name_withheld()
            : 'Name Withheld';
    }

    $next = noelclark_v1_mail_room_publication_save_draft(
        $state,
        $title,
        $body,
        '',
        noelclark_v1_mail_room_publication_text($correspondence_date),
        $recipient_public
    );
    $next['visibility'] = 'draft';

    $result['action']      = 'prepared';
    $result['publication'] = $next;

    return $result;
}

/**
 * Default operative recipient choice from the writer's authorization.
 *
 * Does not invent public identity. Missing or unauthorized consent returns ''.
 *
 * @param array<string, mixed> $row Submission row.
 * @return string as_written|alternate|private|''
 */
function noelclark_v1_mail_room_publication_default_operative_recipient($row) {
    if (!is_array($row)) {
        return '';
    }

    $choice = isset($row['recipient_display_choice']) && $row['recipient_display_choice'] !== null
        ? trim((string) $row['recipient_display_choice'])
        : '';

    if ($choice === 'as_written' || $choice === 'alternate' || $choice === 'private') {
        return $choice;
    }

    return '';
}

/**
 * Search engines may fetch the public letter page and are asked not to index it.
 *
 * The public page sends this in markup and in the HTTP header. robots.txt
 * must not disallow the page, or the crawler cannot read the noindex instruction.
 *
 * @return array{robots_meta: string, header_name: string, header_value: string, robots_txt_disallow: bool}
 */
function noelclark_v1_mail_room_publication_index_instructions() {
    $result = array();
    $result['robots_meta'] = 'noindex';
    $result['header_name'] = 'X-Robots-Tag';
    $result['header_value'] = 'noindex';
    $result['robots_txt_disallow'] = false;

    return $result;
}

/**
 * History row facts. The event table's created_at is when this happened.
 *
 * @param string               $event_type Stored event type.
 * @param array<string, mixed> $payload    Event payload.
 * @param string               $created_at GMT timestamp.
 * @return array{event_type: string, payload: array<string, mixed>, created_at: string}
 */
function noelclark_v1_mail_room_publication_event_row($event_type, $payload, $created_at) {
    $result = array();
    $result['event_type'] = noelclark_v1_mail_room_publication_string($event_type);
    $result['payload'] = $payload;
    $result['created_at'] = noelclark_v1_mail_room_publication_string($created_at);

    return $result;
}
