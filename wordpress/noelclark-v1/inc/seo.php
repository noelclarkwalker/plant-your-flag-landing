<?php
/**
 * Theme-owned SEO and social-sharing metadata for NoelClark.com V1.
 *
 * Uses WordPress core title-tag, canonical, robots, and XML sitemaps.
 * Emits one curated description + Open Graph/Twitter set per eligible public view.
 * Structured data is Person (Noèl Clark) + WebSite (NoelClark.com) — not Organization.
 *
 * Privacy: Mail Room metadata is page-level only. Letter bodies/byline never enter
 * head tags from private submissions, themes, notes, questionnaire, or contact fields.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Absolute URL for a theme asset under assets/images/.
 *
 * @param string $relative Path under assets/images/.
 * @return string
 */
function noelclark_v1_seo_theme_image_url($relative) {
    return trailingslashit(get_template_directory_uri()) . 'assets/images/' . ltrim($relative, '/');
}

/**
 * Default social-share image (approved NC monogram).
 *
 * Dimensions ~1402×1122 — usable fallback; not a 1.91:1 landscape card.
 *
 * @return array{url: string, width: int, height: int, alt: string}
 */
function noelclark_v1_seo_default_share_image() {
    return array(
        'url'    => noelclark_v1_seo_theme_image_url('nc-monogram-final-color.png'),
        'width'  => 1402,
        'height' => 1122,
        'alt'    => 'Noèl Clark monogram',
    );
}

/**
 * Curated public destination catalog.
 *
 * Title fields preserve approved document-title parts pending separate landing/positioning work.
 * Destination descriptions marked owner_approved_2026-12-12 are owner editorial copy.
 * John Clark, Return to Nature, and Contact retain previously approved descriptions.
 *
 * @return array<string, array<string, mixed>>
 */
