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
        'API GENIE Plugin',
        'API GENIE Plugin',
        'manage_options',
        'apigenie-plugin',
        'apigenie_plugin_main_page',
        'dashicons-admin-generic',
        6
    );

    add_submenu_page(
        'apigenie-plugin',
        'Create Connector',
        'Create Connector',
        'manage_options',
        'create-connector',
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

    $connectors_table = $wpdb->prefix . 'custom_connectors';
    $sql1 = "CREATE TABLE $connectors_table (
        id varchar(255) NOT NULL,
        name varchar(255) NOT NULL,
        image varchar(255),
        description text,
        PRIMARY KEY (id)
    ) $charset_collate;";

    $integrations_table = $wpdb->prefix . 'custom_integrations';
    $sql2 = "CREATE TABLE $integrations_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        connector1_id varchar(255) NOT NULL,
        connector2_id varchar(255) NOT NULL,
        description text,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
}
register_activation_hook(__FILE__, 'apigenie_plugin_create_tables');
