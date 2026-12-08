<?php
/**
 * P.S. Icon Strip — offline automated checks (Phase B).
 * No WordPress bootstrap. No network. No commits.
 *
 * Covers structural integration + pure validation/render logic via stubs.
 */

$root = dirname(__DIR__, 2);
$fail = 0;
$pass = 0;

function assert_true($cond, $message) {
    global $fail, $pass;
    if ($cond) {
        $pass++;
        echo "PASS  {$message}\n";
        return;
    }
    $fail++;
    echo "FAIL  {$message}\n";
}

function assert_contains($haystack, $needle, $message) {
    assert_true(is_string($haystack) && strpos($haystack, $needle) !== false, $message);
}

function assert_not_contains($haystack, $needle, $message) {
    assert_true(is_string($haystack) && strpos($haystack, $needle) === false, $message);
}

/* ---------- Minimal WordPress stubs ---------- */
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

$GLOBALS['ps_strip_test_meta'] = array();
$GLOBALS['ps_strip_test_home'] = 'https://dev.example.test';
$GLOBALS['ps_strip_test_template'] = 'page-ps-writing-essay.php';
$GLOBALS['ps_strip_enqueued'] = array();
$GLOBALS['ps_strip_styles_registered'] = array('noelclark-v1-ps-writing' => true);

