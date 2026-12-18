<?php
/**
 * Offline Mail Room scenery and approved-room checks.
 *
 * Usage: php tests/mail-room-window/run-offline-checks.php
 */

$root = dirname(__DIR__, 2);
$seed_path = $root . '/inc/mail-room/window-scenes-seed.json';
$seed = json_decode((string) file_get_contents($seed_path), true);
$failures = 0;

function scenery_assert($ok, $label) {
    global $failures;
    if ($ok) {
        echo "PASS  {$label}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$label}\n";
}

scenery_assert(is_array($seed) && count($seed) === 41, 'seed contains the 34 original scenes and 7 new scenes');

$active_ids = array(
    'alpine-lake',
    'ocean-sunset',
    'river-valley-morning',
    'alpine-pasture',
    'european-rooftops-dusk',
    'deer-at-woodland-edge',
    'midwest-ranch-houses',
    'apartment-parking-after-rain',
    'indian-courtyard-peacock',
    'apartment-balcony-laundry',
    'rainy-family-porch',
    'rainy-urban-walk',
    'misty-woodland',
    'rainy-urban-autumn',
    'rainy-brownstone-evening',
    'waterfront-skyline',
    'snowy-city-sunrise',
    'community-garden',
    'village-sunset-pasture',
    'hillside-town-street',
    'urban-backyard-gardens',
);

$ids = array();
$enabled_ids = array();
foreach ((array) $seed as $scene) {
    $id = isset($scene['id']) ? (string) $scene['id'] : '';
    $file = isset($scene['file']) ? (string) $scene['file'] : '';
    $abs = $root . '/assets/images/mail-room/' . $file;
    scenery_assert($id !== '' && empty($ids[$id]), 'unique scene id ' . $id);
    $ids[$id] = true;
    scenery_assert(is_readable($abs), $id . ' file present');
    if (!empty($scene['enabled'])) {
        $enabled_ids[] = $id;
        scenery_assert(($scene['pool'] ?? '') === 'inventory', $id . ' enabled scene is inventory');
    }
}
sort($active_ids);
sort($enabled_ids);
scenery_assert(count($enabled_ids) === 21, '21 scenes enabled for the active rotation');
scenery_assert($enabled_ids === $active_ids, 'enabled scenes match the owner-approved 21-scene rotation');
scenery_assert(count($seed) - count($enabled_ids) === 20, '20 original scenes remain disabled');

$php = (string) file_get_contents($root . '/inc/mail-room/window-scenes.php');
$js = (string) file_get_contents($root . '/assets/js/mail-room-window.js');
scenery_assert(strpos($php, 'does not restrict scenes by the current season') !== false, 'eligibility does not apply seasonal restrictions');
scenery_assert(strpos($php, 'mail-room-stage__scenery-img') === false, 'stage markup does not preload a scenery image');
scenery_assert(strpos($php, 'integrated-room.webp') !== false && strpos($php, 'tablet-room.webp') !== false && strpos($php, 'mobile-room.webp') !== false, 'stage markup uses the landscape, tablet, and mobile room plates');
scenery_assert(strpos($php, 'acrylic-holder.webp') === false, 'stage markup no longer renders the acrylic holder');
scenery_assert(is_readable($root . '/assets/images/mail-room/room/tablet-room.webp'), 'tablet room plate present');
scenery_assert(is_readable($root . '/assets/images/mail-room/room/mobile-room.webp'), 'mobile room plate present');
scenery_assert(strpos($php, 'A previously saved option must not re-enable an excluded scene.') !== false, 'saved option cannot re-enable an excluded scene');
scenery_assert(strpos($js, 'pool = scenes.filter') !== false, 'selection avoids the previous scene when practical');
scenery_assert(strpos($js, 'setInterval') === false && strpos($js, 'setTimeout') === false, 'no timed scenery transition');

foreach (array('brick-wall.webp', 'window-frame.webp', 'picture-light.webp', 'desk.webp', 'holder-end-cap.webp', 'holder-base.webp', 'holder-rear-support.webp', 'holder-front-lip.webp', 'holder-divider.webp', 'trailing-greenery.webp', 'flowers-vase.webp', 'stacked-books.webp') as $room_file) {
    scenery_assert(is_readable($root . '/assets/images/mail-room/room/' . $room_file), 'room asset present ' . $room_file);
}

echo $failures ? "FAILURES {$failures}\n" : "ALL PASS\n";
exit($failures ? 1 : 0);
