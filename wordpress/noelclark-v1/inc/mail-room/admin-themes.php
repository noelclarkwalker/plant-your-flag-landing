<?php
/**
 * Private Mail Room themes — admin UI and post handlers.
 *
 * Capability: noelclark_manage_mail_room. No public endpoints.
 *
 * @package NoelClark_V1
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var string Themes management screen slug. */
const NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG = 'noelclark-mail-room-themes';

/**
 * Register Themes submenu under Mail Room.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_themes_register_menu() {
    add_submenu_page(
        NOELCLARK_V1_MAIL_ROOM_ADMIN_PAGE_SLUG,
        'Themes',
        'Themes',
        NOELCLARK_V1_MAIL_ROOM_CAPABILITY,
        NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG,
        'noelclark_v1_mail_room_admin_render_themes_page'
    );
}
add_action('admin_menu', 'noelclark_v1_mail_room_admin_themes_register_menu', 20);

/**
 * Enqueue admin CSS on Themes screen.
 *
 * @param string $hook_suffix Current admin screen hook.
 * @return void
 */
function noelclark_v1_mail_room_admin_themes_enqueue($hook_suffix) {
    $themes_hook = 'mail-room_page_' . NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG;

    if ($hook_suffix !== $themes_hook) {
        return;
    }

    if (!function_exists('noelclark_v1_mail_room_admin_can_read') || !noelclark_v1_mail_room_admin_can_read()) {
        return;
    }

    $theme_uri = get_template_directory_uri();

    wp_enqueue_style(
        'noelclark-v1-mail-room-admin-fonts',
        'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Geist+Mono:wght@400;500&family=Geist:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'noelclark-v1-mail-room-admin',
        $theme_uri . '/assets/css/mail-room-admin.css',
        array('noelclark-v1-mail-room-admin-fonts'),
        noelclark_v1_asset_version('assets/css/mail-room-admin.css')
    );
}
add_action('admin_enqueue_scripts', 'noelclark_v1_mail_room_admin_themes_enqueue');

/**
 * Plain-language explanation for combining two labels.
 *
 * Source letters move under the destination label. Soft consolidation;
 * no letters deleted; source ceases to be a separate active tag.
 *
 * @param string $source_label Label being absorbed.
 * @param string $dest_label   Destination label that remains active.
 * @return string
 */
function noelclark_v1_mail_room_admin_themes_combine_explanation($source_label, $dest_label) {
    $source_label = is_string($source_label) ? trim($source_label) : '';
    $dest_label   = is_string($dest_label) ? trim($dest_label) : '';

    if ($source_label === '' || $dest_label === '') {
        return '';
    }

    return 'All letters tagged '
        . $source_label
        . ' will be added to '
        . $dest_label
        . '. '
        . $source_label
        . ' will no longer be a separate tag. No letters will be deleted.';
}