function esc_url($url) {
    $url = trim((string) $url);
    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        return '';
    }
    return str_replace(array(' ', '"', "'"), array('%20', '%22', '%27'), $url);
}
function esc_url_raw($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme'])) {
        return '';
    }
    return $url;
}
function esc_attr($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function sanitize_text_field($t) {
    $t = wp_check_invalid_utf8((string) $t);
    $t = preg_replace('/[\r\n\t]+/', ' ', $t);
    return trim($t);
}
function wp_check_invalid_utf8($s) { return $s; }
function wp_parse_url($url, $component = -1) {
    if ($component === -1) {
        $parts = parse_url($url);
        return is_array($parts) ? $parts : false;
    }
    return parse_url($url, $component);
}
function home_url($path = '/') {
    return rtrim($GLOBALS['ps_strip_test_home'], '/') . '/' . ltrim($path, '/');
}
function get_template_directory_uri() {
    return 'https://dev.example.test/wp-content/themes/noelclark-v1';
}
function get_template_directory() {
    return $GLOBALS['ps_strip_theme_dir'];
}
function get_page_template_slug($post_id = null) {
    return $GLOBALS['ps_strip_test_template'];
}
function is_page_template($t) {
    return $GLOBALS['ps_strip_test_template'] === $t;
}
function get_the_ID() { return 42; }
function get_queried_object_id() { return 42; }
function get_post_meta($post_id, $key, $single = false) {
    $store = $GLOBALS['ps_strip_test_meta'];
    if (!isset($store[ $post_id ][ $key ])) {
        return $single ? '' : array();
    }
    return $store[ $post_id ][ $key ];
}
function update_post_meta($post_id, $key, $value) {
    $GLOBALS['ps_strip_test_meta'][ $post_id ][ $key ] = $value;
    return true;
}
function current_user_can($cap, $id = null) { return true; }
function wp_verify_nonce($n, $a) { return $n === 'good-nonce'; }
function wp_unslash($v) { return $v; }
function sanitize_text_field_nonce($t) { return sanitize_text_field($t); }
function wp_is_post_revision($id) { return false; }
function wp_is_post_autosave($id) { return !empty($GLOBALS['ps_strip_force_autosave']); }
function wp_style_is($h, $list = 'enqueued') {
    return !empty($GLOBALS['ps_strip_styles_registered'][ $h ]);
}
function wp_enqueue_style($handle, $src = '', $deps = array(), $ver = false, $media = 'all') {
    $GLOBALS['ps_strip_enqueued'][ $handle ] = array('src' => $src, 'deps' => $deps, 'ver' => $ver, 'type' => 'style');
}
function wp_enqueue_script($handle, $src = '', $deps = array(), $ver = false, $in_footer = false) {
    $GLOBALS['ps_strip_enqueued'][ $handle ] = array('src' => $src, 'deps' => $deps, 'ver' => $ver, 'type' => 'script', 'in_footer' => $in_footer);
}
function noelclark_v1_asset_version($rel) { return 'test'; }
function add_action($hook, $cb, $prio = 10, $args = 1) { /* no-op for include */ }
function register_post_meta($type, $key, $args) { /* no-op */ }
function add_meta_box() { /* no-op */ }
function selected($a, $b, $echo = true) { return ''; }
function wp_nonce_field() { /* no-op */ }

$GLOBALS['ps_strip_theme_dir'] = $root;

require $root . '/inc/ps-icon-strip.php';

echo "=== Structural files ===\n";
$files = array(
    'inc/ps-icon-strip.php',
    'assets/css/ps-icon-strip.css',
    'assets/js/ps-icon-strip.js',
    'assets/images/ps-icon-strip/photos.svg',
    'assets/images/ps-icon-strip/video.svg',
    'assets/images/ps-icon-strip/text.svg',
    'assets/images/ps-icon-strip/audio.svg',
);
foreach ($files as $rel) {
    assert_true(is_readable($root . '/' . $rel), "readable {$rel}");
}

$functions = file_get_contents($root . '/functions.php');
assert_contains($functions, "inc/ps-icon-strip.php", 'functions.php loads ps-icon-strip.php');

$writing = file_get_contents($root . '/page-ps-writing-essay.php');
assert_contains($writing, 'noelclark_v1_ps_icon_strip_render', 'Writing Essay template calls renderer');
assert_contains($writing, 'ps-writing__nav', 'Writing Essay nav preserved');
$nav_pos = strpos($writing, 'ps-writing__nav');
$render_pos = strpos($writing, 'noelclark_v1_ps_icon_strip_render');
assert_true($render_pos !== false && $nav_pos !== false && $render_pos < $nav_pos, 'strip before Back to Writing nav');

$open = file_get_contents($root . '/page-ps-returning-to-the-open-journal.php');
assert_contains($open, 'noelclark_v1_ps_icon_strip_render', 'Open Journal calls renderer');
$render_oj = strpos($open, 'noelclark_v1_ps_icon_strip_render');
$notes = strpos($open, 'ps-writing__ps');
$nav_oj = strpos($open, 'ps-writing__nav');
assert_true($render_oj < $notes && $notes < $nav_oj, 'Open Journal: strip before visitor notes before nav');
assert_contains($open, 'data-ps-comment-form', 'visitor comment form preserved');
assert_contains($open, 'data-ps-pen-launch', 'highlighter pen preserved');

$thread = file_get_contents($root . '/page-ps-the-invisible-thread.php');
assert_contains($thread, 'noelclark_v1_ps_icon_strip_render', 'Invisible Thread (Writing) calls renderer');
$notation_pos = strpos($thread, 'ps-work__notation');
$render_thread = strpos($thread, 'noelclark_v1_ps_icon_strip_render');
$article_end = strpos($thread, '</article>');
assert_true(
    $notation_pos !== false && $article_end !== false && $render_thread !== false
    && $notation_pos < $article_end && $render_thread > $article_end,
    'Invisible Thread: strip after essay article (including notation)'
);
assert_contains($thread, 'data-thread-ego', 'Invisible Thread EGO composition preserved');
assert_contains($thread, 'VULNERABILITY:', 'Invisible Thread VULNERABILITY reveal preserved');
assert_contains($thread, 'Peace and love.', 'Invisible Thread closing prose preserved');
assert_true(
    substr_count($thread, 'noelclark_v1_ps_icon_strip_render();') === 1,
    'Invisible Thread: exactly one renderer call'
);

$allowlist = noelclark_v1_ps_icon_strip_writing_templates();
assert_true(in_array('page-ps-writing-essay.php', $allowlist, true), 'allowlist includes Writing Essay');
assert_true(in_array('page-ps-returning-to-the-open-journal.php', $allowlist, true), 'allowlist includes Open Journal');
assert_true(in_array('page-ps-the-invisible-thread.php', $allowlist, true), 'allowlist includes Invisible Thread');
assert_true(count($allowlist) === 3, 'allowlist has exactly three Writing templates');

foreach (array('page-ps-magenta-bloom.php', 'page-ps-observing-a-butterfly.php', 'page-ps-hell-its-forever-lit.php') as $other) {
    $src = file_get_contents($root . '/' . $other);
    assert_not_contains($src, 'noelclark_v1_ps_icon_strip_render', "no strip call on non-Writing {$other}");
}

$pull = file_get_contents($root . '/inc/ps-pull-quotes.php');
assert_not_contains($pull, 'ps-icon-strip', 'pull-quotes file untouched by strip include');
$hl = file_get_contents($root . '/inc/ps-highlights.php');
assert_not_contains($hl, 'ps-icon-strip', 'highlights file untouched by strip include');

$css = file_get_contents($root . '/assets/css/ps-icon-strip.css');
assert_contains($css, '.ps-icon-strip', 'CSS uses isolated namespace');
assert_contains($css, 'Hanken Grotesk', 'P.S. typography font family preserved in CSS');
assert_contains($css, '(any-hover: hover)', 'hover gated via any-hover for hybrid trackpads');
assert_contains($css, '(any-pointer: fine)', 'hover gated via any-pointer fine for hybrid trackpads');
assert_not_contains($css, '@media (hover: hover) and (pointer: fine)', 'primary-only hover gate removed (excludes iPad trackpads)');
assert_contains($css, ':focus-visible', 'focus-visible present');
assert_contains($css, 'prefers-reduced-motion', 'reduced motion respected');
assert_contains($css, 'drop-shadow', 'hover glow uses drop-shadow on artwork');
assert_contains($css, 'translateY(-2px) scale(1.07)', 'hover enlarges artwork with subtle lift');
assert_contains($css, ':active .ps-icon-strip__glyph', 'pressed-state feedback targets artwork');
assert_contains($css, 'ps-icon-strip__curiosity', 'curiosity text styled');
assert_contains($css, 'ps-icon-strip__brand', 'brand text styled');
assert_true(
    (bool) preg_match('/\.ps-icon-strip__item:hover\s+\.ps-icon-strip__glyph\s*\{[^}]*transform:/s', $css),
    'hover motion applies to glyph, not hit-box item'
);
assert_not_contains($css, 'ps-highlights', 'CSS does not reference highlights');
assert_not_contains($css, 'ps-pull-quote', 'CSS does not reference pull quotes');
/* Touch targets: hit area ≥ 2.75rem (44px at 16px root); visual size stays separate. */
assert_contains($css, '--ps-strip-icon-hit: 2.75rem', 'base icon hit target is 2.75rem (44px)');
assert_contains($css, 'max(var(--ps-strip-icon-hit), var(--ps-strip-icon-visual))', 'hit box uses max(hit, visual)');
assert_contains($css, '--ps-strip-icon-visual:', 'visible icon size uses separate visual variable');
assert_not_contains($css, '--ps-strip-icon-hit: 2.5rem', 'no sub-44px 2.5rem hit target remains');
assert_true(
    (bool) preg_match('/@media\s*\(\s*max-width:\s*389px\s*\)\s*\{[\s\S]*?--ps-strip-icon-hit:\s*2\.75rem/', $css),
    'max-width 389px media keeps icon hit at 2.75rem'
);

$js = file_get_contents($root . '/assets/js/ps-icon-strip.js');
assert_contains($js, "' Q '", 'JS paints quadratic arcs');
assert_contains($js, 'stroke-width', 'JS sets uniform stroke width');
assert_contains($js, 'rule--top', 'JS targets top rule');
assert_contains($js, 'rule--bot', 'JS targets bottom rule');

$photos = file_get_contents($root . '/assets/images/ps-icon-strip/photos.svg');
$video  = file_get_contents($root . '/assets/images/ps-icon-strip/video.svg');
$text   = file_get_contents($root . '/assets/images/ps-icon-strip/text.svg');
$audio  = file_get_contents($root . '/assets/images/ps-icon-strip/audio.svg');
assert_contains($photos, '#A21EFF', 'photos brand purple');
assert_contains($video, '#FF2D78', 'video brand pink');
assert_contains($text, '#00BFBF', 'document brand cyan');
assert_contains($audio, '#FFEE08', 'audio brand yellow');
assert_contains($photos, '#0A0A0A', 'photos dark outline');
assert_contains($audio, '#0A0A0A', 'audio dark outline');

echo "\n=== A–K logic / render ===\n";

// A: no links
$empty = noelclark_v1_ps_icon_strip_empty_links();
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($empty)) === 0, 'A: no valid items when empty');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $empty;
$GLOBALS['ps_strip_enqueued'] = array();
noelclark_v1_ps_icon_strip_enqueue_assets();
assert_true(empty($GLOBALS['ps_strip_enqueued']), 'A: no CSS enqueued without items');
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_true($out === '', 'A: render outputs nothing');

