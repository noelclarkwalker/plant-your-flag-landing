<?php
/**
 * NoelClark V1 theme bootstrap.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

require get_template_directory() . '/inc/enqueue.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/ps-journey.php';
require get_template_directory() . '/inc/ps-highlights.php';
require get_template_directory() . '/inc/ps-pull-quotes.php';
require get_template_directory() . '/inc/ps-icon-strip.php';
require get_template_directory() . '/inc/contact/validation.php';
require get_template_directory() . '/inc/contact/mail.php';
require get_template_directory() . '/inc/contact/handler.php';
require get_template_directory() . '/inc/mail-room/schema.php';
require get_template_directory() . '/inc/mail-room/capabilities.php';
require get_template_directory() . '/inc/mail-room/install.php';
require get_template_directory() . '/inc/mail-room/ids.php';
require get_template_directory() . '/inc/mail-room/publish.php';
require get_template_directory() . '/inc/mail-room/presentation.php';
require get_template_directory() . '/inc/mail-room/commercial-publication.php';
require get_template_directory() . '/inc/mail-room/validation.php';
require get_template_directory() . '/inc/mail-room/idempotency.php';
require get_template_directory() . '/inc/mail-room/association.php';
require get_template_directory() . '/inc/mail-room/submit.php';
require get_template_directory() . '/inc/mail-room/public-feed.php';
require get_template_directory() . '/inc/mail-room/notify.php';
require get_template_directory() . '/inc/mail-room/questionnaire.php';
require get_template_directory() . '/inc/mail-room/rest-submit.php';
require get_template_directory() . '/inc/mail-room/rest-questionnaire.php';
require get_template_directory() . '/inc/mail-room/terms-display.php';
require get_template_directory() . '/inc/mail-room/window-scenes.php';
require get_template_directory() . '/inc/social/reactions.php';
// Schema 5 helpers + private revision storage (no auto-migration; SCHEMA_VERSION stays 4).
require get_template_directory() . '/inc/mail-room/publication-revisions.php';
require get_template_directory() . '/inc/mail-room/schema-v5-pending.php';
require get_template_directory() . '/inc/mail-room/editorial-safeguards.php';
// Owner-facing status presentation (Unread/Read/Published/…); storage states unchanged.
require get_template_directory() . '/inc/mail-room/owner-status.php';
// Publication store writers + Phase 2A prepare must load on REST accept, not only wp-admin.
require get_template_directory() . '/inc/mail-room/admin-publish.php';
require get_template_directory() . '/inc/mail-room/publication-prepare.php';
// Private themes: feature-scoped schema defs + helpers. Install is NOT auto-run.
require get_template_directory() . '/inc/mail-room/schema-themes-pending.php';
require get_template_directory() . '/inc/mail-room/themes.php';

if (is_admin()) {
    require get_template_directory() . '/inc/mail-room/admin-read.php';
    require get_template_directory() . '/inc/mail-room/admin-inbox.php';
    require get_template_directory() . '/inc/mail-room/admin-themes.php';
}

/**
 * Bebas Neue, DM Sans, Newsreader, Geist, and Geist Mono for the private Mail Room admin only.
 *
 * @param string $hook_suffix Current admin screen hook.
 * @return void
 */
function noelclark_v1_mail_room_admin_enqueue_fonts($hook_suffix) {
    if (!defined('NOELCLARK_V1_MAIL_ROOM_ADMIN_PAGE_SLUG') || $hook_suffix !== 'toplevel_page_' . NOELCLARK_V1_MAIL_ROOM_ADMIN_PAGE_SLUG) {
        return;
    }

    if (!function_exists('noelclark_v1_mail_room_admin_can_read') || !noelclark_v1_mail_room_admin_can_read()) {
        return;
    }

    wp_enqueue_style(
        'noelclark-v1-mail-room-admin-fonts',
        'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500;700&family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&display=swap',
        array(),
        null
    );
}
add_action('admin_enqueue_scripts', 'noelclark_v1_mail_room_admin_enqueue_fonts', 5);

/**
 * Theme setup.
 */
function noelclark_v1_setup() {
    add_theme_support('title-tag');
}
add_action('after_setup_theme', 'noelclark_v1_setup');

/**
 * Preserve approved Contact body class on the Contact template.
 *
 * @param string[] $classes Body classes.
 * @return string[] Body classes.
 */
function noelclark_v1_body_classes($classes) {
    /* First paint: homepage chrome is available without JS (no delayed reveal). */
    if (function_exists('noelclark_v1_is_front_page_experience') && noelclark_v1_is_front_page_experience()) {
        $classes[] = 'nav-visible';

        $replay = isset($_GET['replay']) && (string) wp_unslash($_GET['replay']) === '1';
        if ($replay) {
            /* Interim ?replay=1 access to the former Flag → social → manifesto sequence. */
            $classes[] = 'presentation-active';
        } else {
            /* Default public entrance: Two Doors homepage without storage/JS unlock. */
            $classes[] = 'homepage-entered';
        }
    }

    if (noelclark_v1_is_contact_page()) {
        $classes[] = 'contact-page';
    }

    if (noelclark_v1_is_john_clark_page()) {
        $classes[] = 'jc-page';
    }

    if (noelclark_v1_is_about_page()) {
        $classes[] = 'about-page';
    }

    if (noelclark_v1_is_return_to_nature_page()) {
        $classes[] = 'rtn-page';
    }

    if (noelclark_v1_is_ps_page() || noelclark_v1_is_ps_work_page()) {
        $classes[] = 'ps-page';
    }

    if (noelclark_v1_is_ps_work_page()) {
        $classes[] = 'ps-work-page';
    }

    if (
        is_page_template('page-ps-returning-to-the-open-journal.php') ||
        is_page_template('page-ps-writing-essay.php')
    ) {
        $classes[] = 'ps-writing-page';
    }

    if (
        function_exists('noelclark_v1_ps_highlights_public_ui_enabled')
        && !noelclark_v1_ps_highlights_public_ui_enabled()
    ) {
        $classes[] = 'ps-highlights-public-off';
    }

    return $classes;
}
add_filter('body_class', 'noelclark_v1_body_classes');

/**
 * Public Home URL — clean root (Two Doors homepage).
 *
 * Existing /#home-doors links remain compatible; ordinary Home nav prefers /.
 *
 * @return string
 */
function noelclark_v1_home_doors_url() {
    return home_url('/');
}

/**
 * Interim URL that restarts the former Flag → social → manifesto sequence.
 *
 * Temporary preservation access only — not permanent public navigation.
 *
 * @return string
 */
function noelclark_v1_presentation_replay_url() {
    return home_url('/?replay=1');
}

/**
 * Current nav slug for interior header chrome.
 *
 * @return string
 */
function noelclark_v1_current_nav_slug() {
    $current = get_query_var('noelclark_nav_current', '');

    if ($current !== '') {
        return (string) $current;
    }

    if (is_page('contact')) {
        return 'contact';
    }

    return '';
}

/**
 * Render one interior nav link or current-page span.
 *
 * @param string $slug  Nav item slug.
 * @param string $label Visible label.
 * @param string $path  Site path (e.g. /mail-room/).
 */
function noelclark_v1_render_nav_item($slug, $label, $path) {
    if (noelclark_v1_current_nav_slug() === $slug) {
        printf(
            '<span class="site-header__link" aria-current="page">%s</span>',
            esc_html($label)
        );
        return;
    }

    $href = $slug === 'home' ? noelclark_v1_home_doors_url() : home_url($path);

    printf(
        '<a class="site-header__link" href="%s">%s</a>',
        esc_url($href),
        esc_html($label)
    );
}
