<?php
/**
 * Private Mail Room publication revision storage (Schema 5 companion).
 *
 * Stores meaningful saved public-draft versions and exact publication snapshots.
 * Never exposed on public feeds, REST, localized JS, metadata, sitemaps,
 * notifications, or debug output. Revision refs are opaque and private.
 *
 * Restoring a revision updates the working draft only. It never changes live
 * public fields, operative sharing permission, credit, or protective holds.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var string Synthetic review key for the immutable original letter. */
const NOELCLARK_V1_MAIL_ROOM_REVISION_ORIGINAL = 'original';

/** @var string Kind: owner Save edits (deduped). */
const NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT = 'draft_save';

/** @var string Kind: exact public version at successful publish. */
const NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED = 'publication_snapshot';

/** @var string Kind: existing draft captured at Schema 5 migration. */
const NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT = 'migration_existing_draft';

/** @var string Kind: existing live copy captured at Schema 5 migration. */
const NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_LIVE = 'migration_existing_live';

/**
 * Whether the private revision table exists.
 *
 * @return bool
 */
function noelclark_v1_mail_room_publication_revisions_ready() {
    global $wpdb;

    if (!function_exists('noelclark_v1_mail_room_table') || !isset($wpdb) || !is_object($wpdb)) {
        return false;
    }

    $table = noelclark_v1_mail_room_table('mr_publication_revisions');
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));

    return $found === $table;
}

/**
 * Stable content fingerprint for deduplication (presentation fields, not permissions).
 *
 * @param string $title               Title.
 * @param string $body                Body.
 * @param string $published_on        Editorial published-on date (Y-m-d or empty).
 * @param string $correspondence_date Correspondence token or empty.
 * @param string $recipient_public    Public recipient text or empty.
 * @return string 64-char hex sha256.
 */
function noelclark_v1_mail_room_publication_revision_content_hash(
    $title,
    $body,
    $published_on,
    $correspondence_date,
    $recipient_public
) {
    $payload = array(
        'title'               => trim((string) $title),
        'body'                => (string) $body,
        'published_on'        => trim((string) $published_on),
        'correspondence_date' => trim((string) $correspondence_date),
        'recipient_public'    => trim((string) $recipient_public),
    );

    $encoded = function_exists('wp_json_encode') ? wp_json_encode($payload) : json_encode($payload);

    return hash('sha256', is_string($encoded) ? $encoded : '');
}

/**
 * Presentation payload extracted from a publication draft or live slice.
 *
 * @param array<string, mixed> $publication Publication row/state.
 * @param string               $side        draft|live.
 * @return array{title: string, body: string, published_on: string, correspondence_date: string, recipient_public: string, hash: string}
 */
function noelclark_v1_mail_room_publication_revision_payload_from_publication($publication, $side) {
    $side = ($side === 'live') ? 'live' : 'draft';
    $title = isset($publication[$side . '_title']) ? (string) $publication[$side . '_title'] : '';
    $body  = isset($publication[$side . '_body']) ? (string) $publication[$side . '_body'] : '';
    $on    = isset($publication[$side . '_published_on']) && $publication[$side . '_published_on'] !== null
        ? (string) $publication[$side . '_published_on']
        : '';
    $cdate = isset($publication[$side . '_correspondence_date']) && $publication[$side . '_correspondence_date'] !== null
        ? (string) $publication[$side . '_correspondence_date']
        : '';
    $recipient = isset($publication[$side . '_recipient_public']) && $publication[$side . '_recipient_public'] !== null
        ? (string) $publication[$side . '_recipient_public']
        : '';

    return array(
        'title'               => $title,
        'body'                => $body,
        'published_on'        => $on,
        'correspondence_date' => $cdate,
        'recipient_public'    => $recipient,
        'hash'                => noelclark_v1_mail_room_publication_revision_content_hash(
            $title,
            $body,
            $on,
            $cdate,
            $recipient
        ),
    );
}

/**
 * Owner-facing label for one revision kind + timestamp.
 *
 * @param string $kind       Stored kind.
 * @param string $created_at GMT datetime.
 * @return string
 */
function noelclark_v1_mail_room_publication_revision_label($kind, $created_at) {
    $when = '';

    if (is_string($created_at) && $created_at !== '' && function_exists('noelclark_v1_mail_room_format_eastern')) {
        $when = noelclark_v1_mail_room_format_eastern($created_at);
    }

    if ($kind === NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED) {
        return $when !== '' ? ('Published — ' . $when) : 'Published version';
    }

    if ($kind === NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_DRAFT) {
        return $when !== '' ? ('Saved draft — ' . $when) : 'Saved draft';
    }

    if ($kind === NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_DRAFT) {
        return 'Existing draft at Schema 5 migration';
    }

    if ($kind === NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_MIGRATE_LIVE) {
        return 'Existing published version at Schema 5 migration';
    }

    if ($kind === NOELCLARK_V1_MAIL_ROOM_REVISION_ORIGINAL || $kind === 'original') {
        return 'Original letter';
    }

    return $when !== '' ? ('Saved version — ' . $when) : 'Saved version';
}