/**
 * Themes management page.
 *
 * Default list: Theme · Letters · Manage. Edit reveals two sections —
 * New Name (with Save) and Combine (destination select always visible).
 * Selecting a destination shows a named explanation; the soft merge runs
 * only after the final Combine submit.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_render_themes_page() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    echo '<div class="wrap nc-mr-admin">';
    echo '<div class="nc-mr-admin__canvas nc-mr-admin__canvas--themes">';
    echo '<p class="eyebrow">noelclark.com · Private</p>';
    echo '<h1>Themes</h1>';
    echo '<p class="muted">Private labels for organizing correspondence. They describe letters and experiences — not people.</p>';

    if (!noelclark_v1_mail_room_themes_available()) {
        echo '<div class="card nc-mr-admin__themes-panel"><p>Storage is prepared in code but not installed on this database yet.</p>';
        echo '<p class="muted">Main Mail Room schema remains at version 4. Pending schema-5 recipient/date work is unchanged.</p>';
        echo '<p class="muted">Create a WP Engine Development database backup before installing.</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="nc-mr-admin__theme-manage-form" onsubmit="return window.confirm(' . esc_attr(wp_json_encode('Install private theme storage on this Development database?')) . ');">';
        wp_nonce_field('noelclark_v1_mail_room_theme_install');
        echo '<input type="hidden" name="action" value="noelclark_v1_mail_room_theme_install">';
        echo '<button type="submit" class="btn">Install storage</button>';
        echo '</form></div>';
        echo '</div></div>';

        return;
    }

    $notice = noelclark_v1_mail_room_admin_request_string('theme_notice');

    if ($notice === 'installed') {
        noelclark_v1_mail_room_admin_notice('success', 'Storage installed.');
    } elseif ($notice === 'renamed') {
        noelclark_v1_mail_room_admin_notice('success', 'Name updated.');
    } elseif ($notice === 'merged') {
        noelclark_v1_mail_room_admin_notice('success', 'Combined.');
    } elseif ($notice === 'error') {
        noelclark_v1_mail_room_admin_notice('error', 'That change could not be saved.');
    } elseif ($notice === 'label_taken') {
        noelclark_v1_mail_room_admin_notice('error', 'Another label already uses that name.');
    } elseif ($notice === 'invalid') {
        noelclark_v1_mail_room_admin_notice('error', 'Check the names and try again.');
    }

    $list = noelclark_v1_mail_room_themes_list_canonical('', 500);

    if (empty($list['ok'])) {
        noelclark_v1_mail_room_admin_notice('error', 'The list could not be loaded.');
        echo '</div></div>';

        return;
    }

    $rows = $list['rows'];

    if (count($rows) === 0) {
        echo '<div class="card nc-mr-admin__empty nc-mr-admin__themes-panel"><p>Nothing here yet. Add labels from a letter page as you work.</p></div>';
        echo '</div></div>';

        return;
    }

    echo '<div class="card nc-mr-admin__themes-panel">';
    echo '<div class="nc-mr-admin__themes-table-wrap">';
    echo '<table class="nc-mr-admin__themes-table">';
    echo '<thead><tr><th scope="col">Theme</th><th scope="col">Letters</th><th scope="col">Manage</th></tr></thead><tbody>';

    foreach ($rows as $row) {
        $id           = (int) $row['id'];
        $label        = (string) $row['label'];
        $count        = isset($row['usage_count']) ? (int) $row['usage_count'] : 0;
        $edit_id_attr = esc_attr((string) $id);
        $destinations = array();

        foreach ($rows as $opt) {
            $opt_id = (int) $opt['id'];

            // Canonical list already excludes soft-merged tags; skip self.
            if ($opt_id === $id) {
                continue;
            }

            $destinations[] = $opt;
        }

        echo '<tr>';
        echo '<td class="nc-mr-admin__themes-col-name"><span class="nc-mr-admin__themes-name">' . esc_html($label) . '</span></td>';
        echo '<td class="nc-mr-admin__themes-col-count">' . esc_html((string) $count) . '</td>';
        echo '<td class="nc-mr-admin__themes-col-manage">';
        echo '<details class="nc-mr-admin__theme-edit">';
        echo '<summary class="nc-mr-admin__theme-edit-summary">Edit</summary>';
        echo '<div class="nc-mr-admin__theme-edit-panel">';

        echo '<section class="nc-mr-admin__theme-section nc-mr-admin__theme-section--rename" aria-label="New Name">';
        echo '<h3 class="nc-mr-admin__theme-section-title">New Name:</h3>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="nc-mr-admin__theme-manage-form">';
        wp_nonce_field('noelclark_v1_mail_room_theme_rename_' . $id);
        echo '<input type="hidden" name="action" value="noelclark_v1_mail_room_theme_rename">';
        echo '<input type="hidden" name="theme_id" value="' . $edit_id_attr . '">';
        echo '<label class="screen-reader-text" for="nc-mr-theme-rename-' . $edit_id_attr . '">New Name</label>';
        echo '<div class="nc-mr-admin__theme-manage-row">';
        echo '<input id="nc-mr-theme-rename-' . $edit_id_attr . '" class="nc-mr-admin__theme-control" type="text" name="theme_label" value="' . esc_attr($label) . '" maxlength="' . esc_attr((string) NOELCLARK_V1_MAIL_ROOM_THEME_LABEL_MAX) . '" required>';
        echo '<button type="submit" class="btn">Save</button>';
        echo '</div></form>';
        echo '</section>';

        echo '<section class="nc-mr-admin__theme-section nc-mr-admin__theme-section--combine" data-source-label="' . esc_attr($label) . '" aria-label="Combine">';
        echo '<h3 class="nc-mr-admin__theme-section-title">Combine</h3>';

        if (count($destinations) === 0) {
            echo '<p class="muted">No other active labels are available to combine with.</p>';
        } else {
            echo '<label class="nc-mr-admin__theme-field-label" for="nc-mr-theme-dest-' . $edit_id_attr . '">Combine ' . esc_html($label) . ' With:</label>';
            echo '<select id="nc-mr-theme-dest-' . $edit_id_attr . '" class="nc-mr-admin__theme-control nc-mr-admin__theme-combine-select" data-source-label="' . esc_attr($label) . '">';
            echo '<option value="">Choose…</option>';

            foreach ($destinations as $opt) {
                echo '<option value="' . esc_attr((string) (int) $opt['id']) . '">' . esc_html((string) $opt['label']) . '</option>';
            }

            echo '</select>';
            echo '<p class="nc-mr-admin__theme-combine-explain" hidden></p>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="nc-mr-admin__theme-manage-form nc-mr-admin__theme-combine-actions">';
            wp_nonce_field('noelclark_v1_mail_room_theme_merge_' . $id);
            echo '<input type="hidden" name="action" value="noelclark_v1_mail_room_theme_merge">';
            echo '<input type="hidden" name="source_id" value="' . $edit_id_attr . '">';
            echo '<input type="hidden" name="target_id" value="" class="nc-mr-admin__theme-combine-target">';
            echo '<div class="nc-mr-admin__theme-manage-row">';
            echo '<button type="submit" class="btn nc-mr-admin__theme-combine-submit" disabled>Combine</button>';
            echo '<button type="button" class="btn ghost nc-mr-admin__theme-combine-cancel">Cancel</button>';
            echo '</div></form>';
        }

        echo '</section>';
        echo '</div></details>';
        echo '</td></tr>';
    }

    echo '</tbody></table></div></div>';

    // Minimal script: named explanation + enable final Combine only after a destination is chosen.
    echo '<script>';
    echo '(function(){';
    echo 'function explain(src,dest){return "All letters tagged "+src+" will be added to "+dest+". "+src+" will no longer be a separate tag. No letters will be deleted.";};';
    echo 'document.querySelectorAll(".nc-mr-admin__theme-section--combine").forEach(function(root){';
    echo 'var select=root.querySelector(".nc-mr-admin__theme-combine-select");';
    echo 'if(!select){return;}';
    echo 'var note=root.querySelector(".nc-mr-admin__theme-combine-explain");';
    echo 'var target=root.querySelector(".nc-mr-admin__theme-combine-target");';
    echo 'var submit=root.querySelector(".nc-mr-admin__theme-combine-submit");';
    echo 'var cancel=root.querySelector(".nc-mr-admin__theme-combine-cancel");';
    echo 'var src=root.getAttribute("data-source-label")||"";';
    echo 'function clear(){select.value="";if(target){target.value="";}if(note){note.hidden=true;note.textContent="";}if(submit){submit.disabled=true;}};';
    echo 'select.addEventListener("change",function(){';
    echo 'var opt=select.options[select.selectedIndex];';
    echo 'if(!select.value||!opt){clear();return;}';
    echo 'if(target){target.value=select.value;}';
    echo 'if(note){note.textContent=explain(src,opt.textContent||"");note.hidden=false;}';
    echo 'if(submit){submit.disabled=false;}';
    echo '});';
    echo 'if(cancel){cancel.addEventListener("click",function(){clear();});}';
    echo '});';
    echo 'document.querySelectorAll(".nc-mr-admin__theme-edit").forEach(function(edit){';
    echo 'edit.addEventListener("toggle",function(){if(!edit.open){edit.querySelectorAll(".nc-mr-admin__theme-section--combine").forEach(function(root){var select=root.querySelector(".nc-mr-admin__theme-combine-select");var note=root.querySelector(".nc-mr-admin__theme-combine-explain");var target=root.querySelector(".nc-mr-admin__theme-combine-target");var submit=root.querySelector(".nc-mr-admin__theme-combine-submit");if(select){select.value="";}if(target){target.value="";}if(note){note.hidden=true;note.textContent="";}if(submit){submit.disabled=true;}});}});';
    echo '});';
    echo '})();';
    echo '</script>';

    echo '</div></div>';
}

/**
 * Letter-detail themes block (chips + find-or-add).
 *
 * @param array<string, mixed> $row    Submission row with mr_id / id.
 * @param array<string, mixed> $parsed Parsed admin request.
 * @return void
 */