function noelclark_v1_seo_destination_catalog() {
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }

    $monogram = noelclark_v1_seo_default_share_image();

    $catalog = array(
        'home' => array(
            /* Root experience is Two Doors; avoid “Title – NoelClark.com” duplication. */
            'title'       => 'NoelClark.com',
            'site'        => '',
            'description' => 'A living investigation of being human through curiosity, correspondence and creative work by Noèl Clark.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('homepage-hero-paint.png'),
                'width'  => 1672,
                'height' => 941,
                'alt'    => 'Painted entrance artwork for NoelClark.com',
            ),
            'sitemap'     => true,
        ),
        'mail-room' => array(
            'title'       => 'The Mail Room',
            'site'        => 'Noel Clark',
            'description' => 'Explore correspondence from the past and present. Discover the experiences, thoughts and observations that connect us across lives and time.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('mail-room-header.png'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'The Mail Room',
            ),
            'sitemap'     => true,
        ),
        'ps' => array(
            'title'       => 'P.S.',
            'site'        => 'Noel Clark',
            'description' => 'The writing, music and art of Noèl Clark, connected by curiosity and the experiences of being human.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('ps-personal-seal.webp'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'Personal Seal, P.S.',
            ),
            'sitemap'     => true,
        ),
        // Medium query URLs keep distinct social titles/descriptions/images, but
        // canonicalize to the main P.S. URL (identical server-rendered body).
        'ps-medium-writing' => array(
            'title'       => 'Writing',
            'site'        => 'P.S. | Noel Clark',
            'description' => 'Essays, letters and reflections by Noèl Clark.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('ps-journal.png'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'P.S. Writing',
            ),
            'sitemap'     => false,
            'canonical_path' => '/ps/',
        ),
        'ps-medium-music' => array(
            'title'       => 'Music',
            'site'        => 'P.S. | Noel Clark',
            'description' => 'Original music by Noèl Clark.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => $monogram,
            'sitemap'     => false,
            'canonical_path' => '/ps/',
        ),
        'ps-medium-art' => array(
            'title'       => 'Art',
            'site'        => 'P.S. | Noel Clark',
            'description' => 'Visual art, photography and film by Noèl Clark.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'website',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('ps-camera-fallback.jpg'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'P.S. Art',
            ),
            'sitemap'     => false,
            'canonical_path' => '/ps/',
        ),
        'about' => array(
            'title'       => 'About Noèl Clark',
            'site'        => 'NoelClark.com',
            'description' => 'Multidisciplinary artist and creator of NoelClark.com, exploring the human experience through correspondence, writing, music and art.',
            'description_status' => 'owner_approved_2026-12-12',
            'og_type'     => 'profile',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('nc-portrait.jpg'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'Portrait of Noèl Clark',
            ),
            'sitemap'     => true,
        ),
        'john-clark' => array(
            'title'       => 'John Clark',
            'site'        => 'NoelClark.com',
            'description' => 'John Clark — journalist, educator, father, and one of the smartest people Noèl Clark has ever known.',
            'description_status' => 'owner_approved_existing',
            'og_type'     => 'profile',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('john-clark-dad.jpg'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'John Clark',
            ),
            'sitemap'     => true,
        ),
        'return-to-nature' => array(
            'title'       => 'Return to Nature',
            'site'        => 'Noel Clark',
            'description' => 'Return to Nature by Noèl Clark — a journey through traumatic loss and chronic illness, and the empowering magic of nature.',
            'description_status' => 'owner_approved_existing',
            'og_type'     => 'book',
            'image'       => array(
                'url'    => noelclark_v1_seo_theme_image_url('return-to-nature/rtn-cover-image.png'),
                'width'  => 0,
                'height' => 0,
                'alt'    => 'Return to Nature cover',
            ),
            'sitemap'     => true,
        ),
        'contact' => array(
            'title'       => 'Contact',
            'site'        => 'NoelClark.com',
            'description' => 'General inquiries for Noèl Clark and NoelClark.com — press, collaborations, speaking, rights, and website questions.',
            'description_status' => 'owner_approved_existing',
            'og_type'     => 'website',
            'image'       => $monogram,
            'sitemap'     => true,
        ),
    );

    return $catalog;
}

/**
 * Whether the current host should stay non-indexable regardless of blog_public.
 *
 * Production indexing activation remains a separate launch authorization.
 *
 * @return bool
 */
function noelclark_v1_seo_is_nonproduction_host() {
    $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return true;
    }

    $host = strtolower($host);
    if ($host === 'noelclark.com' || $host === 'www.noelclark.com') {
        return false;
    }

    // WP Engine Development / Staging hostnames and local workspaces.
    if (strpos($host, 'wpenginepowered.com') !== false
        || strpos($host, 'wpengine.com') !== false
        || strpos($host, 'localhost') !== false
        || strpos($host, '.local') !== false
    ) {
        return true;
    }

    return false;
}

/**
 * Whether search engines should be discouraged on this request.
 *
 * @return bool
 */
function noelclark_v1_seo_should_discourage_indexing() {
    if ((string) get_option('blog_public') === '0') {
        return true;
    }

    return noelclark_v1_seo_is_nonproduction_host();
}

/**
 * Active P.S. medium query (writing|music|art) when on the P.S. index.
 *
 * Hash-only medium filters are not visible to the server and cannot receive
 * distinct metadata.
 *
 * @return string
 */
function noelclark_v1_seo_ps_medium_query() {
    if (!function_exists('noelclark_v1_is_ps_page') || !noelclark_v1_is_ps_page()) {
        return '';
    }

    $medium = isset($_GET['medium']) ? sanitize_key(wp_unslash((string) $_GET['medium'])) : '';
    if ($medium === 'writing' || $medium === 'music' || $medium === 'art') {
        return $medium;
    }

    return '';
}

