<?php
/**
 * P.S. Supplemental Links — icon strip (Option B).
 *
 * Page post meta + owner metabox + shared PHP renderer.
 * Independent from highlights, pull quotes, visitor notes, and Mail Room.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Meta key storing the supplemental links array. */
define('NOELCLARK_V1_PS_ICON_STRIP_META', '_ps_icon_strip_links');

/**
 * Category definitions (fixed icons + labels).
 *
 * @return array<string, array{label:string, verb:string, file:string}>
 */
function noelclark_v1_ps_icon_strip_categories() {
    return array(
        'photos' => array(
            'label' => 'Photographs',
            'verb'  => 'View related photographs',
            'file'  => 'photos.svg',
        ),
        'video'  => array(
            'label' => 'Video',
            'verb'  => 'Watch related video',
            'file'  => 'video.svg',
        ),
        'text'   => array(
            'label' => 'Document',
            'verb'  => 'Read related document',
            'file'  => 'text.svg',
        ),
        'audio'  => array(
            'label' => 'Audio',
            'verb'  => 'Listen to related audio',
            'file'  => 'audio.svg',
        ),
    );
}

/**
 * Page templates that may show the Writing icon strip in v1.
 *
 * @return string[]
 */
function noelclark_v1_ps_icon_strip_writing_templates() {
    return array(
        'page-ps-writing-essay.php',
        'page-ps-returning-to-the-open-journal.php',
        'page-ps-the-invisible-thread.php',
    );
}

/**
 * Whether a page (or current query) is an eligible Writing essay.
 *
 * @param int|null $post_id Optional page ID.
 * @return bool
 */
function noelclark_v1_ps_icon_strip_is_writing_essay($post_id = null) {
    $templates = noelclark_v1_ps_icon_strip_writing_templates();

    if ($post_id) {
        return in_array(get_page_template_slug((int) $post_id), $templates, true);
    }

    foreach ($templates as $template) {
        if (is_page_template($template)) {
            return true;
        }
    }

    return false;
}

/**
 * Empty links structure.
 *
 * @return array<string, array{title:string, url:string}>
 */
function noelclark_v1_ps_icon_strip_empty_links() {
    $out = array();
    foreach (array_keys(noelclark_v1_ps_icon_strip_categories()) as $key) {
        $out[ $key ] = array(
            'title' => '',
            'url'   => '',
        );
    }
    return $out;
}

/**
 * Sanitize a single destination URL. Rejects unsafe schemes.
 *
 * @param string $raw Raw URL.
 * @return string Sanitized URL or empty string.
 */
function noelclark_v1_ps_icon_strip_sanitize_url($raw) {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return '';
    }

    $candidate = esc_url_raw($raw);
    if ($candidate === '') {
        return '';
    }

    $parts = wp_parse_url($candidate);
    if (!is_array($parts) || empty($parts['scheme'])) {
        return '';
    }

    $scheme = strtolower((string) $parts['scheme']);
    if (!in_array($scheme, array('http', 'https'), true)) {
        return '';
    }

    return $candidate;
}

/**
 * Sanitize stored / submitted links array.
 *
 * @param mixed $input Raw input.
 * @return array<string, array{title:string, url:string}>
 */
function noelclark_v1_ps_icon_strip_sanitize_links($input) {
    $clean = noelclark_v1_ps_icon_strip_empty_links();
    if (!is_array($input)) {
        return $clean;
    }

    foreach (array_keys($clean) as $key) {
        if (!isset($input[ $key ]) || !is_array($input[ $key ])) {
            continue;
        }
        $title = isset($input[ $key ]['title']) ? sanitize_text_field((string) $input[ $key ]['title']) : '';
        $url   = isset($input[ $key ]['url']) ? noelclark_v1_ps_icon_strip_sanitize_url((string) $input[ $key ]['url']) : '';
        $clean[ $key ] = array(
            'title' => $title,
            'url'   => $url,
        );
    }

    return $clean;
}

