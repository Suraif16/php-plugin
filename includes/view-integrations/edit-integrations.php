<?php
// Handle updating integration descriptions via Ajax
function apigenie_plugin_update_integration_description() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    $id = intval($_POST['id']);
    $description = sanitize_textarea_field($_POST['description']);

    $wpdb->update($table_name, array(
        'description' => $description,
    ), array('id' => $id));

    wp_send_json_success('Integration description updated successfully!');
}
add_action('wp_ajax_apigenie_update_integration_description', 'apigenie_plugin_update_integration_description');
?>