// B: one valid link
$one = $empty;
$one['photos'] = array('title' => 'Studio stills', 'url' => 'https://dev.example.test/gallery/stills');
$items = noelclark_v1_ps_icon_strip_valid_items($one);
assert_true(count($items) === 1 && $items[0]['type'] === 'photos', 'B: one photos item');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $one;
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'data-type="photos"', 'B: photos icon present');
assert_contains($out, 'Studio stills', 'B: title in accessible name');
assert_contains($out, '/gallery/stills', 'B: destination URL');
assert_not_contains($out, 'data-type="video"', 'B: no video placeholder');
assert_contains($out, 'ps-icon-strip__brand', 'B/Q: HTML P.S. brand');
assert_contains($out, '>P.S.<', 'B/Q: P.S. text present');
assert_true(substr_count($out, '>P.S.<') === 1, 'B/Q: P.S. appears exactly once');
assert_contains($out, 'Follow the curiosity…', 'B/Q: curiosity phrase with ellipsis');
assert_contains($out, 'ps-icon-strip__rule--top', 'B/Q: top neat curve rule');
assert_contains($out, 'ps-icon-strip__rule--bot', 'B/Q: bottom inverse curve rule');
assert_contains($out, 'stroke-linecap="round"', 'B/Q: rounded line caps');
assert_not_contains($out, 'M4 48 H588 V28 H716', 'B/Q: old stepped path removed');

