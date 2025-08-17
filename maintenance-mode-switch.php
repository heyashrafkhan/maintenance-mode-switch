<?php
/**
 * Plugin Name: Maintenance Mode Switch
 * Description: Toggle “Site down for maintenance” page from the admin bar.
 * Version: 1.0.0
 * Author: Ashraf Khan
 * Author URI: https://heyashrafkhan.github.io
 * License: GPL2
 * Text Domain: maintenance-mode-switch
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Maintenance_Mode_Switch {
    public function __construct() {
        add_action('admin_bar_menu', [$this, 'add_admin_bar_toggle'], 100);
        add_action('init', [$this, 'maybe_enable_maintenance_mode']);
        add_action('wp_ajax_toggle_maintenance_mode', [$this, 'ajax_toggle_maintenance_mode']);
    }

    public function add_admin_bar_toggle($wp_admin_bar) {
        if (!current_user_can('manage_options')) {
            return;
        }
        $is_enabled = get_option('mms_maintenance_mode', false);
        $wp_admin_bar->add_node([
            'id'    => 'maintenance_mode_switch',
            'title' => $is_enabled ? __('Disable Maintenance', 'maintenance-mode-switch') : __('Enable Maintenance', 'maintenance-mode-switch'),
            'href'  => '#',
            'meta'  => [
                'title' => __('Toggle Maintenance Mode', 'maintenance-mode-switch'),
                'html'  => '<span id="mms-toggle-spinner" style="display:none;">⏳</span>',
            ],
        ]);
        add_action('admin_footer', [$this, 'admin_bar_js']);
        add_action('wp_footer', [$this, 'admin_bar_js']);
    }

    public function admin_bar_js() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($){
            $('#wp-admin-bar-maintenance_mode_switch > a').on('click', function(e){
                e.preventDefault();
                $('#mms-toggle-spinner').show();
                $.post(ajaxurl, {
                    action: 'toggle_maintenance_mode',
                    _ajax_nonce: '<?php echo wp_create_nonce('mms_toggle_nonce'); ?>'
                }, function(response){
                    location.reload();
                });
            });
        });
        </script>
        <?php
    }

    public function ajax_toggle_maintenance_mode() {
        check_ajax_referer('mms_toggle_nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized', 403);
        }
        $is_enabled = get_option('mms_maintenance_mode', false);
        update_option('mms_maintenance_mode', !$is_enabled);
        wp_send_json_success(['enabled' => !$is_enabled]);
    }

    public function maybe_enable_maintenance_mode() {
        if (is_user_logged_in() && current_user_can('manage_options')) {
            return;
        }
        $is_enabled = get_option('mms_maintenance_mode', false);
        if ($is_enabled && !is_admin() && !defined('DOING_AJAX')) {
            wp_die(
                '<h1>' . __('Site Under Maintenance', 'maintenance-mode-switch') . '</h1><p>' . __('We are currently performing scheduled maintenance. Please check back soon.', 'maintenance-mode-switch') . '</p>',
                __('Maintenance', 'maintenance-mode-switch'),
                ['response' => 503]
            );
        }
    }
}

new Maintenance_Mode_Switch();
