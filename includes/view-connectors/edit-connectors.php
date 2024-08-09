<?php
// Handle editing connectors via Ajax
function apigenie_plugin_update_connector() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    $id = sanitize_text_field($_POST['id']);
    $name = sanitize_text_field($_POST['name']);
    $description = sanitize_textarea_field($_POST['description']);
    $image_url = sanitize_text_field($_POST['image']);

    $wpdb->update($table_name, array(
        'name' => $name,
        'description' => $description,
        'image' => $image_url,
    ), array('id' => $id));

    wp_send_json_success('Connector updated successfully!');
}
add_action('wp_ajax_apigenie_update_connector', 'apigenie_plugin_update_connector');
?>