/**
 * Resolve the current public SEO context.
 *
 * @return array{
 *   key: string,
 *   title: string,
 *   site: string,
 *   description: string,
 *   description_status: string,
 *   og_type: string,
 *   image: array{url: string, width: int, height: int, alt: string},
 *   canonical: string,
 *   og_url: string,
 *   sitemap: bool,
 *   is_ps_work: bool,
 *   mail_room_letter_query: bool,
 *   robots_extra: string
 * }
 */
function noelclark_v1_seo_resolve_context() {
    $catalog = noelclark_v1_seo_destination_catalog();
    $default_image = noelclark_v1_seo_default_share_image();
    $context = array(
        'key'                   => 'fallback',
        'title'                 => '',
        'site'                  => 'NoelClark.com',
        'description'           => 'NoelClark.com — the public home of Noèl Clark’s writing, art, music, and Mail Room.',
        'description_status'    => 'proposed_for_owner_review',
        'og_type'               => 'website',
        'image'                 => $default_image,
        'canonical'             => '',
        // When empty, emitters use canonical for og:url (search/social share the same URL).
        'og_url'                => '',
        'sitemap'               => false,
        'is_ps_work'            => false,
        'mail_room_letter_query'=> false,
        'robots_extra'          => '',
    );

    $apply = function ($key) use (&$context, $catalog) {
        if (!isset($catalog[$key])) {
            return;
        }
        $row = $catalog[$key];
        $context['key'] = $key;
        $context['title'] = (string) $row['title'];
        $context['site'] = (string) $row['site'];
        $context['description'] = (string) $row['description'];
        $context['description_status'] = (string) $row['description_status'];
        $context['og_type'] = (string) $row['og_type'];
        $context['image'] = is_array($row['image']) ? $row['image'] : noelclark_v1_seo_default_share_image();
        $context['sitemap'] = !empty($row['sitemap']);
        if (!empty($row['canonical_path'])) {
            $context['canonical'] = home_url($row['canonical_path']);
        }
    };

    if (function_exists('noelclark_v1_is_front_page_experience') && noelclark_v1_is_front_page_experience()) {
        $apply('home');
        $context['canonical'] = home_url('/');
        /* Interim ?replay=1 is a non-indexable alternate of the same root URL. */
        if (isset($_GET['replay']) && (string) wp_unslash($_GET['replay']) === '1') {
            $context['robots_extra'] = 'noindex, follow';
        }
        return $context;
    }

    if (function_exists('noelclark_v1_is_mail_room_page') && noelclark_v1_is_mail_room_page()) {
        $apply('mail-room');
        $context['canonical'] = home_url('/mail-room/');
        // Deep links use ?letter= for the approved reading experience. They are
        // not separate documents; keep canonical on the Mail Room landing and
        // discourage indexing of the query URL without treating robots as ACL.
        if (isset($_GET['letter']) && is_string($_GET['letter']) && $_GET['letter'] !== '') {
            $context['mail_room_letter_query'] = true;
            $context['robots_extra'] = 'noindex, follow';
        }
        return $context;
    }

    if (function_exists('noelclark_v1_is_ps_work_page') && noelclark_v1_is_ps_work_page()) {
        $context['is_ps_work'] = true;
        $context['key'] = 'ps-work';
        $context['title'] = wp_strip_all_tags(get_the_title());
        $context['site'] = 'P.S. | Noel Clark';
        $context['og_type'] = 'article';
        $context['sitemap'] = true;
        $context['canonical'] = get_permalink() ?: '';

        $work = noelclark_v1_seo_ps_work_from_current_page();
        if (is_array($work)) {
            $summary = isset($work['summary']) ? trim((string) $work['summary']) : '';
            $sub = isset($work['sub']) ? trim((string) $work['sub']) : '';
            $medium = isset($work['medium']) ? (string) $work['medium'] : '';
            if ($summary !== '') {
                $context['description'] = $summary;
                $context['description_status'] = 'derived_from_public_ps_catalog';
            } elseif ($sub !== '') {
                $context['description'] = $context['title'] . ' — ' . $sub . ' in Personal Seal, P.S.';
                $context['description_status'] = 'derived_from_public_ps_catalog';
            } else {
                $label = $medium !== '' ? ucfirst($medium) : 'Work';
                $context['description'] = $context['title'] . ' — ' . $label . ' in Personal Seal, P.S. by Noèl Clark.';
                $context['description_status'] = 'proposed_for_owner_review';
            }

            $image_url = isset($work['image']) ? trim((string) $work['image']) : '';
            if ($image_url !== '' && noelclark_v1_seo_is_safe_public_image_url($image_url)) {
                $context['image'] = array(
                    'url'    => $image_url,
                    'width'  => 0,
                    'height' => 0,
                    'alt'    => $context['title'],
                );
            }
        } else {
            $excerpt = get_the_excerpt();
            if (is_string($excerpt) && trim(wp_strip_all_tags($excerpt)) !== '') {
                $context['description'] = trim(wp_strip_all_tags($excerpt));
                $context['description_status'] = 'derived_from_public_page_excerpt';
            } else {
                $context['description'] = $context['title'] . ' — Personal Seal, P.S. by Noèl Clark.';
                $context['description_status'] = 'proposed_for_owner_review';
            }
            $featured = noelclark_v1_seo_featured_image();
            if ($featured !== null) {
                $context['image'] = $featured;
            }
        }

        // Members-only catalog entries must not become public SEO targets.
        if (is_array($work) && isset($work['access']) && $work['access'] === 'members') {
            $context['sitemap'] = false;
            $context['robots_extra'] = 'noindex, follow';
        }

        return $context;
    }

    if (function_exists('noelclark_v1_is_ps_page') && noelclark_v1_is_ps_page()) {
        $medium = noelclark_v1_seo_ps_medium_query();
        if ($medium !== '') {
            $apply('ps-medium-' . $medium);
            // Search canonical stays /ps/ (via catalog canonical_path). Open Graph identity
            // uses the stable medium query URL only — never arbitrary/tracking params.
            $context['og_url'] = home_url('/ps/?medium=' . rawurlencode($medium));
            return $context;
        }
        $apply('ps');
        $context['canonical'] = home_url('/ps/');
        return $context;
    }

    if (function_exists('noelclark_v1_is_about_page') && noelclark_v1_is_about_page()) {
        $apply('about');
        $context['canonical'] = get_permalink() ?: home_url('/about/');
        return $context;
    }

    if (function_exists('noelclark_v1_is_john_clark_page') && noelclark_v1_is_john_clark_page()) {
        $apply('john-clark');
        $context['canonical'] = get_permalink() ?: home_url('/john-clark/');
        return $context;
    }

    if (function_exists('noelclark_v1_is_return_to_nature_page') && noelclark_v1_is_return_to_nature_page()) {
        $apply('return-to-nature');
        $context['canonical'] = get_permalink() ?: home_url('/return-to-nature/');
        return $context;
    }

    if (function_exists('noelclark_v1_is_contact_page') && noelclark_v1_is_contact_page()) {
        $apply('contact');
        $context['canonical'] = get_permalink() ?: home_url('/contact/');
        return $context;
    }

    // Automatic future public singular pages (no routine owner SEO fields).
    if (is_singular() && !is_admin()) {
        $context['key'] = 'singular';
        $context['title'] = wp_strip_all_tags(get_the_title());
        $context['site'] = 'NoelClark.com';
        $context['canonical'] = get_permalink() ?: '';
        $context['sitemap'] = true;
        $excerpt = get_the_excerpt();
        if (is_string($excerpt) && trim(wp_strip_all_tags($excerpt)) !== '') {
            $context['description'] = noelclark_v1_seo_truncate(trim(wp_strip_all_tags($excerpt)), 160);
            $context['description_status'] = 'derived_from_public_page_excerpt';
        } else {
            $context['description'] = noelclark_v1_seo_truncate(
                $context['title'] . ' — on NoelClark.com by Noèl Clark.',
                160
            );
            $context['description_status'] = 'automatic_fallback';
        }
        $featured = noelclark_v1_seo_featured_image();
        if ($featured !== null) {
            $context['image'] = $featured;
        }
    }

    return $context;
}

