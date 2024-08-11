<?php
function apigenie_plugin_update_integration() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);
    $connector1 = sanitize_text_field($_POST['connector1']);
    $connector2 = sanitize_text_field($_POST['connector2']);
    $description = sanitize_textarea_field($_POST['description']);

    $update_data = array(
        'description' => $description
    );

    $wpdb->update($table_name, $update_data, array('id' => $id));

    wp_send_json_success(array('message' => 'Integration updated successfully!'));
}
add_action('wp_ajax_apigenie_update_integration', 'apigenie_plugin_update_integration');
?>