function noelclark_v1_mail_room_admin_render_letter_themes($row, $parsed) {
    $mr_ref = isset($row['mr_ref']) ? (string) $row['mr_ref'] : '';
    $mr_id  = isset($row['mr_id']) ? (int) $row['mr_id'] : (isset($row['id']) ? (int) $row['id'] : 0);

    // Letter detail historically omitted s.id; resolve from opaque ref when needed.
    if ($mr_id < 1 && $mr_ref !== '' && function_exists('noelclark_v1_mail_room_themes_mr_id_from_ref')) {
        $mr_id = noelclark_v1_mail_room_themes_mr_id_from_ref($mr_ref);
    }

    echo '<div class="nc-mr-admin__themes">';
    echo '<p class="eyebrow nc-mr-admin__note-label">Themes</p>';
    echo '<p class="muted nc-mr-admin__themes-help">Optional private labels for this letter. Reuse existing names when you can.</p>';

    if (!noelclark_v1_mail_room_themes_available()) {
        echo '<p class="muted">Theme storage is not installed on this database yet.</p></div>';

        return;
    }

    if ($mr_id < 1 || $mr_ref === '') {
        echo '<p class="muted">Themes cannot be saved for this letter.</p></div>';

        return;
    }

    $assigned = noelclark_v1_mail_room_themes_for_mr($mr_id);
    $rows     = !empty($assigned['ok']) && is_array($assigned['rows']) ? $assigned['rows'] : array();
    $vocab    = noelclark_v1_mail_room_themes_list_canonical('', 500);
    $options  = !empty($vocab['ok']) && is_array($vocab['rows']) ? $vocab['rows'] : array();

    if (count($rows) > 0) {
        echo '<ul class="nc-mr-admin__theme-chips">';

        foreach ($rows as $theme) {
            $tid   = (int) $theme['id'];
            $label = (string) $theme['label'];
            echo '<li class="nc-mr-admin__theme-chip">';
            echo '<span>' . esc_html($label) . '</span>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="nc-mr-admin__theme-chip-remove">';
            wp_nonce_field('noelclark_v1_mail_room_theme_unassign_' . $mr_ref);
            echo '<input type="hidden" name="action" value="noelclark_v1_mail_room_theme_unassign">';
            echo '<input type="hidden" name="mr" value="' . esc_attr($mr_ref) . '">';
            echo '<input type="hidden" name="theme_id" value="' . esc_attr((string) $tid) . '">';
            noelclark_v1_mail_room_admin_render_return_inputs($parsed);
            echo '<button type="submit" class="nc-mr-admin__theme-chip-x" aria-label="' . esc_attr('Remove theme ' . $label) . '">×</button>';
            echo '</form></li>';
        }

        echo '</ul>';
    }

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="nc-mr-admin__theme-add">';
    wp_nonce_field('noelclark_v1_mail_room_theme_assign_' . $mr_ref);
    echo '<input type="hidden" name="action" value="noelclark_v1_mail_room_theme_assign">';
    echo '<input type="hidden" name="mr" value="' . esc_attr($mr_ref) . '">';
    noelclark_v1_mail_room_admin_render_return_inputs($parsed);
    echo '<label class="eyebrow" for="nc-mr-theme-find">Find or add a theme</label>';
    echo '<input id="nc-mr-theme-find" list="nc-mr-theme-suggestions" type="text" name="theme_label" maxlength="' . esc_attr((string) NOELCLARK_V1_MAIL_ROOM_THEME_LABEL_MAX) . '" autocomplete="off" placeholder="Start typing an existing theme…">';
    echo '<datalist id="nc-mr-theme-suggestions">';

    foreach ($options as $opt) {
        echo '<option value="' . esc_attr((string) $opt['label']) . '"></option>';
    }

    echo '</datalist>';
    echo '<button type="submit" class="btn">Add theme</button>';
    echo '</form>';
    echo '</div>';
}

