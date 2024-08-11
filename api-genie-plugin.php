<?php
/**
 * Plugin Name: API Genie
 * Description: A plugin to create connectors and integrations.
 * Version: 1.0
 * Author: Suraif Muhammad - ZaVolt
 */


// Make sure we don't expose any info if called directly
if (!defined('ABSPATH')) {
    exit;
}

// Include necessary files
include_once plugin_dir_path(__FILE__) . 'includes/create-connectors/add-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/view-connectors/view-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/view-connectors/edit-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/view-connectors/delete-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/view-integrations/view-integrations.php';
include_once plugin_dir_path(__FILE__) . 'includes/view-integrations/edit-integrations.php';

// Add menu and submenu pages
function apigenie_plugin_admin_menu() {
    add_menu_page(
        'API GENIE Plugin',                 // Page title
        'API GENIE Plugin',                 // Menu title
        'manage_options',                   // Capability - The capability required for a user to see the menu.
        'apigenie-plugin',                  // Menu Slug - Unique identifier of the menu used in the URL when accessed
        'apigenie_plugin_main_page',        // Callback function that will display the content of the page when menu is selected
        'dashicons-admin-generic',          // Icon URL - WP provides a set of dashicons that can be used
        6                                   // Position in the menu order
    );

    add_submenu_page(
        'apigenie-plugin',                  //parent slug
        'Create Connector',
        'Create Connector',
        'manage_options',
        'create-connector',                 //menu-slug
        'apigenie_plugin_create_connector_page'
    );

    add_submenu_page(
        'apigenie-plugin',
        'View Connectors',
        'View Connectors',
        'manage_options',
        'view-connectors',
        'apigenie_plugin_view_connectors_page'
    );

    add_submenu_page(
        'apigenie-plugin',
        'View Integrations',
        'View Integrations',
        'manage_options',
        'view-integrations',
        'apigenie_plugin_view_integrations_page'
    );
}
add_action('admin_menu', 'apigenie_plugin_admin_menu');

// Main Page
function apigenie_plugin_main_page() {
    echo '<div class="wrap"><h1>Welcome to API Genie Plugin</h1></div>';
}

// Enqueue admin scripts
function apigenie_plugin_admin_scripts() {
    wp_enqueue_script('apigenie-admin-script', plugin_dir_url(__FILE__) . 'js/admin-script.js', array('jquery'), null, true);
    wp_localize_script('apigenie-admin-script', 'apigenie_ajax_object', array('ajax_url' => admin_url('admin-ajax.php')));
}
add_action('admin_enqueue_scripts', 'apigenie_plugin_admin_scripts');

// Create necessary database tables
function apigenie_plugin_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_api_genie_connectors = $wpdb->prefix . 'api_genie_connectors';
    $sql1 = "CREATE TABLE $table_api_genie_connectors (
        id VARCHAR(11) NOT NULL UNIQUE,
        name VARCHAR(255) NOT NULL,
        image VARCHAR(255) NOT NULL,
        description text NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    $table_api_genie_integrations = $wpdb->prefix . 'api_genie_integrations';
    $sql2 = "CREATE TABLE $table_api_genie_integrations (
        id VARCHAR(11) NOT NULL UNIQUE,
        connector1_id VARCHAR(11) NOT NULL,
        connector2_id VARCHAR(11) NOT NULL,
        description text NOT NULL,
        is_published BOOLEAN DEFAULT FALSE,
        PRIMARY KEY (id),
        FOREIGN KEY (connector1_id) REFERENCES $table_api_genie_connectors(id) ON DELETE CASCADE,
        FOREIGN KEY (connector2_id) REFERENCES $table_api_genie_connectors(id) ON DELETE CASCADE
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
}
register_activation_hook(__FILE__, 'apigenie_plugin_create_tables');

function apigenie_plugin_admin_styles() {
    wp_enqueue_style('apigenie_admin_css', plugin_dir_url(__FILE__) . 'css/admin-style.css');
}
add_action('admin_enqueue_scripts', 'apigenie_plugin_admin_styles');

function apigenie_admin_enqueue_scripts($hook) {
    if ('toplevel_page_apigenie_plugin_view_integrations_page' === $hook) {
        wp_enqueue_style('apigenie-admin-styles', plugin_dir_url(__FILE__) . 'css/admin-styles.css');
        wp_enqueue_script('apigenie-view-integrations-js', plugin_dir_url(__FILE__) . 'js/view-integrations.js', array('jquery'), null, true);
    }
}
add_action('admin_enqueue_scripts', 'apigenie_admin_enqueue_scripts');
