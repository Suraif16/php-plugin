<?php
function apigenie_plugin_delete_connector() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    $id = sanitize_text_field($_POST['id']);

    // Delete connector
    $wpdb->delete($table_name, array('id' => $id));

    // Also delete related integrations
    $wpdb->delete($wpdb->prefix . 'api_genie_integrations', array('connector1_id' => $id));
    $wpdb->delete($wpdb->prefix . 'api_genie_integrations', array('connector2_id' => $id));

    wp_send_json_success(array('message' => 'Connector deleted successfully!'));
}
add_action('wp_ajax_apigenie_delete_connector', 'apigenie_plugin_delete_connector');
