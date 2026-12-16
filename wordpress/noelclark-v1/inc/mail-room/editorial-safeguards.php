<?php
/**
 * Mail Room P4 editorial privacy safeguards (admin-only, advisory).
 *
 * Local deterministic detection, private original-versus-draft comparison,
 * and exact-version publication fingerprints. Never auto-redacts, never
 * publishes, never claims anonymity, and never writes public metadata.
 *
 * Known private identity is used only inside authorized admin detection.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public-facing fields inspected by the advisory scanner.
 *
 * @return string[]
 */
function noelclark_v1_mail_room_editorial_public_field_keys() {
    return array('title', 'body', 'recipient', 'byline', 'correspondence_date');
}

/**
 * Normalize text for case-insensitive matching.
 *
 * @param mixed $value Raw text.
 * @return string
 */
function noelclark_v1_mail_room_editorial_normalize($value) {
    $text = trim((string) $value);

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }

    return strtolower($text);
}

/**
 * Whether a candidate identity needle is safe to search (avoids tiny/common tokens).
 *
 * @param string $needle Candidate.
 * @return bool
 */
function noelclark_v1_mail_room_editorial_needle_usable($needle) {
    $needle = trim((string) $needle);
    $len    = function_exists('mb_strlen') ? mb_strlen($needle, 'UTF-8') : strlen($needle);

    if ($len < 3) {
        return false;
    }

    $skip = array(
        'the', 'and', 'for', 'you', 'your', 'with', 'from', 'this', 'that',
        'name', 'withheld', 'letter', 'mail', 'room',
    );

    return !in_array(noelclark_v1_mail_room_editorial_normalize($needle), $skip, true);
}

/**
 * Name variants for a known person label.
 *
 * @param string $name Full name or credit.
 * @return string[]
 */
function noelclark_v1_mail_room_editorial_name_variants($name) {
    $name = trim(preg_replace('/\s+/', ' ', (string) $name));

    if ($name === '' || !noelclark_v1_mail_room_editorial_needle_usable($name)) {
        $parts_only = preg_split('/\s+/', $name);
        $out        = array();

        if (is_array($parts_only)) {
            foreach ($parts_only as $part) {
                if (noelclark_v1_mail_room_editorial_needle_usable($part)) {
                    $out[] = $part;
                }
            }
        }

        return array_values(array_unique($out));
    }

    $variants = array($name);
    $parts    = preg_split('/\s+/', $name);

    if (is_array($parts) && count($parts) >= 2) {
        foreach ($parts as $part) {
            if (noelclark_v1_mail_room_editorial_needle_usable($part)) {
                $variants[] = $part;
            }
        }
    }

    return array_values(array_unique($variants));
}

/**
 * Build private identity needles for admin detection.
 *
 * @param array<string, mixed> $row             Letter row with private contact fields.
 * @param string               $permission_mode anonymous|named|no.
 * @return array<int, array{kind: string, needle: string}>
 */
function noelclark_v1_mail_room_editorial_identity_needles($row, $permission_mode) {
    $needles = array();
    $add     = static function ($kind, $value) use (&$needles) {
        $value = trim((string) $value);

        if (!noelclark_v1_mail_room_editorial_needle_usable($value)) {
            return;
        }

        $needles[] = array(
            'kind'   => (string) $kind,
            'needle' => $value,
        );
    };

    $display = isset($row['display_name']) ? (string) $row['display_name'] : '';
    foreach (noelclark_v1_mail_room_editorial_name_variants($display) as $variant) {
        $add('writer_name', $variant);
    }

    $email = isset($row['email']) ? trim((string) $row['email']) : '';
    if ($email !== '') {
        $add('email', $email);
        $at = strpos($email, '@');
        if ($at !== false) {
            $add('email_handle', substr($email, 0, $at));
        }
    }

    $recipient = isset($row['recipient_original']) ? (string) $row['recipient_original'] : '';
    foreach (noelclark_v1_mail_room_editorial_name_variants($recipient) as $variant) {
        $add('recipient_name', $variant);
    }

    $wording = isset($row['recipient_public_wording']) ? (string) $row['recipient_public_wording'] : '';
    foreach (noelclark_v1_mail_room_editorial_name_variants($wording) as $variant) {
        $add('recipient_name', $variant);
    }

    // Anonymous publication must not carry the writer's credit/name into public fields.
    if ((string) $permission_mode !== 'named') {
        $credit = isset($row['public_credit']) ? (string) $row['public_credit'] : '';
        foreach (noelclark_v1_mail_room_editorial_name_variants($credit) as $variant) {
            $add('writer_name', $variant);
        }

        $operative = isset($row['operative_public_credit']) ? (string) $row['operative_public_credit'] : '';
        foreach (noelclark_v1_mail_room_editorial_name_variants($operative) as $variant) {
            $add('writer_name', $variant);
        }
    }

    $unique = array();
    $seen   = array();

    foreach ($needles as $item) {
        $key = $item['kind'] . "\n" . noelclark_v1_mail_room_editorial_normalize($item['needle']);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $unique[]   = $item;
    }

    return $unique;
}

