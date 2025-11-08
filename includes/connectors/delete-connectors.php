<?php
function apigenie_plugin_delete_connector() {
    global $wpdb;
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';

    $id = sanitize_text_field($_POST['id']);

    // Delete connector
    $wpdb->delete($connectors_table, array('id' => $id));

    wp_send_json_success(array('message' => 'Connector deleted successfully!'));
}
add_action('wp_ajax_apigenie_delete_connector', 'apigenie_plugin_delete_connector');
?>