/**
 * Match the current P.S. work page to the public journey catalog entry.
 *
 * @return array<string, mixed>|null
 */
function noelclark_v1_seo_ps_work_from_current_page() {
    if (!function_exists('noelclark_v1_ps_journey_catalog')) {
        return null;
    }

    $template = get_page_template_slug();
    $slug = get_post_field('post_name', get_queried_object_id());
    foreach (noelclark_v1_ps_journey_catalog() as $item) {
        if (!is_array($item)) {
            continue;
        }
        if ($template && isset($item['template']) && $item['template'] === $template) {
            return $item;
        }
        if (is_string($slug) && isset($item['slug']) && $item['slug'] === $slug) {
            return $item;
        }
    }

    return null;
}

/**
 * Featured image for the current singular, if publicly available.
 *
 * @return array{url: string, width: int, height: int, alt: string}|null
 */
function noelclark_v1_seo_featured_image() {
    if (!has_post_thumbnail()) {
        return null;
    }

    $id = (int) get_post_thumbnail_id();
    if ($id <= 0) {
        return null;
    }

    $src = wp_get_attachment_image_src($id, 'full');
    if (!is_array($src) || empty($src[0])) {
        return null;
    }

    $url = (string) $src[0];
    if (!noelclark_v1_seo_is_safe_public_image_url($url)) {
        return null;
    }

    $alt = trim((string) get_post_meta($id, '_wp_attachment_image_alt', true));
    if ($alt === '') {
        $alt = wp_strip_all_tags(get_the_title());
    }

    return array(
        'url'    => $url,
        'width'  => isset($src[1]) ? (int) $src[1] : 0,
        'height' => isset($src[2]) ? (int) $src[2] : 0,
        'alt'    => $alt,
    );
}