// C: two links
$two = $one;
$two['video'] = array('title' => 'Walk-through', 'url' => 'https://external.example/video');
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($two)) === 2, 'C: two items');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $two;
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'data-type="photos"', 'C: photos');
assert_contains($out, 'data-type="video"', 'C: video');
assert_not_contains($out, 'data-type="text"', 'C: no document placeholder');
assert_contains($out, 'data-count="2"', 'C: count=2');

// D: three
$three = $two;
$three['text'] = array('title' => 'Notes PDF', 'url' => 'https://dev.example.test/notes.pdf');
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($three)) === 3, 'D: three items');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $three;
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'data-count="3"', 'D: count=3');
assert_contains($out, 'data-type="text"', 'D: document icon');

// E: four
$four = $three;
$four['audio'] = array('title' => 'Reference take', 'url' => 'https://external.example/audio');
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($four)) === 4, 'E: four items');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $four;
$GLOBALS['ps_strip_enqueued'] = array();
noelclark_v1_ps_icon_strip_enqueue_assets();
assert_true(isset($GLOBALS['ps_strip_enqueued']['noelclark-v1-ps-icon-strip']), 'E: CSS enqueued when items exist');
assert_true(isset($GLOBALS['ps_strip_enqueued']['noelclark-v1-ps-icon-strip-js']), 'E: curve JS enqueued when items exist');
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'data-count="4"', 'E: count=4');
assert_contains($out, 'data-type="audio"', 'E: audio icon');
assert_contains($out, 'photos.svg', 'E: approved photos asset');
assert_contains($out, 'audio.svg', 'E: approved audio asset');