/**
 * Redirect helper for theme letter actions.
 *
 * @param string               $mr_ref Opaque ref.
 * @param array<string, mixed> $extra  Query args.
 * @return void
 */
function noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, $extra = array()) {
    $statuses    = function_exists('noelclark_v1_mail_room_admin_editorial_statuses')
        ? noelclark_v1_mail_room_admin_editorial_statuses()
        : array();
    $answers     = function_exists('noelclark_v1_mail_room_admin_share_filter_answers')
        ? noelclark_v1_mail_room_admin_share_filter_answers()
        : array();
    $commercials = function_exists('noelclark_v1_mail_room_admin_commercial_filter_answers')
        ? noelclark_v1_mail_room_admin_commercial_filter_answers()
        : array();

    $status = sanitize_key(noelclark_v1_mail_room_admin_post_string('return_status'));
    $share  = sanitize_key(noelclark_v1_mail_room_admin_post_string('return_share'));
    $commercial = sanitize_key(noelclark_v1_mail_room_admin_post_string('return_commercial'));
    $ref    = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('return_ref'));
    $theme  = noelclark_v1_mail_room_admin_normalize_ref(noelclark_v1_mail_room_admin_post_string('return_theme'));
    $q      = function_exists('noelclark_v1_mail_room_admin_sanitize_search_query')
        ? noelclark_v1_mail_room_admin_sanitize_search_query(noelclark_v1_mail_room_admin_post_string('return_q'))
        : '';
    $page   = absint(noelclark_v1_mail_room_admin_post_string('return_paged'));

    if ($page < 1) {
        $page = 1;
    }

    $filters = array(
        'status'     => ($status !== '' && isset($statuses[$status])) ? $status : '',
        'share'      => ($share !== '' && isset($answers[$share])) ? $share : '',
        'commercial' => ($commercial !== '' && isset($commercials[$commercial])) ? $commercial : '',
        'ref'        => $ref !== null ? $ref : '',
        'theme'      => $theme !== null ? $theme : '',
        'q'          => $q,
    );

    $args = array_merge(
        noelclark_v1_mail_room_admin_context_args($filters, $page),
        array('mr' => $mr_ref),
        $extra
    );

    wp_safe_redirect(noelclark_v1_mail_room_admin_url($args));
    exit;
}

