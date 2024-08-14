<?php
function apigenie_plugin_update_integration() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    $id = intval($_POST['id']);
    $description = sanitize_textarea_field($_POST['description']);

    $update_data = array(
        'description' => $description
    );

    $wpdb->update($table_name, $update_data, array('id' => $id));

    wp_send_json_success(array('message' => 'Integration updated successfully!'));
}
add_action('wp_ajax_apigenie_update_integration', 'apigenie_plugin_update_integration');
?>
