<?php
/**
 * BT Spirit Wear — keeps any lead whose notification email failed.
 *
 * The visitor has already been sent to the thank-you page by the time the mail
 * goes out, so without this a failed wp_mail() loses the lead with no trace.
 */
if (!defined('ABSPATH')) exit;

define('BTSW_UNSENT_OPTION', 'btsw_unsent_leads');

function btsw_unsent_leads() {
    return (array) get_option(BTSW_UNSENT_OPTION, array());
}

/** Newest 100 are kept. Not autoloaded: these hold contact details. */
function btsw_save_unsent_lead($body) {
    $leads   = btsw_unsent_leads();
    $leads[] = array('time' => current_time('mysql'), 'body' => $body);
    update_option(BTSW_UNSENT_OPTION, array_slice($leads, -100), false);
}

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $n = count(btsw_unsent_leads());
    if (!$n) return;
    echo '<div class="notice notice-error"><p><strong>BT Spirit Wear:</strong> ' . (int) $n
       . ' lead(s) could not be emailed. <a href="' . esc_url(admin_url('admin.php?page=bt-spiritwear')) . '">Read them</a>.</p></div>';
});

add_action('admin_post_btsw_clear_unsent', function () {
    if (!current_user_can('manage_options')) wp_die('Not allowed.');
    check_admin_referer('btsw_clear_unsent');
    delete_option(BTSW_UNSENT_OPTION);
    wp_safe_redirect(admin_url('admin.php?page=bt-spiritwear'));
    exit;
});

/** The list on the BT Spirit Wear admin page. Prints nothing when empty. */
function btsw_unsent_panel() {
    $leads = btsw_unsent_leads();
    if (!$leads) return;
    echo '<h2>Leads that could not be emailed</h2><p>Follow these up by hand, then clear the list.</p>';
    foreach (array_reverse($leads) as $lead) {
        echo '<p><strong>' . esc_html($lead['time']) . '</strong></p>';
        echo '<pre style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-width:640px;white-space:pre-wrap">' . esc_html($lead['body']) . '</pre>';
    }
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="btsw_clear_unsent">';
    wp_nonce_field('btsw_clear_unsent');
    echo '<button class="button" onclick="return confirm(\'Delete these leads?\')">Clear list</button></form>';
}