/**
 * Read links for a page.
 *
 * @param int $post_id Page ID.
 * @return array<string, array{title:string, url:string}>
 */
function noelclark_v1_ps_icon_strip_get_links($post_id) {
    $raw = get_post_meta((int) $post_id, NOELCLARK_V1_PS_ICON_STRIP_META, true);
    return noelclark_v1_ps_icon_strip_sanitize_links($raw);
}

/**
 * Valid items ready to render (known category + non-empty URL).
 * Title may be empty; a safe fallback is applied at render time.
 *
 * @param array<string, array{title:string, url:string}> $links Links map.
 * @return array<int, array{type:string, title:string, url:string, label:string, verb:string, file:string}>
 */
function noelclark_v1_ps_icon_strip_valid_items($links) {
    $cats  = noelclark_v1_ps_icon_strip_categories();
    $items = array();

    foreach ($cats as $type => $meta) {
        if (empty($links[ $type ]['url'])) {
            continue;
        }
        $title = isset($links[ $type ]['title']) ? trim((string) $links[ $type ]['title']) : '';
        if ($title === '') {
            $title = $meta['label'];
        }
        $items[] = array(
            'type'  => $type,
            'title' => $title,
            'url'   => (string) $links[ $type ]['url'],
            'label' => $meta['label'],
            'verb'  => $meta['verb'],
            'file'  => $meta['file'],
        );
    }

    return $items;
}

/**
 * Whether a URL is external relative to this WordPress site.
 * Compares hosts (and ports) using home_url(), so Development
 * hostnames are treated as internal on Development.
 *
 * @param string $url Absolute URL.
 * @return bool
 */
function noelclark_v1_ps_icon_strip_is_external_url($url) {
    $home  = wp_parse_url(home_url('/'));
    $dest  = wp_parse_url($url);
    if (!is_array($home) || !is_array($dest)) {
        return true;
    }

    $home_host = isset($home['host']) ? strtolower((string) $home['host']) : '';
    $dest_host = isset($dest['host']) ? strtolower((string) $dest['host']) : '';
    if ($home_host === '' || $dest_host === '') {
        return true;
    }

    $home_port = isset($home['port']) ? (string) $home['port'] : '';
    $dest_port = isset($dest['port']) ? (string) $dest['port'] : '';

    return !($home_host === $dest_host && $home_port === $dest_port);
}

/**
 * Accessible name for a link.
 *
 * @param array{verb:string, title:string, url:string} $item Item.
 * @return string
 */
function noelclark_v1_ps_icon_strip_accessible_name($item) {
    $name = $item['verb'] . ': ' . $item['title'];
    if (noelclark_v1_ps_icon_strip_is_external_url($item['url'])) {
        $name .= ' (opens in a new tab)';
    }
    return $name;
}

/**
 * Whether the current page has valid strip items.
 *
 * @param int|null $post_id Optional ID.
 * @return bool
 */
function noelclark_v1_ps_icon_strip_has_items($post_id = null) {
    $id = $post_id ? (int) $post_id : (int) get_queried_object_id();
    if ($id <= 0) {
        return false;
    }
    return count(noelclark_v1_ps_icon_strip_valid_items(noelclark_v1_ps_icon_strip_get_links($id))) > 0;
}

/**
 * Register post meta for Page.
 *
 * @return void
 */
function noelclark_v1_ps_icon_strip_register_meta() {
    register_post_meta(
        'page',
        NOELCLARK_V1_PS_ICON_STRIP_META,
        array(
            'type'              => 'object',
            'single'            => true,
            'show_in_rest'      => false,
            'auth_callback'     => function () {
                return current_user_can('edit_pages');
            },
            'sanitize_callback' => 'noelclark_v1_ps_icon_strip_sanitize_links',
        )
    );
}
add_action('init', 'noelclark_v1_ps_icon_strip_register_meta');

/**
 * Metabox on Pages (shown; fields useful on Writing essays).
 *
 * @return void
 */
