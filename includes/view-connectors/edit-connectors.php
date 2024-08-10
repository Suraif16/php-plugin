<?php
function apigenie_plugin_update_connector() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    $id = sanitize_text_field($_POST['id']);
    $name = sanitize_text_field($_POST['name']);
    $description = sanitize_textarea_field($_POST['description']);
    $new_image = $_FILES['new_image'];

    $update_data = array(
        'name' => $name,
        'description' => $description
    );

    if (!empty($new_image['name'])) {
        // Handle file upload
        $upload = wp_upload_bits($new_image['name'], null, file_get_contents($new_image['tmp_name']));
        if (!$upload['error']) {
            $update_data['image'] = $upload['url'];
        } else {
            wp_send_json_error(array('message' => 'Image upload failed.'));
        }
    }

    $wpdb->update($table_name, $update_data, array('id' => $id));

    wp_send_json_success(array('message' => 'Connector updated successfully!', 'new_image_url' => isset($update_data['image']) ? $update_data['image'] : ''));
}
add_action('wp_ajax_apigenie_update_connector', 'apigenie_plugin_update_connector');
?>