/**
 * Allow only http(s) public image URLs. Reject data: and obvious private paths.
 *
 * @param string $url Candidate image URL.
 * @return bool
 */
function noelclark_v1_seo_is_safe_public_image_url($url) {
    if (!is_string($url) || $url === '') {
        return false;
    }

    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }

    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return false;
    }

    $path = isset($parts['path']) ? strtolower((string) $parts['path']) : '';
    $denied = array('/private/', '/uploads/wc-logs/', 'questionnaire', 'mail-room/private');
    foreach ($denied as $needle) {
        if ($needle !== '' && strpos($path, $needle) !== false) {
            return false;
        }
    }

    return true;
}

/**
 * Truncate plain text for meta descriptions.
 *
 * @param string $text Plain text.
 * @param int    $max  Max length.
 * @return string
 */
function noelclark_v1_seo_truncate($text, $max = 160) {
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $max - 1)) . '…';
    }

    if (strlen($text) <= $max) {
        return $text;
    }

    return rtrim(substr($text, 0, $max - 1)) . '…';
}

/**
 * Escape attribute text for head tags.
 *
 * @param string $text Raw text.
 * @return string
 */
function noelclark_v1_seo_esc_attr_text($text) {
    return esc_attr(noelclark_v1_seo_truncate(wp_strip_all_tags($text), 300));
}

/**
 * Strip WP Engine / site-tagline contamination from document titles.
 *
 * @param array<string, string> $parts Title parts.
 * @return array<string, string>
 */