// F: invalid URL (no scheme junk after sanitize)
$bad = noelclark_v1_ps_icon_strip_sanitize_url('not a url at all ???');
// esc_url_raw may still produce something — require http/https scheme gate
$san = noelclark_v1_ps_icon_strip_sanitize_links(array(
    'photos' => array('title' => 'X', 'url' => 'javascript:alert(1)'),
));
assert_true($san['photos']['url'] === '', 'F/G: javascript: rejected');

// G: unsafe protocol
$san2 = noelclark_v1_ps_icon_strip_sanitize_links(array(
    'video' => array('title' => 'X', 'url' => 'data:text/html,hi'),
));
assert_true($san2['video']['url'] === '', 'G: data: rejected');

// H: missing title → fallback label
$notitle = noelclark_v1_ps_icon_strip_valid_items(array(
    'photos' => array('title' => '', 'url' => 'https://dev.example.test/a'),
    'video' => array('title' => '', 'url' => ''),
    'text' => array('title' => '', 'url' => ''),
    'audio' => array('title' => '', 'url' => ''),
));
assert_true(count($notitle) === 1 && $notitle[0]['title'] === 'Photographs', 'H: missing title uses safe label');

// I: edit URL persists through sanitize round-trip
$edited = $one;
$edited['photos']['url'] = 'https://dev.example.test/gallery/updated';
$round = noelclark_v1_ps_icon_strip_sanitize_links($edited);
assert_true($round['photos']['url'] === 'https://dev.example.test/gallery/updated', 'I: edited URL persists');

// J: remove one URL
$removed = $four;
$removed['audio']['url'] = '';
$removed['audio']['title'] = '';
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($removed)) === 3, 'J: removed audio disappears from valid set');

// K: remove all
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($empty)) === 0, 'K: all removed → empty');

echo "\n=== L–O save / navigation ===\n";

// L: unrelated save (no metabox sentinel) does not clear
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $four;
$_POST = array(); // no ps_icon_strip_box
noelclark_v1_ps_icon_strip_save_meta(42);
$kept = get_post_meta(42, NOELCLARK_V1_PS_ICON_STRIP_META, true);
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($kept)) === 4, 'L: unrelated save preserves links');

// M: autosave does not overwrite
$_POST = array(
    'ps_icon_strip_box' => '1',
    'noelclark_v1_ps_icon_strip_nonce' => 'good-nonce',
    'ps_strip' => array(
        'photos' => array('title' => 'Should not save', 'url' => 'https://dev.example.test/nope'),
        'video' => array('title' => '', 'url' => ''),
        'text' => array('title' => '', 'url' => ''),
        'audio' => array('title' => '', 'url' => ''),
    ),
);
$GLOBALS['ps_strip_force_autosave'] = true;
noelclark_v1_ps_icon_strip_save_meta(42);
$kept2 = get_post_meta(42, NOELCLARK_V1_PS_ICON_STRIP_META, true);
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($kept2)) === 4, 'M: autosave does not clear/overwrite');
$GLOBALS['ps_strip_force_autosave'] = false;

// Real save updates
$_POST['noelclark_v1_ps_icon_strip_nonce'] = 'good-nonce';
$_POST['ps_strip'] = array(
    'photos' => array('title' => 'Only photos', 'url' => 'https://dev.example.test/only'),
    'video' => array('title' => '', 'url' => ''),
    'text' => array('title' => '', 'url' => ''),
    'audio' => array('title' => '', 'url' => ''),
);
noelclark_v1_ps_icon_strip_save_meta(42);
$after = get_post_meta(42, NOELCLARK_V1_PS_ICON_STRIP_META, true);
assert_true(count(noelclark_v1_ps_icon_strip_valid_items($after)) === 1, 'save with sentinel updates to one link');