/**
 * Whether Review All should appear (original + at least one other distinct version).
 *
 * @param array<int, array<string, mixed>> $choices Dropdown choices including original.
 * @return bool
 */
function noelclark_v1_mail_room_publication_review_all_visible($choices) {
    return is_array($choices) && count($choices) >= 2;
}

/**
 * Insert one revision after a successful write.
 *
 * Draft/migration kinds skip identical consecutive content. Publication
 * snapshots always insert so each successful publish keeps a private
 * historical record; Review All still dedupes identical content for editing.
 *
 * @param int                  $mr_id            Letter id.
 * @param string               $kind             Revision kind.
 * @param array<string, mixed> $payload          Presentation payload (+ hash).
 * @param string               $created_at       GMT datetime.
 * @param string               $source_event_ref Optional history event_ref.
 * @return array{ok: bool, skipped?: bool, revision_ref?: string, code?: string}
 */
function noelclark_v1_mail_room_publication_revision_record(
    $mr_id,
    $kind,
    $payload,
    $created_at,
    $source_event_ref = ''
) {
    global $wpdb;

    $mr_id = (int) $mr_id;
    $kind  = (string) $kind;

    if ($mr_id < 1 || !noelclark_v1_mail_room_publication_revisions_ready()) {
        return array(
            'ok'   => false,
            'code' => 'unavailable',
        );
    }

    $body = isset($payload['body']) ? (string) $payload['body'] : '';

    if (trim($body) === '' && trim((string) (isset($payload['title']) ? $payload['title'] : '')) === '') {
        return array(
            'ok'      => true,
            'skipped' => true,
        );
    }

    $hash = isset($payload['hash'])
        ? (string) $payload['hash']
        : noelclark_v1_mail_room_publication_revision_content_hash(
            isset($payload['title']) ? $payload['title'] : '',
            $body,
            isset($payload['published_on']) ? $payload['published_on'] : '',
            isset($payload['correspondence_date']) ? $payload['correspondence_date'] : '',
            isset($payload['recipient_public']) ? $payload['recipient_public'] : ''
        );

    $table = noelclark_v1_mail_room_table('mr_publication_revisions');
    // Exact publication events keep a row even when presentation matches the prior save.
    $dedupe_identical = ($kind !== NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED);

    if ($dedupe_identical) {
        $latest_hash = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT content_hash FROM {$table} WHERE mr_id = %d ORDER BY id DESC LIMIT 1",
                $mr_id
            )
        );

        if (is_string($latest_hash) && $latest_hash === $hash) {
            return array(
                'ok'      => true,
                'skipped' => true,
            );
        }
    }

    $revision_ref = noelclark_v1_mail_room_generate_opaque_ref();
    $cdate        = isset($payload['correspondence_date']) ? trim((string) $payload['correspondence_date']) : '';
    $published_on = isset($payload['published_on']) ? trim((string) $payload['published_on']) : '';
    $inserted     = $wpdb->insert(
        $table,
        array(
            'revision_ref'         => $revision_ref,
            'mr_id'                => $mr_id,
            'kind'                 => (string) $kind,
            'title'                => isset($payload['title']) ? (string) $payload['title'] : '',
            'body'                 => $body,
            'published_on'         => ($published_on === '' ? null : $published_on),
            'correspondence_date'  => ($cdate === '' ? null : $cdate),
            'recipient_public'     => isset($payload['recipient_public']) ? (string) $payload['recipient_public'] : '',
            'content_hash'         => $hash,
            'source_event_ref'     => ($source_event_ref !== '' ? (string) $source_event_ref : null),
            'created_at'           => (string) $created_at,
        ),
        array('%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
    );

    if ($inserted === false || (int) $inserted < 1) {
        return array(
            'ok'   => false,
            'code' => 'storage',
        );
    }

    return array(
        'ok'           => true,
        'revision_ref' => $revision_ref,
    );
}

/**
 * Load stored revisions for one letter (newest first). Caps for admin dropdown.
 *
 * @param int $mr_id Letter id.
 * @param int $limit Max rows.
 * @return array<int, array<string, mixed>>
 */
function noelclark_v1_mail_room_publication_revision_rows($mr_id, $limit = 40) {
    global $wpdb;

    $mr_id = (int) $mr_id;

    if ($mr_id < 1 || !noelclark_v1_mail_room_publication_revisions_ready()) {
        return array();
    }

    $table = noelclark_v1_mail_room_table('mr_publication_revisions');
    $rows  = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT revision_ref, kind, title, body, published_on, correspondence_date, "
            . 'recipient_public, content_hash, created_at, source_event_ref '
            . "FROM {$table} WHERE mr_id = %d ORDER BY id DESC LIMIT %d",
            $mr_id,
            max(1, (int) $limit)
        ),
        ARRAY_A
    );

    return is_array($rows) ? $rows : array();
}

/**
 * Build Review All choices: original + stored revisions with distinct content.
 *
 * @param string               $letter_body Immutable original body.
 * @param array<int, array<string, mixed>> $rows Stored revisions newest-first.
 * @return array<int, array{key: string, label: string, title: string, body: string, published_on: string, correspondence_date: string, recipient_public: string, hash: string}>
 */