function noelclark_v1_seo_document_title_parts($parts) {
    // Always drop tagline so “Your SUPER-powered WP Engine Site” cannot appear.
    unset($parts['tagline']);

    $context = noelclark_v1_seo_resolve_context();
    if ($context['title'] !== '') {
        $parts['title'] = $context['title'];
    }
    // Apply site for resolved destinations even when empty (e.g. root NoelClark.com
    // must not become “NoelClark.com – Noel Clark”).
    if ($context['key'] !== 'fallback') {
        $parts['site'] = $context['site'];
    }

    return $parts;
}
add_filter('document_title_parts', 'noelclark_v1_seo_document_title_parts', 20);

/**
 * Prefer theme canonical when we computed one (Mail Room letter query → landing).
 *
 * @param string $canonical Existing canonical URL.
 * @return string
 */
function noelclark_v1_seo_filter_canonical($url) {
    $context = noelclark_v1_seo_resolve_context();
    if (!empty($context['canonical'])) {
        return $context['canonical'];
    }

    return $url;
}
add_filter('get_canonical_url', 'noelclark_v1_seo_filter_canonical', 20, 1);

/**
 * On the homepage experience, prevent WordPress core rel_canonical from also
 * printing so the theme can emit exactly one front-page canonical link.
 *
 * Core rel_canonical remains active on all other views.
 *
 * @return void
 */
function noelclark_v1_seo_suppress_core_canonical_on_home() {
    if (!function_exists('noelclark_v1_is_front_page_experience') || !noelclark_v1_is_front_page_experience()) {
        return;
    }

    remove_action('wp_head', 'rel_canonical');
}
add_action('wp', 'noelclark_v1_seo_suppress_core_canonical_on_home', 20);

/**
 * Emit exactly one explicit homepage canonical using the environment home_url().
 *
 * WordPress core often skips rel_canonical on the front page; when it does emit
 * (static front page / singular), the companion suppressor above avoids duplicates.
 *
 * @return void
 */
function noelclark_v1_seo_print_home_canonical() {
    if (is_admin()) {
        return;
    }
    if (!function_exists('noelclark_v1_is_front_page_experience') || !noelclark_v1_is_front_page_experience()) {
        return;
    }

    $context = noelclark_v1_seo_resolve_context();
    $canonical = !empty($context['canonical']) ? (string) $context['canonical'] : home_url('/');
    echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
}
add_action('wp_head', 'noelclark_v1_seo_print_home_canonical', 1);

/**
 * Force nonproduction / discouraged indexing into wp_robots.
 *
 * @param array<string, bool|string> $robots Robots directives.
 * @return array<string, bool|string>
 */
function noelclark_v1_seo_wp_robots($robots) {
    if (noelclark_v1_seo_should_discourage_indexing()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
        return $robots;
    }

    $context = noelclark_v1_seo_resolve_context();
    if ($context['robots_extra'] !== '') {
        // Mail Room ?letter= and members stubs: noindex, keep follow.
        $robots['noindex'] = true;
        unset($robots['nofollow']);
    }

    return $robots;
}
add_filter('wp_robots', 'noelclark_v1_seo_wp_robots', 20);

/**
 * Disable Jetpack Open Graph when the theme emits its own cards (coexistence).
 *
 * Does not deactivate Jetpack or Site Kit. Analytics and unrelated modules stay intact.
 *
 * @return bool
 */
function noelclark_v1_seo_disable_jetpack_open_graph() {
    return false;
}
add_filter('jetpack_enable_open_graph', 'noelclark_v1_seo_disable_jetpack_open_graph', 99);

/**
 * Emit description, Open Graph, Twitter card, and JSON-LD once.
 *
 * @return void
 */