// Bad nonce rejected
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $four;
$_POST['noelclark_v1_ps_icon_strip_nonce'] = 'bad';
$_POST['ps_strip'] = array('photos' => array('title' => 'Hack', 'url' => 'https://evil.test'));
noelclark_v1_ps_icon_strip_save_meta(42);
assert_true(count(noelclark_v1_ps_icon_strip_valid_items(get_post_meta(42, NOELCLARK_V1_PS_ICON_STRIP_META, true))) === 4, 'bad nonce does not save');

// N: internal same-tab
assert_true(noelclark_v1_ps_icon_strip_is_external_url('https://dev.example.test/page') === false, 'N: same host is internal');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = array(
    'photos' => array('title' => 'Local', 'url' => 'https://dev.example.test/page'),
    'video' => array('title' => '', 'url' => ''),
    'text' => array('title' => '', 'url' => ''),
    'audio' => array('title' => '', 'url' => ''),
);
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_not_contains($out, 'target="_blank"', 'N: internal link has no target=_blank');

// O: external new-tab + rel
assert_true(noelclark_v1_ps_icon_strip_is_external_url('https://other.example/x') === true, 'O: other host is external');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = array(
    'photos' => array('title' => 'Ext', 'url' => 'https://other.example/x'),
    'video' => array('title' => '', 'url' => ''),
    'text' => array('title' => '', 'url' => ''),
    'audio' => array('title' => '', 'url' => ''),
);
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'target="_blank"', 'O: external gets target=_blank');
assert_contains($out, 'rel="noopener noreferrer"', 'O: external gets safe rel');
assert_contains($out, 'opens in a new tab', 'O: accessible name notes new tab');

// Development hostname awareness
$GLOBALS['ps_strip_test_home'] = 'https://noelclarkdev.wpenginepowered.com';
assert_true(noelclark_v1_ps_icon_strip_is_external_url('https://noelclarkdev.wpenginepowered.com/ps/') === false, 'Dev host treated as internal');
assert_true(noelclark_v1_ps_icon_strip_is_external_url('https://noelclark.com/ps/') === true, 'Production host external when home is Dev');
$GLOBALS['ps_strip_test_home'] = 'https://dev.example.test';

echo "\n=== P accessibility / Q fidelity / R–S isolation ===\n";

$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $four;
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'View related photographs:', 'P: photos accessible verb');
assert_contains($out, 'Watch related video:', 'P: video accessible verb');
assert_contains($out, 'Read related document:', 'P: document accessible verb');
assert_contains($out, 'Listen to related audio:', 'P: audio accessible verb');
assert_contains($out, '<a class="ps-icon-strip__item"', 'P: semantic anchors');
assert_contains($out, 'aria-hidden="true"', 'P: decorative rule/glyphs hidden');
assert_contains(file_get_contents($root . '/assets/css/ps-icon-strip.css'), 'pointer-events: none', 'Q: rule pointer-events none');

// Invisible Thread is Writing → render + enqueue when links exist
$GLOBALS['ps_strip_test_template'] = 'page-ps-the-invisible-thread.php';
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $four;
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_contains($out, 'data-ps-icon-strip', 'R: Invisible Thread renders strip when links exist');
$GLOBALS['ps_strip_enqueued'] = array();
noelclark_v1_ps_icon_strip_enqueue_assets();
assert_true(isset($GLOBALS['ps_strip_enqueued']['noelclark-v1-ps-icon-strip']), 'R: Invisible Thread enqueues strip CSS when links exist');
assert_true(isset($GLOBALS['ps_strip_enqueued']['noelclark-v1-ps-icon-strip-js']), 'R: Invisible Thread enqueues strip JS when links exist');
$GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $empty;
$GLOBALS['ps_strip_enqueued'] = array();
noelclark_v1_ps_icon_strip_enqueue_assets();
assert_true(empty($GLOBALS['ps_strip_enqueued']), 'R: Invisible Thread enqueues nothing when links absent');