function noelclark_v1_mail_room_publication_revision_review_choices($letter_body, $rows) {
    $choices = array();
    $seen    = array();

    $original_hash = noelclark_v1_mail_room_publication_revision_content_hash(
        '',
        (string) $letter_body,
        '',
        '',
        ''
    );
    $choices[] = array(
        'key'                 => NOELCLARK_V1_MAIL_ROOM_REVISION_ORIGINAL,
        'label'               => 'Original letter',
        'title'               => '',
        'body'                => (string) $letter_body,
        'published_on'        => '',
        'correspondence_date' => '',
        'recipient_public'    => '',
        'hash'                => $original_hash,
    );
    $seen[$original_hash] = true;

    if (!is_array($rows)) {
        return $choices;
    }

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['revision_ref'], $row['content_hash'])) {
            continue;
        }

        $hash = (string) $row['content_hash'];

        if ($hash === '' || isset($seen[$hash])) {
            continue;
        }

        $seen[$hash] = true;
        $choices[]   = array(
            'key'                 => (string) $row['revision_ref'],
            'label'               => noelclark_v1_mail_room_publication_revision_label(
                isset($row['kind']) ? (string) $row['kind'] : '',
                isset($row['created_at']) ? (string) $row['created_at'] : ''
            ),
            'title'               => isset($row['title']) ? (string) $row['title'] : '',
            'body'                => isset($row['body']) ? (string) $row['body'] : '',
            'published_on'        => isset($row['published_on']) && $row['published_on'] !== null
                ? (string) $row['published_on']
                : '',
            'correspondence_date' => isset($row['correspondence_date']) && $row['correspondence_date'] !== null
                ? (string) $row['correspondence_date']
                : '',
            'recipient_public'    => isset($row['recipient_public']) && $row['recipient_public'] !== null
                ? (string) $row['recipient_public']
                : '',
            'hash'                => $hash,
        );
    }

    return $choices;
}

/**
 * Resolve one review choice for a letter, enforcing mr_id ownership.
 *
 * @param int    $mr_id       Letter id.
 * @param string $letter_body Original body.
 * @param string $key         original or revision_ref.
 * @return array{ok: true, choice: array<string, mixed>}|array{ok: false, code: string}
 */
function noelclark_v1_mail_room_publication_revision_resolve($mr_id, $letter_body, $key) {
    $key = trim((string) $key);

    if ($key === '' || $key === NOELCLARK_V1_MAIL_ROOM_REVISION_ORIGINAL) {
        $choices = noelclark_v1_mail_room_publication_revision_review_choices($letter_body, array());

        return array(
            'ok'     => true,
            'choice' => $choices[0],
        );
    }

    if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
        return array(
            'ok'   => false,
            'code' => 'invalid',
        );
    }

    global $wpdb;

    if (!noelclark_v1_mail_room_publication_revisions_ready()) {
        return array(
            'ok'   => false,
            'code' => 'unavailable',
        );
    }

    $table = noelclark_v1_mail_room_table('mr_publication_revisions');
    $row   = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT revision_ref, kind, title, body, published_on, correspondence_date, "
            . 'recipient_public, content_hash, created_at '
            . "FROM {$table} WHERE mr_id = %d AND revision_ref = %s LIMIT 1",
            (int) $mr_id,
            $key
        ),
        ARRAY_A
    );

    if (!is_array($row)) {
        return array(
            'ok'   => false,
            'code' => 'not_found',
        );
    }

    return array(
        'ok'     => true,
        'choice' => array(
            'key'                 => (string) $row['revision_ref'],
            'label'               => noelclark_v1_mail_room_publication_revision_label(
                (string) $row['kind'],
                (string) $row['created_at']
            ),
            'title'               => (string) $row['title'],
            'body'                => (string) $row['body'],
            'published_on'        => $row['published_on'] !== null ? (string) $row['published_on'] : '',
            'correspondence_date' => $row['correspondence_date'] !== null ? (string) $row['correspondence_date'] : '',
            'recipient_public'    => $row['recipient_public'] !== null ? (string) $row['recipient_public'] : '',
            'hash'                => (string) $row['content_hash'],
        ),
    );
}

/**
 * Latest publication snapshot revision_ref for a letter (future publish confirmation hook).
 *
 * @param int $mr_id Letter id.
 * @return string Empty when none.
 */
function noelclark_v1_mail_room_publication_latest_snapshot_revision_ref($mr_id) {
    global $wpdb;

    $mr_id = (int) $mr_id;

    if ($mr_id < 1 || !noelclark_v1_mail_room_publication_revisions_ready()) {
        return '';
    }

    $table = noelclark_v1_mail_room_table('mr_publication_revisions');
    $ref   = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT revision_ref FROM {$table} WHERE mr_id = %d AND kind = %s "
            . 'ORDER BY id DESC LIMIT 1',
            $mr_id,
            NOELCLARK_V1_MAIL_ROOM_REVISION_KIND_PUBLISHED
        )
    );

    return is_string($ref) ? $ref : '';
}
