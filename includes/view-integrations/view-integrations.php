<?php
// View Integrations Page
function apigenie_plugin_view_integrations_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';
    $integrations = $wpdb->get_results("SELECT * FROM $table_name");
    ?>
    <div class="wrap">
        <h1>View Integrations</h1>
        <table class="wp-list-table widefat fixed striped integrations-table">
            <thead>
                <tr>
                    <th class="column-id">ID</th>
                    <th class="column-connector">Connector 1</th>
                    <th class="column-connector">Connector 2</th>
                    <th class="column-description">Description</th>
                    <th class="column-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($integrations as $integration) : ?>
                <tr data-id="<?php echo esc_attr($integration->id); ?>" class="<?php echo $integration->is_published ? 'published' : 'unpublished'; ?>">
                    <td class="column-id"><?php echo esc_html($integration->id); ?></td>
                    <td class="column-connector"><?php echo esc_html($integration->connector1_id); ?></td>
                    <td class="column-connector"><?php echo esc_html($integration->connector2_id); ?></td>
                    <td class="column-description description">
                        <?php if ($integration->is_published) : ?>
                            <?php echo esc_html($integration->description); ?>
                        <?php else : ?>
                            <textarea><?php echo esc_html($integration->description); ?></textarea>
                        <?php endif; ?>
                    </td>
                    <td class="column-actions actions">
                        <?php if ($integration->is_published) : ?>
                            <a href="#" class="edit-integration" data-id="<?php echo esc_attr($integration->id); ?>">Edit</a>
                        <?php else : ?>
                            <a href="#" class="publish-integration" data-id="<?php echo esc_attr($integration->id); ?>">Publish</a>
                        <?php endif; ?>
                        <a href="#" class="delete-integration" data-id="<?php echo esc_attr($integration->id); ?>">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php

    
}

function apigenie_plugin_delete_integration() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);

    // Delete integration
    $wpdb->delete($table_name, array('id' => $id));
    wp_send_json_success(array('message' => 'Integration deleted successfully!'));
}
add_action('wp_ajax_apigenie_delete_integration', 'apigenie_plugin_delete_integration');

function apigenie_plugin_publish_integration() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);
    error_log("Publishing integration with ID: $id");

    $update_data = array('is_published' => 1);
    $updated = $wpdb->update($table_name, $update_data, array('id' => $id));

    if ($updated !== false) {
        wp_send_json_success(array('message' => 'Integration published successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to publish integration.'));
    }
}
add_action('wp_ajax_apigenie_publish_integration', 'apigenie_plugin_publish_integration');
?>
