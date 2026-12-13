<?php
/**
 * Offline SEO / social metadata checks (no WordPress bootstrap / no MySQL).
 *
 * Distinguishes static/contract verification from authenticated WP runtime smoke.
 * Usage: php tests/seo/run-offline-checks.php
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$fail = 0;

function assert_true(bool $cond, string $label): void {
    global $fail;
    if ($cond) {
        echo "PASS  {$label}\n";
    } else {
        echo "FAIL  {$label}\n";
        $fail++;
    }
}

echo "=== Offline vs runtime boundary ===\n";
echo "These checks are OFFLINE (syntax, static, pure helpers with stubs).\n";
echo "They do NOT prove WordPress/MySQL/Jetpack runtime behavior.\n\n";

echo "=== PHP syntax ===\n";
$files = array(
    $root . '/inc/seo.php',
    $root . '/inc/enqueue.php',
    $root . '/functions.php',
);
foreach ($files as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    assert_true($code === 0, 'php -l ' . str_replace($root . '/', '', $file));
}

echo "\n=== Bootstrap stubs ===\n";
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

$GLOBALS['nc_seo_filters'] = array();
$GLOBALS['nc_seo_actions'] = array();
$GLOBALS['nc_options'] = array('blog_public' => '0');
$GLOBALS['nc_home'] = 'https://nc-v1-seo-fixture.wpenginepowered.com';
$GLOBALS['nc_template_uri'] = 'https://nc-v1-seo-fixture.wpenginepowered.com/wp-content/themes/noelclark-v1';
$GLOBALS['nc_query'] = array(
    'is_front_page' => false,
    'is_page_contact' => false,
    'is_page_mail_room' => false,
    'is_page_ps' => false,
    'is_ps_work' => false,
    'is_about' => false,
    'is_john' => false,
    'is_rtn' => false,
    'is_singular' => false,
    'is_admin' => false,
    'title' => '',
    'excerpt' => '',
    'permalink' => '',
    'template' => '',
    'slug' => '',
    'has_thumbnail' => false,
    'get' => array(),
);

function add_filter($hook, $cb, $priority = 10, $accepted = 1) {
    $GLOBALS['nc_seo_filters'][$hook][] = $cb;
}
function add_action($hook, $cb, $priority = 10, $accepted = 1) {
    $GLOBALS['nc_seo_actions'][$hook][] = array('cb' => $cb, 'priority' => $priority);
}
function remove_action($hook, $cb, $priority = 10) {
    if (empty($GLOBALS['nc_seo_actions'][$hook])) {
        return;
    }
    $GLOBALS['nc_seo_actions'][$hook] = array_values(array_filter(
        $GLOBALS['nc_seo_actions'][$hook],
        static function ($row) use ($cb, $priority) {
            return !($row['cb'] === $cb && (int) $row['priority'] === (int) $priority);
        }
    ));
}
function apply_nc_filters($hook, $value) {
    if (empty($GLOBALS['nc_seo_filters'][$hook])) {
        return $value;
    }
    foreach ($GLOBALS['nc_seo_filters'][$hook] as $cb) {
        $value = $cb($value);
    }
    return $value;
}
function get_option($key, $default = false) {
    return array_key_exists($key, $GLOBALS['nc_options']) ? $GLOBALS['nc_options'][$key] : $default;
}
function home_url($path = '/') {
    return rtrim($GLOBALS['nc_home'], '/') . '/' . ltrim((string) $path, '/');
}
function get_template_directory_uri() {
    return $GLOBALS['nc_template_uri'];
}
function trailingslashit($s) {
    return rtrim((string) $s, '/') . '/';
}
function is_admin() {
    return !empty($GLOBALS['nc_query']['is_admin']);
}
function is_front_page() {
    return !empty($GLOBALS['nc_query']['is_front_page']);
}
function is_page($slug = '') {
    if ($slug === 'contact') {
        return !empty($GLOBALS['nc_query']['is_page_contact']);
    }
    if ($slug === 'mail-room') {
        return !empty($GLOBALS['nc_query']['is_page_mail_room']);
    }
    if ($slug === 'ps') {
        return !empty($GLOBALS['nc_query']['is_page_ps']);
    }
    if ($slug === 'about') {
        return !empty($GLOBALS['nc_query']['is_about']);
    }
    if ($slug === 'john-clark') {
        return !empty($GLOBALS['nc_query']['is_john']);
    }
    if ($slug === 'return-to-nature') {
        return !empty($GLOBALS['nc_query']['is_rtn']);
    }
    return false;
}
function is_page_template($tpl = '') {
    $t = (string) $GLOBALS['nc_query']['template'];
    if ($tpl === '') {
        return $t !== '';
    }
    return $t === $tpl;
}
function get_page_template_slug() {
    return (string) $GLOBALS['nc_query']['template'];
}
function is_singular() {
    return !empty($GLOBALS['nc_query']['is_singular']);
}
function get_the_title() {
    return (string) $GLOBALS['nc_query']['title'];
}
function get_the_excerpt() {
    return (string) $GLOBALS['nc_query']['excerpt'];
}
function get_permalink() {
    return (string) $GLOBALS['nc_query']['permalink'];
}
function get_queried_object_id() {
    return 1;
}
function get_post_field($field, $id = 0) {
    if ($field === 'post_name') {
        return (string) $GLOBALS['nc_query']['slug'];
    }
    return '';
}
function has_post_thumbnail() {
    return !empty($GLOBALS['nc_query']['has_thumbnail']);
}
function get_post_thumbnail_id() {
    return 0;
}
function wp_get_attachment_image_src($id, $size = 'full') {
    return false;
}
function get_post_meta($id, $key, $single = false) {
    return '';
}
function wp_strip_all_tags($s) {
    return trim(strip_tags((string) $s));
}
function esc_attr($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function esc_url($s) {
    return (string) $s;
}
function sanitize_key($s) {
    return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $s) ?? '');
}
function wp_unslash($s) {
    return is_string($s) ? stripslashes($s) : $s;
}
function wp_parse_url($url, $component = -1) {
    $parts = parse_url((string) $url);
    if ($component === -1) {
        return $parts;
    }
    $map = array(
        PHP_URL_SCHEME => 'scheme',
        PHP_URL_HOST => 'host',
        PHP_URL_PATH => 'path',
        PHP_URL_QUERY => 'query',
    );
    $key = $map[$component] ?? null;
    return ($key && isset($parts[$key])) ? $parts[$key] : null;
}
function wp_json_encode($data, $flags = 0) {
    return json_encode($data, $flags);
}
function add_query_arg($args = array()) {
    return '';
}

// Minimal page detectors used by seo.php (normally in enqueue.php).
function noelclark_v1_is_front_page_experience() {
    return is_front_page();
}
function noelclark_v1_is_contact_page() {
    return is_page('contact') || is_page_template('page-contact.php');
}
function noelclark_v1_is_mail_room_page() {
    return is_page('mail-room') || is_page_template('page-mail-room.php');
}
function noelclark_v1_is_return_to_nature_page() {
    return is_page('return-to-nature') || is_page_template('page-return-to-nature.php');
}
function noelclark_v1_is_john_clark_page() {
    return is_page('john-clark') || is_page_template('page-john-clark.php');
}
function noelclark_v1_is_about_page() {
    return is_page('about') || is_page_template('page-about.php');
}
function noelclark_v1_is_ps_page() {
    return is_page('ps') || is_page_template('page-ps.php');
}
function noelclark_v1_is_ps_work_page() {
    $template = get_page_template_slug();
    return is_string($template) && strpos($template, 'page-ps-') === 0;
}
function noelclark_v1_ps_journey_catalog() {
    $uri = get_template_directory_uri();
    return array(
        array(
            'id' => 'ps-work-magenta-bloom',
            'slug' => 'magenta-bloom',
            'medium' => 'art',
            'access' => 'public',
            'title' => 'Magenta Bloom',
            'summary' => '',
            'sub' => '',
            'template' => 'page-ps-magenta-bloom.php',
            'image' => $uri . '/assets/images/flower-compound.JPG',
        ),
        array(
            'id' => 'ps-work-lavender-nostalgia',
            'slug' => 'lavender-nostalgia',
            'medium' => 'art',
            'access' => 'members',
            'title' => 'Lavender Nostalgia',
            'summary' => '',
            'sub' => '',
            'template' => '',
            'image' => $uri . '/assets/images/lavender-nostalgia.JPG',
            'href' => '',
        ),
        array(
            'id' => 'ps-work-returning-open-journal',
            'slug' => 'returning-to-the-open-journal',
            'medium' => 'writing',
            'access' => 'public',
            'title' => 'Returning to the Open Journal',
            'summary' => 'I stopped blogging a few years ago.',
            'sub' => '',
            'template' => 'page-ps-returning-to-the-open-journal.php',
            'image' => $uri . '/assets/images/lavender-on-keyboard.PNG',
        ),
    );
}

require $root . '/inc/seo.php';

assert_true(function_exists('noelclark_v1_seo_resolve_context'), 'seo resolve_context exists');
assert_true(function_exists('noelclark_v1_seo_wp_head'), 'seo wp_head emitter exists');
assert_true(
    isset($GLOBALS['nc_seo_filters']['jetpack_enable_open_graph']),
    'Jetpack Open Graph disabled via filter (coexistence; plugin not removed)'
);
assert_true(
    noelclark_v1_seo_disable_jetpack_open_graph() === false,
    'jetpack_enable_open_graph callback returns false'
);

echo "\n=== Destination coverage ===\n";

function nc_reset_query(array $over = array()): void {
    $GLOBALS['nc_query'] = array_merge(array(
        'is_front_page' => false,
        'is_page_contact' => false,
        'is_page_mail_room' => false,
        'is_page_ps' => false,
        'is_ps_work' => false,
        'is_about' => false,
        'is_john' => false,
        'is_rtn' => false,
        'is_singular' => false,
        'is_admin' => false,
        'title' => '',
        'excerpt' => '',
        'permalink' => '',
        'template' => '',
        'slug' => '',
        'has_thumbnail' => false,
        'get' => array(),
    ), $over);
    $_GET = $GLOBALS['nc_query']['get'];
}

nc_reset_query(array('is_front_page' => true));
$home = noelclark_v1_seo_resolve_context();
assert_true($home['key'] === 'home', 'home context key');
assert_true($home['title'] === 'NoelClark.com', 'home document title is NoelClark.com');
assert_true($home['site'] === '', 'home site part empty to avoid duplicated site name');
assert_true(
    $home['description'] === 'A living investigation of being human through curiosity, correspondence and creative work by Noèl Clark.',
    'home uses owner-approved description exactly'
);
assert_true($home['description_status'] === 'owner_approved_2026-12-12', 'home description marked owner-approved');
assert_true(strpos($home['image']['url'], 'homepage-hero-paint.png') !== false, 'home prefers public hero image');
assert_true($home['robots_extra'] === '', 'ordinary home has no extra robots');

nc_reset_query(array('is_front_page' => true, 'get' => array('replay' => '1')));
$home_replay = noelclark_v1_seo_resolve_context();
assert_true($home_replay['key'] === 'home', 'replay remains home context');
assert_true($home_replay['canonical'] === home_url('/'), 'replay keeps root canonical');
assert_true($home_replay['robots_extra'] === 'noindex, follow', 'replay is non-indexable alternate');
assert_true(
    $home_replay['description'] === $home['description'],
    'replay preserves homepage description'
);

nc_reset_query(array('is_page_mail_room' => true, 'template' => 'page-mail-room.php'));
$mr = noelclark_v1_seo_resolve_context();
assert_true($mr['key'] === 'mail-room', 'mail-room context');
assert_true(
    $mr['description'] === 'Explore correspondence from the past and present. Discover the experiences, thoughts and observations that connect us across lives and time.',
    'mail-room uses owner-approved description exactly'
);
assert_true($mr['canonical'] === home_url('/mail-room/'), 'mail-room canonical is landing');
assert_true($mr['mail_room_letter_query'] === false, 'mail-room without letter query');

nc_reset_query(array(
    'is_page_mail_room' => true,
    'template' => 'page-mail-room.php',
    'get' => array('letter' => 'deadbeefdeadbeefdeadbeefdeadbeef'),
));
$mr_letter = noelclark_v1_seo_resolve_context();
assert_true($mr_letter['mail_room_letter_query'] === true, 'mail-room letter query detected');
assert_true($mr_letter['canonical'] === home_url('/mail-room/'), 'letter query canonical stays landing');
assert_true($mr_letter['robots_extra'] === 'noindex, follow', 'letter query gets noindex follow');
assert_true(
    strpos($mr_letter['description'], 'deadbeef') === false,
    'letter slug does not enter description'
);

nc_reset_query(array('is_page_ps' => true, 'template' => 'page-ps.php'));
$ps = noelclark_v1_seo_resolve_context();
assert_true($ps['key'] === 'ps', 'ps index context');
assert_true(
    $ps['description'] === 'The writing, music and art of Noèl Clark, connected by curiosity and the experiences of being human.',
    'ps uses owner-approved description exactly'
);
assert_true($ps['canonical'] === home_url('/ps/'), 'ps index canonical is /ps/');

nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'writing'),
));
$writing = noelclark_v1_seo_resolve_context();
assert_true($writing['key'] === 'ps-medium-writing', 'writing medium context');
assert_true($writing['title'] === 'Writing', 'writing medium title');
assert_true(
    $writing['description'] === 'Essays, letters and reflections by Noèl Clark.',
    'writing medium uses owner-approved description exactly'
);
assert_true($writing['canonical'] === home_url('/ps/'), 'writing medium canonical is main P.S. URL');
assert_true(
    $writing['og_url'] === home_url('/ps/?medium=writing'),
    'writing medium og_url is stable medium query URL'
);
assert_true($writing['sitemap'] === false, 'writing medium excluded from sitemap');

nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'music'),
));
$music = noelclark_v1_seo_resolve_context();
assert_true($music['key'] === 'ps-medium-music', 'music medium context');
assert_true($music['description'] === 'Original music by Noèl Clark.', 'music medium description exact');
assert_true($music['canonical'] === home_url('/ps/'), 'music medium canonical is main P.S. URL');
assert_true(
    $music['og_url'] === home_url('/ps/?medium=music'),
    'music medium og_url is stable medium query URL'
);
assert_true($music['sitemap'] === false, 'music medium excluded from sitemap');

nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'art'),
));
$art_medium = noelclark_v1_seo_resolve_context();
assert_true($art_medium['key'] === 'ps-medium-art', 'art medium context');
assert_true(
    $art_medium['description'] === 'Visual art, photography and film by Noèl Clark.',
    'art medium description exact'
);
assert_true($art_medium['canonical'] === home_url('/ps/'), 'art medium canonical is main P.S. URL');
assert_true(
    $art_medium['og_url'] === home_url('/ps/?medium=art'),
    'art medium og_url is stable medium query URL'
);
assert_true($art_medium['sitemap'] === false, 'art medium excluded from sitemap');
assert_true(
    $writing['description'] !== $music['description']
    && $music['description'] !== $art_medium['description'],
    'medium query URLs keep distinct social descriptions'
);

// Invalid / arbitrary query params must not become Open Graph identities.
nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'poetry'),
));
$invalid_medium = noelclark_v1_seo_resolve_context();
assert_true($invalid_medium['key'] === 'ps', 'invalid medium falls back to P.S. index context');
assert_true($invalid_medium['canonical'] === home_url('/ps/'), 'invalid medium keeps /ps/ canonical');
assert_true($invalid_medium['og_url'] === '', 'invalid medium does not invent medium og_url');

nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('utm_source' => 'newsletter', 'foo' => 'bar'),
));
$tracking_only = noelclark_v1_seo_resolve_context();
assert_true($tracking_only['key'] === 'ps', 'tracking-only query uses P.S. index context');
assert_true($tracking_only['og_url'] === '', 'tracking params alone do not set og_url');

nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'writing', 'utm_source' => 'share', 'fbclid' => 'abc'),
));
$writing_tracked = noelclark_v1_seo_resolve_context();
assert_true($writing_tracked['key'] === 'ps-medium-writing', 'valid medium still resolves with tracking params');
assert_true(
    $writing_tracked['og_url'] === home_url('/ps/?medium=writing'),
    'og_url strips tracking params and keeps only stable medium identity'
);
assert_true(
    strpos($writing_tracked['og_url'], 'utm_') === false && strpos($writing_tracked['og_url'], 'fbclid') === false,
    'og_url excludes tracking parameters'
);

nc_reset_query(array(
    'template' => 'page-ps-returning-to-the-open-journal.php',
    'title' => 'Returning to the Open Journal',
    'slug' => 'returning-to-the-open-journal',
    'permalink' => home_url('/ps/returning-to-the-open-journal/'),
    'is_singular' => true,
));
$work = noelclark_v1_seo_resolve_context();
assert_true($work['is_ps_work'] === true, 'ps work detected');
assert_true($work['description'] === 'I stopped blogging a few years ago.', 'ps work uses public catalog summary');
assert_true(strpos($work['image']['url'], 'lavender-on-keyboard') !== false, 'ps work uses public catalog image');
assert_true($work['sitemap'] === true, 'public creative-work page remains sitemap-eligible');
assert_true(
    strpos((string) $work['canonical'], 'returning-to-the-open-journal') !== false,
    'public creative-work keeps independent canonical'
);

nc_reset_query(array(
    'template' => 'page-ps-magenta-bloom.php',
    'title' => 'Magenta Bloom',
    'slug' => 'magenta-bloom',
    'permalink' => home_url('/ps/magenta-bloom/'),
    'is_singular' => true,
));
$art = noelclark_v1_seo_resolve_context();
assert_true(strpos($art['image']['url'], 'flower-compound') !== false, 'art work image from catalog');

nc_reset_query(array('is_about' => true, 'template' => 'page-about.php', 'permalink' => home_url('/about/')));
$about = noelclark_v1_seo_resolve_context();
assert_true($about['title'] === 'About Noèl Clark', 'about preserves person name in title');
assert_true(
    $about['description'] === 'Multidisciplinary artist and creator of NoelClark.com, exploring the human experience through correspondence, writing, music and art.',
    'about uses owner-approved description exactly'
);

nc_reset_query(array('is_page_contact' => true, 'template' => 'page-contact.php'));
$contact = noelclark_v1_seo_resolve_context();
assert_true(
    $contact['description'] === 'General inquiries for Noèl Clark and NoelClark.com — press, collaborations, speaking, rights, and website questions.',
    'contact preserves previously approved description exactly'
);
assert_true($contact['description_status'] === 'owner_approved_existing', 'contact description marked approved');

nc_reset_query(array('is_john' => true, 'template' => 'page-john-clark.php'));
$john = noelclark_v1_seo_resolve_context();
assert_true(
    $john['description'] === 'John Clark — journalist, educator, father, and one of the smartest people Noèl Clark has ever known.',
    'john clark preserves previously approved description exactly'
);
assert_true($john['description_status'] === 'owner_approved_existing', 'john clark description marked approved');

nc_reset_query(array('is_rtn' => true, 'template' => 'page-return-to-nature.php'));
$rtn = noelclark_v1_seo_resolve_context();
assert_true(
    $rtn['description'] === 'Return to Nature by Noèl Clark — a journey through traumatic loss and chronic illness, and the empowering magic of nature.',
    'rtn preserves previously approved description exactly'
);
assert_true($rtn['description_status'] === 'owner_approved_existing', 'rtn description marked approved');
assert_true(strpos($rtn['image']['url'], 'rtn-cover-image.png') !== false, 'rtn uses cover image');

echo "\n=== Title tagline contamination ===\n";
nc_reset_query(array('is_front_page' => true));
$parts = noelclark_v1_seo_document_title_parts(array(
    'title' => 'Old Title',
    'tagline' => 'Your SUPER-powered WP Engine Site',
    'site' => 'Noel Clark',
));
assert_true(!isset($parts['tagline']), 'tagline stripped from document_title_parts');
assert_true($parts['title'] === 'NoelClark.com', 'front title becomes NoelClark.com');
assert_true($parts['site'] === '', 'front site part cleared to avoid Title – Site duplication');

echo "\n=== Nonproduction indexing protection ===\n";
$GLOBALS['nc_options']['blog_public'] = '1';
assert_true(noelclark_v1_seo_is_nonproduction_host() === true, 'dev host treated as nonproduction');
assert_true(noelclark_v1_seo_should_discourage_indexing() === true, 'nonproduction discourages indexing even if blog_public=1');
assert_true(noelclark_v1_seo_sitemaps_enabled(true) === false, 'sitemaps forced off on nonproduction');

$GLOBALS['nc_home'] = 'https://noelclark.com';
$GLOBALS['nc_options']['blog_public'] = '0';
assert_true(noelclark_v1_seo_is_nonproduction_host() === false, 'noelclark.com is production host');
assert_true(noelclark_v1_seo_should_discourage_indexing() === true, 'blog_public=0 still discourages on production host');
$GLOBALS['nc_options']['blog_public'] = '1';
assert_true(noelclark_v1_seo_should_discourage_indexing() === false, 'production + blog_public=1 allows indexing path');
// Restore dev home for remaining tests.
$GLOBALS['nc_home'] = 'https://nc-v1-seo-fixture.wpenginepowered.com';
$GLOBALS['nc_options']['blog_public'] = '0';

echo "\n=== Homepage canonical emission ===\n";
nc_reset_query(array('is_front_page' => true));
$home_now = noelclark_v1_seo_resolve_context();
assert_true($home_now['canonical'] === home_url('/'), 'home canonical uses environment home_url()');
assert_true(
    $home_now['canonical'] === $GLOBALS['nc_home'] . '/',
    'home canonical derives from current environment home, not a hard-coded production URL'
);
ob_start();
noelclark_v1_seo_print_home_canonical();
$home_canon_tag = ob_get_clean();
assert_true(substr_count($home_canon_tag, 'rel="canonical"') === 1, 'homepage emits exactly one canonical link tag');
assert_true(
    strpos($home_canon_tag, 'href="' . home_url('/') . '"') !== false,
    'homepage canonical href is environment home URL'
);
nc_reset_query(array('is_page_ps' => true, 'template' => 'page-ps.php'));
ob_start();
noelclark_v1_seo_print_home_canonical();
$non_home_canon = ob_get_clean();
assert_true($non_home_canon === '', 'homepage canonical helper silent off front page');
assert_true(
    isset($GLOBALS['nc_seo_actions']['wp']),
    'registers wp hook to suppress core rel_canonical on home only'
);

echo "\n=== Structured data shape ===\n";
nc_reset_query(array('is_front_page' => true));
ob_start();
noelclark_v1_seo_wp_head();
noelclark_v1_seo_print_home_canonical();
$head = ob_get_clean();
assert_true(strpos($head, 'og:title') !== false, 'emits og:title');
assert_true(strpos($head, 'twitter:card') !== false, 'emits twitter:card');
assert_true(substr_count($head, 'name="description"') === 1, 'single meta description');
assert_true(substr_count($head, 'property="og:title"') === 1, 'single og:title');
assert_true(substr_count($head, 'rel="canonical"') === 1, 'single homepage canonical when theme emits');
assert_true(strpos($head, 'application/ld+json') !== false, 'emits JSON-LD');
assert_true(strpos($head, '"@type":"Person"') !== false || strpos($head, '"@type":"Person"') !== false || strpos($head, 'Person') !== false, 'JSON-LD includes Person');
assert_true(strpos($head, 'WebSite') !== false, 'JSON-LD includes WebSite');
assert_true(strpos($head, 'Organization') === false, 'JSON-LD does not invent Organization');
assert_true(strpos($head, 'Noèl Clark') !== false || strpos($head, 'No\u00e8l Clark') !== false || strpos($head, 'Noel Clark') !== false, 'Person name present');
assert_true(strpos($head, 'SUPER-powered') === false, 'WP Engine tagline absent from head');

echo "\n=== Medium og:url vs canonical separation in head ===\n";
nc_reset_query(array(
    'is_page_ps' => true,
    'template' => 'page-ps.php',
    'get' => array('medium' => 'music', 'utm_campaign' => 'x'),
));
ob_start();
noelclark_v1_seo_wp_head();
$music_head = ob_get_clean();
assert_true(
    strpos($music_head, 'property="og:url" content="' . home_url('/ps/?medium=music') . '"') !== false,
    'music head og:url is stable medium URL'
);
assert_true(
    strpos($music_head, 'Original music by Noèl Clark.') !== false,
    'music head preserves approved description'
);
assert_true(strpos($music_head, 'utm_campaign') === false, 'music head omits tracking params from og tags');
// JSON-LD WebPage url should remain search canonical /ps/
assert_true(
    strpos($music_head, '"url":"' . home_url('/ps/') . '"') !== false
        || strpos($music_head, '"url":"' . rtrim(home_url('/ps/'), '/') . '"') !== false
        || preg_match('#"url"\s*:\s*"' . preg_quote(home_url('/ps/'), '#') . '"#', $music_head) === 1,
    'music JSON-LD WebPage url stays search canonical /ps/'
);

echo "\n=== Privacy denylist ===\n";
$privacy_needles = array(
    'private_note',
    'theme_ref',
    'questionnaire',
    'mr_ref',
    'display_name',
    'association_token',
    'commercial_authorization',
    'Documented authorization',
);
foreach ($privacy_needles as $needle) {
    assert_true(strpos($head, $needle) === false, "home head lacks private needle: {$needle}");
}

$seo_src = file_get_contents($root . '/inc/seo.php');
assert_true($seo_src !== false, 'seo.php readable');
assert_true(
    !preg_match('/noelclark_v1_mail_room_publication_index_instructions\s*\(/', (string) $seo_src),
    'does not blindly call letter noindex helper'
);
assert_true(strpos((string) $seo_src, 'publication_index_instructions') !== false, 'documents letter noindex helper policy');
$policy = noelclark_v1_seo_mail_room_letter_noindex_policy();
assert_true($policy['wired'] === false, 'letter noindex helper remains unwired');

echo "\n=== Image safety + fallback ===\n";
assert_true(noelclark_v1_seo_is_safe_public_image_url('https://example.com/a.jpg') === true, 'https image allowed');
assert_true(noelclark_v1_seo_is_safe_public_image_url('data:image/png;base64,abc') === false, 'data URI rejected');
assert_true(noelclark_v1_seo_is_safe_public_image_url('https://example.com/private/secret.jpg') === false, 'private path rejected');
$fallback = noelclark_v1_seo_default_share_image();
assert_true(strpos($fallback['url'], 'nc-monogram-final-color.png') !== false, 'default share image is approved monogram');

echo "\n=== Members-only / protected metadata boundaries ===\n";
$post = new class {
    public $post_name = 'lavender-nostalgia';
};
// WP_Post check uses instanceof — stub won't match; call filter logic via catalog directly.
$members = null;
foreach (noelclark_v1_ps_journey_catalog() as $item) {
    if ($item['slug'] === 'lavender-nostalgia') {
        $members = $item;
    }
}
assert_true(is_array($members) && $members['access'] === 'members', 'fixture members work present');
assert_true(($members['href'] ?? null) === '', 'members work has empty href');

// When a members catalog entry is the current P.S. work page, SEO must noindex and leave sitemap.
nc_reset_query(array(
    'template' => 'page-ps-lavender-nostalgia.php',
    'title' => 'Lavender Nostalgia',
    'slug' => 'lavender-nostalgia',
    'permalink' => home_url('/ps/lavender-nostalgia/'),
    'is_singular' => true,
));
// Catalog entry has empty template; match by slug via get_post_field stub.
$members_ctx = noelclark_v1_seo_resolve_context();
assert_true($members_ctx['is_ps_work'] === true, 'members catalog slug resolves as ps work');
assert_true($members_ctx['sitemap'] === false, 'members work excluded from sitemap');
assert_true($members_ctx['robots_extra'] === 'noindex, follow', 'members work gets noindex follow');
assert_true(
    strpos((string) $members_ctx['description'], 'private') === false,
    'members description does not leak private vocabulary'
);

echo "\n=== Duplicate generator prevention ===\n";
$enqueue = file_get_contents($root . '/inc/enqueue.php');
assert_true(strpos((string) $enqueue, 'noelclark_v1_contact_meta_description') === false, 'enqueue no longer emits contact meta description');
assert_true(strpos((string) $enqueue, 'document_title_parts') === false, 'enqueue no longer registers document_title_parts');
$functions = file_get_contents($root . '/functions.php');
assert_true(strpos((string) $functions, "/inc/seo.php'") !== false || strpos((string) $functions, '/inc/seo.php') !== false, 'functions.php requires seo.php');

echo "\n=== Missing content fallback ===\n";
nc_reset_query(array(
    'is_singular' => true,
    'title' => 'Future Public Piece',
    'excerpt' => '',
    'permalink' => home_url('/future-public-piece/'),
));
$future = noelclark_v1_seo_resolve_context();
assert_true($future['key'] === 'singular', 'future singular uses automatic path');
assert_true($future['description'] !== '', 'automatic description fallback non-empty');
assert_true(strpos($future['image']['url'], 'nc-monogram-final-color.png') !== false, 'automatic image falls back to monogram');

echo "\n=== Summary ===\n";
if ($fail === 0) {
    echo "All offline SEO checks passed (0 failures).\n";
} else {
    echo "SEO offline checks finished with {$fail} failure(s).\n";
}
echo "RUNTIME NOT VERIFIED: authenticated Dev HTML smoke, Jetpack live output, core sitemap XML body,\n";
echo "Production indexing state changes, or social debugger card fetches.\n";
exit($fail > 0 ? 1 : 0);