/**
 * Assign / find-or-create theme on a letter.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_theme_assign() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    // Letter theme forms POST to admin-post.php. Read mr from the body — not $_GET
    // (request_string). Empty GET mr was the "Invalid reference ID." blocker.
    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(
        noelclark_v1_mail_room_admin_post_string('mr')
    );

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_theme_assign_' . $mr_ref);

    if (!noelclark_v1_mail_room_themes_available()) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'error'));
    }

    $label = isset($_POST['theme_label']) && is_string($_POST['theme_label'])
        ? wp_unslash($_POST['theme_label'])
        : '';

    $found = noelclark_v1_mail_room_themes_find_or_create($label);

    if (empty($found['ok'])) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'invalid'));
    }

    $mr_id = noelclark_v1_mail_room_themes_mr_id_from_ref($mr_ref);

    if ($mr_id < 1) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'error'));
    }

    $assign = noelclark_v1_mail_room_themes_assign($mr_id, (int) $found['theme']['id']);

    if (empty($assign['ok'])) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'error'));
    }

    noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'assigned'));
}

/**
 * Remove theme from letter.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_theme_unassign() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    // Chip remove forms POST mr; same POST-body contract as theme assign.
    $mr_ref = noelclark_v1_mail_room_admin_normalize_ref(
        noelclark_v1_mail_room_admin_post_string('mr')
    );

    if ($mr_ref === null) {
        wp_die(esc_html('Invalid reference ID.'), '', array('response' => 400));
    }

    check_admin_referer('noelclark_v1_mail_room_theme_unassign_' . $mr_ref);

    $theme_id = isset($_POST['theme_id']) ? absint($_POST['theme_id']) : 0;
    $mr_id    = noelclark_v1_mail_room_themes_mr_id_from_ref($mr_ref);

    if ($mr_id < 1 || $theme_id < 1 || !noelclark_v1_mail_room_themes_available()) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'error'));
    }

    $result = noelclark_v1_mail_room_themes_unassign($mr_id, $theme_id);

    if (empty($result['ok'])) {
        noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'error'));
    }

    noelclark_v1_mail_room_admin_themes_redirect_letter($mr_ref, array('theme_notice' => 'removed'));
}

/**
 * Rename theme handler.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_theme_rename() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $theme_id = isset($_POST['theme_id']) ? absint($_POST['theme_id']) : 0;
    check_admin_referer('noelclark_v1_mail_room_theme_rename_' . $theme_id);

    $label  = isset($_POST['theme_label']) && is_string($_POST['theme_label']) ? wp_unslash($_POST['theme_label']) : '';
    $result = noelclark_v1_mail_room_themes_rename($theme_id, $label);
    $notice = 'renamed';

    if (empty($result['ok'])) {
        $code   = isset($result['code']) ? (string) $result['code'] : 'error';
        $notice = $code === 'label_taken' ? 'label_taken' : ($code === 'invalid_request' ? 'invalid' : 'error');
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'         => NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG,
                'theme_notice' => $notice,
            ),
            admin_url('admin.php')
        )
    );
    exit;
}

/**
 * Consolidate themes handler.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_theme_merge() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    $source_id = isset($_POST['source_id']) ? absint($_POST['source_id']) : 0;
    $target_id = isset($_POST['target_id']) ? absint($_POST['target_id']) : 0;
    check_admin_referer('noelclark_v1_mail_room_theme_merge_' . $source_id);

    $result = noelclark_v1_mail_room_themes_consolidate($source_id, $target_id);
    $notice = empty($result['ok']) ? 'invalid' : 'merged';

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'         => NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG,
                'theme_notice' => $notice,
            ),
            admin_url('admin.php')
        )
    );
    exit;
}

/**
 * Reject unauthenticated theme posts.
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_reject_theme_post() {
    wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
}

/**
 * Capability-gated feature installer for Development (no WP-CLI required).
 *
 * @return void
 */