/**
 * Find whole-token / substring matches for a needle.
 *
 * @param string $haystack Field text.
 * @param string $needle   Search text.
 * @return array<int, array{start: int, length: int, excerpt: string}>
 */
function noelclark_v1_mail_room_editorial_find_needle($haystack, $needle) {
    $haystack = (string) $haystack;
    $needle   = (string) $needle;
    $hits     = array();

    if ($haystack === '' || $needle === '') {
        return $hits;
    }

    $quoted = preg_quote($needle, '/');
    $ok     = preg_match_all('/(?<![\p{L}\p{N}_])' . $quoted . '(?![\p{L}\p{N}_])/iu', $haystack, $matches, PREG_OFFSET_CAPTURE);

    if ($ok === false || empty($matches[0])) {
        return $hits;
    }

    foreach ($matches[0] as $match) {
        $start  = (int) $match[1];
        $text   = (string) $match[0];
        $hits[] = array(
            'start'   => $start,
            'length'  => strlen($text),
            'excerpt' => $text,
        );
    }

    return $hits;
}

/**
 * Pattern scanners for emails, phones, addresses, handles, URLs, IDs.
 *
 * @param string $text Field text.
 * @return array<int, array{kind: string, excerpt: string, start: int, length: int}>
 */
function noelclark_v1_mail_room_editorial_pattern_hits($text) {
    $text = (string) $text;
    $hits = array();
    $patterns = array(
        'email'   => '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        'url'     => '/\b(?:https?:\/\/|www\.)[^\s<>"\']+/i',
        'handle'  => '/(?<![\w.])@[A-Za-z0-9_]{3,30}\b/',
        'phone'   => '/(?<!\d)(?:\+?1[\s.\-]?)?(?:\(?\d{3}\)?[\s.\-]?)\d{3}[\s.\-]?\d{4}(?!\d)/',
        'address' => '/\b\d{1,6}\s+[A-Za-z0-9.\'\-]+\s+(?:street|st|avenue|ave|road|rd|boulevard|blvd|lane|ln|drive|dr|court|ct|way|place|pl)\b\.?/i',
        'id'      => '/\b\d{3}-\d{2}-\d{4}\b/',
    );

    foreach ($patterns as $kind => $pattern) {
        if (!preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            continue;
        }

        foreach ($matches[0] as $match) {
            $excerpt = (string) $match[0];
            $digits  = preg_replace('/\D+/', '', $excerpt);

            if ($kind === 'phone' && (!is_string($digits) || strlen($digits) < 10)) {
                continue;
            }

            $hits[] = array(
                'kind'    => $kind,
                'excerpt' => $excerpt,
                'start'   => (int) $match[1],
                'length'  => strlen($excerpt),
            );
        }
    }

    return $hits;
}

/**
 * Advisory scan of public-facing presentation fields.
 *
 * @param array<string, string> $fields Public fields.
 * @param array<string, mixed>  $row    Private letter row.
 * @param string                $mode   Permission mode.
 * @return array{count: int, summary: string, findings: array<int, array<string, mixed>>}
 */
function noelclark_v1_mail_room_editorial_scan_public_fields($fields, $row, $mode) {
    $findings = array();
    $needles  = noelclark_v1_mail_room_editorial_identity_needles(is_array($row) ? $row : array(), (string) $mode);
    $labels   = array(
        'title'               => 'Public title',
        'body'                => 'Public letter text',
        'recipient'           => 'Public recipient',
        'byline'              => 'Public credit',
        'correspondence_date' => 'Correspondence date',
        'writer_name'         => 'Possible writer name',
        'recipient_name'      => 'Possible recipient name',
        'email'               => 'Email address',
        'email_handle'        => 'Email handle',
        'url'                 => 'Web address',
        'handle'              => 'Social handle',
        'phone'               => 'Telephone number',
        'address'             => 'Possible street address',
        'id'                  => 'Possible identification number',
    );

    foreach (noelclark_v1_mail_room_editorial_public_field_keys() as $field) {
        $text = isset($fields[$field]) ? (string) $fields[$field] : '';

        foreach ($needles as $needle) {
            // Authorized named credit may appear in the public byline.
            if (
                (string) $mode === 'named'
                && $field === 'byline'
                && $needle['kind'] === 'writer_name'
            ) {
                continue;
            }

            foreach (noelclark_v1_mail_room_editorial_find_needle($text, $needle['needle']) as $hit) {
                $findings[] = array(
                    'field'   => $field,
                    'kind'    => $needle['kind'],
                    'label'   => $labels[$needle['kind']],
                    'where'   => $labels[$field],
                    'excerpt' => $hit['excerpt'],
                    'start'   => $hit['start'],
                    'length'  => $hit['length'],
                );
            }
        }

        foreach (noelclark_v1_mail_room_editorial_pattern_hits($text) as $hit) {
            $findings[] = array(
                'field'   => $field,
                'kind'    => $hit['kind'],
                'label'   => $labels[$hit['kind']],
                'where'   => $labels[$field],
                'excerpt' => $hit['excerpt'],
                'start'   => $hit['start'],
                'length'  => $hit['length'],
            );
        }
    }

    $deduped = array();
    $seen    = array();

    usort(
        $findings,
        static function ($left, $right) {
            return strlen((string) $right['excerpt']) <=> strlen((string) $left['excerpt']);
        }
    );

    foreach ($findings as $finding) {
        $key = $finding['field'] . '|' . $finding['kind'] . '|' . $finding['start'] . '|' . $finding['excerpt'];
        if (isset($seen[$key])) {
            continue;
        }

        $covered = false;
        foreach ($deduped as $kept) {
            if ($kept['field'] !== $finding['field'] || $kept['kind'] !== $finding['kind']) {
                continue;
            }
            $kept_end = (int) $kept['start'] + (int) $kept['length'];
            $hit_end  = (int) $finding['start'] + (int) $finding['length'];
            if ((int) $finding['start'] >= (int) $kept['start'] && $hit_end <= $kept_end) {
                $covered = true;
                break;
            }
        }

        if ($covered) {
            continue;
        }

        $seen[$key] = true;
        $deduped[]  = $finding;
    }

    $count = count($deduped);

    if ($count === 0) {
        $summary = 'No likely identifying details were flagged. Others may remain.';
    } elseif ($count === 1) {
        $summary = '1 possible identifying detail found. Others may remain.';
    } else {
        $summary = $count . ' possible identifying details found. Others may remain.';
    }

    return array(
        'count'    => $count,
        'summary'  => $summary,
        'findings' => $deduped,
    );
}

/**
 * Word-level comparison tokens.
 *
 * @param string $text Source.
 * @return string[]
 */
function noelclark_v1_mail_room_editorial_tokenize($text) {
    $text = (string) $text;

    if ($text === '') {
        return array();
    }

    $parts = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

    return is_array($parts) ? $parts : array($text);
}

/**
 * Read-only original-versus-edited body comparison.
 *
 * @param string $original Immutable original letter.
 * @param string $edited   Current public draft.
 * @return array<int, array{type: string, text: string}>
 */
function noelclark_v1_mail_room_editorial_compare_text($original, $edited) {
    $original = str_replace(array("\r\n", "\r"), "\n", (string) $original);
    $edited   = str_replace(array("\r\n", "\r"), "\n", (string) $edited);
    $a = noelclark_v1_mail_room_editorial_tokenize($original);
    $b = noelclark_v1_mail_room_editorial_tokenize($edited);
    $n = count($a);
    $m = count($b);
    $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

    for ($i = $n - 1; $i >= 0; $i--) {
        for ($j = $m - 1; $j >= 0; $j--) {
            if ($a[$i] === $b[$j]) {
                $lcs[$i][$j] = $lcs[$i + 1][$j + 1] + 1;
            } else {
                $lcs[$i][$j] = max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }
    }

    $ops = array();
    $i   = 0;
    $j   = 0;

    while ($i < $n && $j < $m) {
        if ($a[$i] === $b[$j]) {
            $ops[] = array('type' => 'same', 'text' => $a[$i]);
            $i++;
            $j++;
        } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
            $ops[] = array('type' => 'removed', 'text' => $a[$i]);
            $i++;
        } else {
            $ops[] = array('type' => 'added', 'text' => $b[$j]);
            $j++;
        }
    }

    while ($i < $n) {
        $ops[] = array('type' => 'removed', 'text' => $a[$i]);
        $i++;
    }

    while ($j < $m) {
        $ops[] = array('type' => 'added', 'text' => $b[$j]);
        $j++;
    }

    return $ops;
}

/**
 * Presentation-field differences for the private comparison.
 *
 * @param array<string, string> $original Original presentation.
 * @param array<string, string> $edited   Draft presentation.
 * @return array<int, array{field: string, original: string, edited: string}>
 */
function noelclark_v1_mail_room_editorial_compare_fields($original, $edited) {
    $keys = array(
        'title'               => 'Public title',
        'recipient'           => 'Public recipient',
        'correspondence_date' => 'Correspondence date',
        'byline'              => 'Public credit',
    );
    $changes = array();

    foreach ($keys as $key => $label) {
        $left  = isset($original[$key]) ? trim((string) $original[$key]) : '';
        $right = isset($edited[$key]) ? trim((string) $edited[$key]) : '';

        if ($key === 'title') {
            $fallback = function_exists('noelclark_v1_mail_room_publication_safe_title_fallback')
                ? noelclark_v1_mail_room_publication_safe_title_fallback()
                : 'A letter';
            if ($left === '' || strcasecmp($left, $fallback) === 0) {
                $left = '';
            }
            if ($right === '' || strcasecmp($right, $fallback) === 0) {
                $right = '';
            }
        }

        if ($left === $right) {
            continue;
        }

        $changes[] = array(
            'field'    => $label,
            'original' => $left !== '' ? $left : '—',
            'edited'   => $right !== '' ? $right : '—',
        );
    }

    return $changes;
}

/**
 * Canonical exact-version publication fingerprint.
 *
 * @param array<string, mixed> $payload Confirm payload.
 * @return string 64-char hex.
 */
function noelclark_v1_mail_room_publication_confirm_fingerprint($payload) {
    $payload = is_array($payload) ? $payload : array();
    $canon   = array(
        'title'               => trim((string) (isset($payload['title']) ? $payload['title'] : '')),
        'body'                => str_replace(array("\r\n", "\r"), "\n", (string) (isset($payload['body']) ? $payload['body'] : '')),
        'published_on'        => trim((string) (isset($payload['published_on']) ? $payload['published_on'] : '')),
        'correspondence_date' => trim((string) (isset($payload['correspondence_date']) ? $payload['correspondence_date'] : '')),
        'recipient'           => trim((string) (isset($payload['recipient']) ? $payload['recipient'] : '')),
        'permission_mode'     => trim((string) (isset($payload['permission_mode']) ? $payload['permission_mode'] : '')),
        'permission_credit'   => trim((string) (isset($payload['permission_credit']) ? $payload['permission_credit'] : '')),
        'visibility'          => trim((string) (isset($payload['visibility']) ? $payload['visibility'] : '')),
        'protective_hold'     => trim((string) (isset($payload['protective_hold']) ? $payload['protective_hold'] : '')),
        'withdrawal_status'   => trim((string) (isset($payload['withdrawal_status']) ? $payload['withdrawal_status'] : '')),
        'updated_at'          => trim((string) (isset($payload['updated_at']) ? $payload['updated_at'] : '')),
    );
    $lines = array();

    foreach ($canon as $key => $value) {
        $lines[] = $key . '=' . $value;
    }

    return hash('sha256', implode("\n", $lines));
}

/**
 * Whether a posted confirmation matches the exact current publication payload.
 *
 * @param string               $posted  Posted token.
 * @param array<string, mixed> $payload Current payload.
 * @return bool
 */
function noelclark_v1_mail_room_publication_confirm_matches($posted, $payload) {
    $posted = strtolower(trim((string) $posted));

    if (!preg_match('/^[a-f0-9]{64}$/', $posted)) {
        return false;
    }

    return hash_equals(noelclark_v1_mail_room_publication_confirm_fingerprint($payload), $posted);
}