function noelclark_v1_seo_wp_head() {
    if (is_admin()) {
        return;
    }

    $context = noelclark_v1_seo_resolve_context();
    $description = noelclark_v1_seo_truncate($context['description'], 160);
    $title = trim($context['title']);
    $site = trim($context['site']);
    $full_title = $title;
    if ($site !== '' && $title !== '') {
        $full_title = $title . ' – ' . $site;
    } elseif ($site !== '') {
        $full_title = $site;
    }

    $canonical = $context['canonical'];
    if ($canonical === '' && function_exists('wp_get_canonical_url')) {
        $canonical = (string) wp_get_canonical_url();
    }
    if ($canonical === '') {
        $canonical = home_url(add_query_arg(array()));
    }

    // Open Graph identity may differ from search canonical (P.S. medium query URLs).
    $og_url = !empty($context['og_url']) ? (string) $context['og_url'] : $canonical;

    $image = is_array($context['image']) ? $context['image'] : noelclark_v1_seo_default_share_image();
    if (empty($image['url']) || !noelclark_v1_seo_is_safe_public_image_url((string) $image['url'])) {
        $image = noelclark_v1_seo_default_share_image();
    }

    echo '<meta name="description" content="' . noelclark_v1_seo_esc_attr_text($description) . '">' . "\n";

    echo '<meta property="og:locale" content="en_US">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr((string) $context['og_type']) . '">' . "\n";
    echo '<meta property="og:site_name" content="NoelClark.com">' . "\n";
    echo '<meta property="og:title" content="' . noelclark_v1_seo_esc_attr_text($full_title) . '">' . "\n";
    echo '<meta property="og:description" content="' . noelclark_v1_seo_esc_attr_text($description) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($og_url) . '">' . "\n";
    echo '<meta property="og:image" content="' . esc_url((string) $image['url']) . '">' . "\n";
    if (!empty($image['width'])) {
        echo '<meta property="og:image:width" content="' . esc_attr((string) (int) $image['width']) . '">' . "\n";
    }
    if (!empty($image['height'])) {
        echo '<meta property="og:image:height" content="' . esc_attr((string) (int) $image['height']) . '">' . "\n";
    }
    if (!empty($image['alt'])) {
        echo '<meta property="og:image:alt" content="' . noelclark_v1_seo_esc_attr_text((string) $image['alt']) . '">' . "\n";
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . noelclark_v1_seo_esc_attr_text($full_title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . noelclark_v1_seo_esc_attr_text($description) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url((string) $image['url']) . '">' . "\n";

    noelclark_v1_seo_print_json_ld($context, $canonical, $description, $image);
}
add_action('wp_head', 'noelclark_v1_seo_wp_head', 1);

/**
 * Person + WebSite JSON-LD. Not Organization.
 *
 * @param array<string, mixed> $context Resolved context.
 * @param string               $canonical Canonical URL.
 * @param string               $description Description text.
 * @param array<string, mixed> $image Image descriptor.
 * @return void
 */
function noelclark_v1_seo_print_json_ld($context, $canonical, $description, $image) {
    $person_id = home_url('/#person-noel-clark');
    $website_id = home_url('/#website');

    $graph = array(
        array(
            '@type'       => 'Person',
            '@id'         => $person_id,
            'name'        => 'Noèl Clark',
            'url'         => home_url('/about/'),
            'description' => 'Writer, artist, and creator behind NoelClark.com.',
            'image'       => noelclark_v1_seo_theme_image_url('nc-portrait.jpg'),
        ),
        array(
            '@type'     => 'WebSite',
            '@id'       => $website_id,
            'name'      => 'NoelClark.com',
            'url'       => home_url('/'),
            'publisher' => array('@id' => $person_id),
            'author'    => array('@id' => $person_id),
            'inLanguage'=> 'en-US',
        ),
    );

    // Page-level CreativeWork / WebPage for the current destination.
    $page = array(
        '@type'       => 'WebPage',
        '@id'         => $canonical . '#webpage',
        'url'         => $canonical,
        'name'        => isset($context['title']) ? (string) $context['title'] : '',
        'description' => $description,
        'isPartOf'    => array('@id' => $website_id),
        'author'      => array('@id' => $person_id),
        'inLanguage'  => 'en-US',
    );
    if (!empty($image['url'])) {
        $page['primaryImageOfPage'] = array(
            '@type' => 'ImageObject',
            'url'   => (string) $image['url'],
        );
    }

    if (!empty($context['is_ps_work'])) {
        $page['@type'] = array('WebPage', 'CreativeWork');
    }
    if (isset($context['key']) && $context['key'] === 'return-to-nature') {
        $page['@type'] = array('WebPage', 'Book');
        $page['author'] = array('@id' => $person_id);
    }
    if (isset($context['key']) && $context['key'] === 'about') {
        $page['@type'] = array('WebPage', 'ProfilePage');
        $page['mainEntity'] = array('@id' => $person_id);
    }

    $graph[] = $page;

    $payload = array(
        '@context' => 'https://schema.org',
        '@graph'   => $graph,
    );

    echo '<script type="application/ld+json">'
        . wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . '</script>' . "\n";
}

/**
 * Exclude non-public / members P.S. stubs from core sitemaps when enabled.
 *
 * Core disables sitemaps entirely when blog_public=0; this is an extra guard.
 *
 * @param array<string, mixed> $args Query args.
 * @return array<string, mixed>
 */
function noelclark_v1_seo_sitemap_posts_query_args($args) {
    if (!is_array($args)) {
        $args = array();
    }

    // Never advertise private Mail Room admin or draft-like surfaces via post type extras.
    $args['post_status'] = 'publish';

    return $args;
}
add_filter('wp_sitemaps_posts_query_args', 'noelclark_v1_seo_sitemap_posts_query_args', 20, 1);

/**
 * Drop members-only P.S. catalog pages from sitemap entries when detectable.
 *
 * @param array<string, mixed> $entry Sitemap entry.
 * @param WP_Post              $post  Post object.
 * @return array<string, mixed>|false
 */
function noelclark_v1_seo_sitemap_posts_entry($entry, $post) {
    if (!($post instanceof WP_Post)) {
        return $entry;
    }

    if (!function_exists('noelclark_v1_ps_journey_catalog')) {
        return $entry;
    }

    $slug = $post->post_name;
    foreach (noelclark_v1_ps_journey_catalog() as $item) {
        if (!is_array($item) || !isset($item['slug']) || $item['slug'] !== $slug) {
            continue;
        }
        if (isset($item['access']) && $item['access'] === 'members') {
            return false;
        }
        if (isset($item['href']) && ($item['href'] === '' || $item['href'] === null) && empty($item['template'])) {
            return false;
        }
    }

    return $entry;
}
add_filter('wp_sitemaps_posts_entry', 'noelclark_v1_seo_sitemap_posts_entry', 20, 2);

/**
 * Keep core sitemaps disabled on nonproduction hosts even if blog_public is flipped by mistake.
 *
 * @param bool $provider_enabled Whether a provider is enabled.
 * @return bool
 */
function noelclark_v1_seo_sitemaps_enabled($enabled) {
    if (noelclark_v1_seo_should_discourage_indexing()) {
        return false;
    }

    return $enabled;
}
add_filter('wp_sitemaps_enabled', 'noelclark_v1_seo_sitemaps_enabled', 20);

/**
 * Intended purpose note for the unwired Mail Room letter noindex helper.
 *
 * The publish.php helper publication_index_instructions documents a dedicated
 * public letter page that would send robots meta + X-Robots-Tag noindex while
 * leaving robots.txt open so crawlers can read the directive. The live
 * architecture does not use per-letter pages — only /mail-room/?letter={slug}
 * deep links into the existing reading experience. This module therefore does
 * not invoke that helper. Instead, letter query URLs canonicalize to /mail-room/
 * and receive noindex via wp_robots. Publication eligibility remains the access
 * control.
 *
 * @return array{wired: bool, reason: string}
 */
function noelclark_v1_seo_mail_room_letter_noindex_policy() {
    return array(
        'wired'  => false,
        'reason' => 'Helper targets a dedicated letter page that does not exist; query-string deep links use canonical + wp_robots noindex instead.',
    );
}