function noelclark_v1_mail_room_admin_handle_theme_install() {
    if (!noelclark_v1_mail_room_admin_can_read()) {
        wp_die(esc_html('Sorry, you are not allowed to access this page.'), '', array('response' => 403));
    }

    check_admin_referer('noelclark_v1_mail_room_theme_install');

    if (!function_exists('noelclark_v1_mail_room_themes_install_schema')) {
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'         => NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG,
                    'theme_notice' => 'error',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    $result = noelclark_v1_mail_room_themes_install_schema();
    $notice = !empty($result['ok']) ? 'installed' : 'error';

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'         => NOELCLARK_V1_MAIL_ROOM_THEMES_PAGE_SLUG,
                'theme_notice' => $notice,
            ),
            admin_url('admin.php')
        )
    );
    exit;
}


add_action('admin_post_noelclark_v1_mail_room_theme_assign', 'noelclark_v1_mail_room_admin_handle_theme_assign');
add_action('admin_post_nopriv_noelclark_v1_mail_room_theme_assign', 'noelclark_v1_mail_room_admin_reject_theme_post');
add_action('admin_post_noelclark_v1_mail_room_theme_unassign', 'noelclark_v1_mail_room_admin_handle_theme_unassign');
add_action('admin_post_nopriv_noelclark_v1_mail_room_theme_unassign', 'noelclark_v1_mail_room_admin_reject_theme_post');
add_action('admin_post_noelclark_v1_mail_room_theme_rename', 'noelclark_v1_mail_room_admin_handle_theme_rename');
add_action('admin_post_nopriv_noelclark_v1_mail_room_theme_rename', 'noelclark_v1_mail_room_admin_reject_theme_post');
add_action('admin_post_noelclark_v1_mail_room_theme_merge', 'noelclark_v1_mail_room_admin_handle_theme_merge');
add_action('admin_post_nopriv_noelclark_v1_mail_room_theme_merge', 'noelclark_v1_mail_room_admin_reject_theme_post');
add_action('admin_post_noelclark_v1_mail_room_theme_install', 'noelclark_v1_mail_room_admin_handle_theme_install');
add_action('admin_post_nopriv_noelclark_v1_mail_room_theme_install', 'noelclark_v1_mail_room_admin_reject_theme_post');