function noelclark_v1_ps_icon_strip_add_meta_box() {
    add_meta_box(
        'noelclark_v1_ps_icon_strip',
        'P.S. Supplemental Links',
        'noelclark_v1_ps_icon_strip_render_meta_box',
        'page',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'noelclark_v1_ps_icon_strip_add_meta_box');

/**
 * Owner-facing metabox markup.
 *
 * @param WP_Post $post Page.
 * @return void
 */
function noelclark_v1_ps_icon_strip_render_meta_box($post) {
    wp_nonce_field('noelclark_v1_ps_icon_strip_save', 'noelclark_v1_ps_icon_strip_nonce');
    // Sentinel so save knows this box was present in the request.
    echo '<input type="hidden" name="ps_icon_strip_box" value="1" />';

    $links   = noelclark_v1_ps_icon_strip_get_links((int) $post->ID);
    $cats    = noelclark_v1_ps_icon_strip_categories();
    $is_writing = noelclark_v1_ps_icon_strip_is_writing_essay((int) $post->ID);

    echo '<p>Optional links to related photographs, video, a document, or audio for this Writing essay. Each type can have <strong>one</strong> link. Leave a type blank if you do not need it. If every type is blank, nothing appears on the page.</p>';

    if (!$is_writing) {
        echo '<p><em>These links show on Writing essays only (Writing Essay template or Returning to the Open Journal). They will not appear on Music or Art pages.</em></p>';
    }

    echo '<p><em>One link per type. Extra links are not supported yet.</em></p>';

    echo '<table class="form-table" role="presentation"><tbody>';
    foreach ($cats as $key => $meta) {
        $title = isset($links[ $key ]['title']) ? $links[ $key ]['title'] : '';
        $url   = isset($links[ $key ]['url']) ? $links[ $key ]['url'] : '';
        $title_id = 'ps_strip_' . $key . '_title';
        $url_id   = 'ps_strip_' . $key . '_url';

        echo '<tr>';
        echo '<th scope="row">' . esc_html($meta['label']) . '</th>';
        echo '<td>';
        echo '<p><label for="' . esc_attr($title_id) . '">Title</label><br />';
        echo '<input type="text" class="widefat" name="ps_strip[' . esc_attr($key) . '][title]" id="' . esc_attr($title_id) . '" value="' . esc_attr($title) . '" placeholder="Short name for this link" /></p>';
        echo '<p><label for="' . esc_attr($url_id) . '">Web address (URL)</label><br />';
        echo '<input type="url" class="widefat" name="ps_strip[' . esc_attr($key) . '][url]" id="' . esc_attr($url_id) . '" value="' . esc_attr($url) . '" placeholder="https://" inputmode="url" autocomplete="off" /></p>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

/**
 * Save metabox data with autosave / capability / nonce guards.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function noelclark_v1_ps_icon_strip_save_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }

    if (!isset($_POST['ps_icon_strip_box'])) {
        // Metabox not in this request — do not clear existing data.
        return;
    }

    if (!isset($_POST['noelclark_v1_ps_icon_strip_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['noelclark_v1_ps_icon_strip_nonce'])), 'noelclark_v1_ps_icon_strip_save')
    ) {
        return;
    }

    if (!current_user_can('edit_page', $post_id)) {
        return;
    }

    $raw = array();
    if (isset($_POST['ps_strip']) && is_array($_POST['ps_strip'])) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
        $raw = wp_unslash($_POST['ps_strip']);
    }

    $clean = noelclark_v1_ps_icon_strip_sanitize_links($raw);
    update_post_meta((int) $post_id, NOELCLARK_V1_PS_ICON_STRIP_META, $clean);
}
add_action('save_post_page', 'noelclark_v1_ps_icon_strip_save_meta');

/**
 * Enqueue strip CSS only on Writing essays that have valid links.
 *
 * @return void
 */
function noelclark_v1_ps_icon_strip_enqueue_assets() {
    if (!noelclark_v1_ps_icon_strip_is_writing_essay()) {
        return;
    }
    if (!noelclark_v1_ps_icon_strip_has_items()) {
        return;
    }

    $theme_uri = get_template_directory_uri();
    $deps      = array();
    if (wp_style_is('noelclark-v1-ps-writing', 'registered') || wp_style_is('noelclark-v1-ps-writing', 'enqueued')) {
        $deps[] = 'noelclark-v1-ps-writing';
    }

    wp_enqueue_style(
        'noelclark-v1-ps-icon-strip',
        $theme_uri . '/assets/css/ps-icon-strip.css',
        $deps,
        noelclark_v1_asset_version('assets/css/ps-icon-strip.css')
    );

    wp_enqueue_script(
        'noelclark-v1-ps-icon-strip-js',
        $theme_uri . '/assets/js/ps-icon-strip.js',
        array(),
        noelclark_v1_asset_version('assets/js/ps-icon-strip.js'),
        true
    );
}
add_action('wp_enqueue_scripts', 'noelclark_v1_ps_icon_strip_enqueue_assets', 30);

/**
 * Shared front-end renderer. Echoes markup or nothing.
 *
 * @param int|null $post_id Optional page ID (defaults to current).
 * @return void
 */
function noelclark_v1_ps_icon_strip_render($post_id = null) {
    $id = $post_id ? (int) $post_id : (int) get_the_ID();
    if ($id <= 0) {
        return;
    }

    if (!noelclark_v1_ps_icon_strip_is_writing_essay($id)) {
        return;
    }

    $items = noelclark_v1_ps_icon_strip_valid_items(noelclark_v1_ps_icon_strip_get_links($id));
    if (!$items) {
        return;
    }

    $theme_uri = get_template_directory_uri();
    $count     = count($items);

    echo '<section class="ps-icon-strip" data-ps-icon-strip aria-label="Supplemental materials">';
    echo '<div class="ps-icon-strip__stage">';

    // Top: P.S. then neat shallow arc (starts after brand — never overlaps words).
    echo '<div class="ps-icon-strip__top">';
    echo '<p class="ps-icon-strip__brand">P.S.</p>';
    echo '<div class="ps-icon-strip__rule ps-icon-strip__rule--top" aria-hidden="true">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" focusable="false">';
    echo '<path fill="none" stroke="#000000" stroke-linecap="round" />';
    echo '</svg>';
    echo '</div>';
    echo '</div>';

    echo '<div class="ps-icon-strip__lay" data-count="' . esc_attr((string) $count) . '">';

    foreach ($items as $item) {
        $href     = esc_url($item['url']);
        $external = noelclark_v1_ps_icon_strip_is_external_url($item['url']);
        $label    = noelclark_v1_ps_icon_strip_accessible_name($item);
        $src      = $theme_uri . '/assets/images/ps-icon-strip/' . $item['file'];

        echo '<a class="ps-icon-strip__item" data-type="' . esc_attr($item['type']) . '" href="' . $href . '" aria-label="' . esc_attr($label) . '"';
        if ($external) {
            echo ' target="_blank" rel="noopener noreferrer"';
        }
        echo '>';
        echo '<span class="ps-icon-strip__glyph" aria-hidden="true">';
        echo '<img src="' . esc_url($src) . '" alt="" width="64" height="64" decoding="async" />';
        echo '</span>';
        echo '</a>';
    }

    echo '</div>'; // lay

    // Bottom: inverse neat arc, stops before curiosity phrase (never overlaps words).
    echo '<div class="ps-icon-strip__bottom">';
    echo '<div class="ps-icon-strip__rule ps-icon-strip__rule--bot" aria-hidden="true">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" focusable="false">';
    echo '<path fill="none" stroke="#000000" stroke-linecap="round" />';
    echo '</svg>';
    echo '</div>';
    echo '<p class="ps-icon-strip__curiosity">Follow the curiosity…</p>';
    echo '</div>';

    echo '</div>'; // stage
    echo '</section>';
}
