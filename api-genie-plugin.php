<?php
/**
 * Plugin Name: API Genie
 * Description: A plugin to create connectors and integrations.
 * Version: 1.1
 * Author: ZaVolt(PVT) Ltd
 */

// Make sure not to expose any info if called directly
if (!defined('ABSPATH')) {
    exit;
}

// Enqueue admin scripts and styles
function apigenie_plugin_admin_scripts($hook) {
    wp_enqueue_media(); // Enqueue the media library
    wp_enqueue_script(
        'apigenie-media-uploader', 
        plugin_dir_url(__FILE__) . 'js/media-uploader.js', 
        ['jquery'], 
        null, 
        true
    );

    wp_enqueue_script(
        'apigenie-connectors-js', 
        plugin_dir_url(__FILE__) . 'js/connectors.js', 
        ['jquery'], 
        null, 
        true
    );
    wp_localize_script('apigenie-connectors-js', 'apigenie_ajax', [
        'ajax_url' => admin_url('admin-ajax.php')   
    ]);

    wp_enqueue_script(
        'apigenie-categories-js', 
        plugin_dir_url(__FILE__) . 'js/categories.js', 
        ['jquery'], 
        null, 
        true
    );
    wp_localize_script('apigenie-categories-js', 'apigenie_ajax', [
        'ajax_url' => admin_url('admin-ajax.php')
    ]);

    wp_enqueue_script(
        'apigenie-integrations-js', 
        plugin_dir_url(__FILE__) . 'js/integrations.js', 
        ['jquery'], 
        null, 
        true
    );
    wp_localize_script('apigenie-integrations-js', 'apigenie_ajax', [
        'ajax_url' => admin_url('admin-ajax.php')
    ]);

    // Enqueue the CSS file for admin
    wp_enqueue_style('apigenie-admin-css', plugin_dir_url(__FILE__) . 'css/admin-style.css');
}
add_action('admin_enqueue_scripts', 'apigenie_plugin_admin_scripts');

// Include necessary files

include_once plugin_dir_path(__FILE__) . 'includes/main-page.php';
include_once plugin_dir_path(__FILE__) . 'includes/connectors/add-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/connectors/view-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/connectors/edit-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/connectors/delete-connectors.php';
include_once plugin_dir_path(__FILE__) . 'includes/integrations/view-integrations.php';
include_once plugin_dir_path(__FILE__) . 'includes/integrations/edit-integrations.php';
include_once plugin_dir_path(__FILE__) . 'includes/categories/view-categories.php';
require_once plugin_dir_path(__FILE__) . 'api-endpoints.php';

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
        'create-connector',                 //menu slug         
        'apigenie_plugin_create_connector_page'
    );

    add_submenu_page(
        'apigenie-plugin',
        'Connectors',
        'Connectors',
        'manage_options',
        'view-connectors',
        'apigenie_plugin_view_connectors_page'
    );

    add_submenu_page(
        null,
        'Edit Connector',
        'Edit Connector',
        'manage_options',
        'edit-connector',
        'apigenie_plugin_edit_connector_page'
    );

    add_submenu_page(
        'apigenie-plugin',
        'Integrations',
        'Integrations',
        'manage_options',
        'view-integrations',
        'apigenie_plugin_view_integrations_page'
    );

    add_submenu_page(
        'apigenie-plugin',
        'Manage Categories',
        'Categories',
        'manage_options',
        'view-categories',
        'apigenie_plugin_view_categories_page'
    );
}
add_action('admin_menu', 'apigenie_plugin_admin_menu');

// Create tables and insert default data
function apigenie_plugin_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_api_genie_connectors = $wpdb->prefix . 'api_genie_connectors';
    $sql1 = "CREATE TABLE $table_api_genie_connectors (
        id VARCHAR(11) NOT NULL UNIQUE,
        name VARCHAR(255) NOT NULL,
        image VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        category_id INT(11),
        PRIMARY KEY (id),
        FOREIGN KEY (category_id) REFERENCES {$wpdb->prefix}api_genie_categories(id) ON DELETE SET NULL
    ) $charset_collate;";

    $table_api_genie_categories = $wpdb->prefix . 'api_genie_categories';
    $sql2 = "CREATE TABLE $table_api_genie_categories (
        id INT(11) NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    $table_api_genie_integrations = $wpdb->prefix . 'api_genie_integrations';
    $sql3 = "CREATE TABLE $table_api_genie_integrations (
        id VARCHAR(11) NOT NULL UNIQUE,
        connector1_id VARCHAR(11) NOT NULL,
        connector2_id VARCHAR(11) NOT NULL,
        description TEXT NOT NULL,
        is_published BOOLEAN DEFAULT FALSE,
        PRIMARY KEY (id),
        FOREIGN KEY (connector1_id) REFERENCES $table_api_genie_connectors(id) ON DELETE CASCADE,
        FOREIGN KEY (connector2_id) REFERENCES $table_api_genie_connectors(id) ON DELETE CASCADE
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);
    // Insert default categories
    $wpdb->query(
        "INSERT INTO {$table_api_genie_categories} (id, name) VALUES 
        (1, 'Ordersystem'), 
        (2, 'VMS/OMW'), 
        (3, 'Finance'), 
        (4, 'ERP'), 
        (5, 'Robotic'), 
        (6, 'Applications')
        ON DUPLICATE KEY UPDATE name=name"
    );
}
register_activation_hook(__FILE__, 'apigenie_plugin_create_tables');
?>