// Non-writing template → no render
$GLOBALS['ps_strip_test_template'] = 'page-ps-magenta-bloom.php';
ob_start();
noelclark_v1_ps_icon_strip_render(42);
$out = ob_get_clean();
assert_true($out === '', 'R: Magenta (non-Writing) renders nothing');
$GLOBALS['ps_strip_enqueued'] = array();
noelclark_v1_ps_icon_strip_enqueue_assets();
assert_true(empty($GLOBALS['ps_strip_enqueued']), 'R: Magenta does not enqueue strip CSS');
$GLOBALS['ps_strip_test_template'] = 'page-ps-writing-essay.php';

// S: pull-quote / highlighter files unchanged content-wise regarding strip coupling
assert_not_contains(file_get_contents($root . '/inc/ps-pull-quotes.php'), 'Supplemental Links', 'S: pull-quotes unchanged feature text');
assert_not_contains(file_get_contents($root . '/blocks/interactive-pull-quote/editor.js'), 'ps-icon-strip', 'S: pull-quote editor untouched');
assert_not_contains(file_get_contents($root . '/assets/js/ps-highlights.js'), 'ps-icon-strip', 'S: highlights JS untouched');

// Metabox copy communicates one-link limit
$obox = file_get_contents($root . '/inc/ps-icon-strip.php');
assert_contains($obox, 'One link per type', 'owner copy states one-link limit');
assert_contains($obox, 'P.S. Supplemental Links', 'owner-facing section name');
assert_contains($obox, 'DOING_AUTOSAVE', 'autosave guard present');
assert_contains($obox, 'ps_icon_strip_box', 'sentinel prevents silent clear');

echo "\n=== T: all 15 nonempty icon combinations + zero ===\n";
$GLOBALS['ps_strip_test_template'] = 'page-ps-writing-essay.php';
$cat_keys = array('photos', 'video', 'text', 'audio');
$base_empty = array(
    'photos' => array('title' => '', 'url' => ''),
    'video'  => array('title' => '', 'url' => ''),
    'text'   => array('title' => '', 'url' => ''),
    'audio'  => array('title' => '', 'url' => ''),
);
$combo_n = 0;
for ($mask = 0; $mask < 16; $mask++) {
    $links = $base_empty;
    $expected = array();
    foreach ($cat_keys as $i => $key) {
        if ($mask & (1 << $i)) {
            $links[$key] = array(
                'title' => 'Test ' . $key,
                'url'   => 'https://example.com/#' . $key,
            );
            $expected[] = $key;
        }
    }
    $valid = noelclark_v1_ps_icon_strip_valid_items($links);
    assert_true(count($valid) === count($expected), 'T: mask ' . $mask . ' valid count ' . count($expected));
    $GLOBALS['ps_strip_test_meta'][42][ NOELCLARK_V1_PS_ICON_STRIP_META ] = $links;
    ob_start();
    noelclark_v1_ps_icon_strip_render(42);
    $html = ob_get_clean();
    if (count($expected) === 0) {
        assert_true(trim($html) === '', 'T: zero links omits strip');
    } else {
        $combo_n++;
        assert_contains($html, 'data-count="' . count($expected) . '"', 'T: mask ' . $mask . ' data-count');
        foreach ($expected as $key) {
            assert_contains($html, 'data-type="' . $key . '"', 'T: mask ' . $mask . ' includes ' . $key);
        }
        foreach ($cat_keys as $key) {
            if (!in_array($key, $expected, true)) {
                assert_not_contains($html, 'data-type="' . $key . '"', 'T: mask ' . $mask . ' excludes ' . $key);
            }
        }
    }
}
assert_true($combo_n === 15, 'T: exercised 15 nonempty combinations');

echo "\n=== Preview note ===\n";
echo "INFO  WordPress draft Preview requires a running WP environment — OWNER TESTING REQUIRED\n";

echo "\n=== Summary ===\n";
echo "PASS={$pass} FAIL={$fail}\n";
exit($fail > 0 ? 1 : 0);
