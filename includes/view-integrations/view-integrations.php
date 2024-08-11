<?php
// View Integrations Page
function apigenie_plugin_view_integrations_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    // Handle publishing
    if (isset($_GET['action']) && $_GET['action'] == 'publish' && isset($_GET['id'])) {
        $id = sanitize_text_field($_GET['id']);
        $wpdb->update($table_name, array('is_published' => 1), array('id' => $id));
        echo '<div class="updated"><p>Integration published successfully!</p></div>';
    }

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
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($integrations as $integration) : ?>
                <tr data-id="<?php echo esc_attr($integration->id); ?>" class="<?php echo $integration->is_published ? 'published' : 'unpublished'; ?>">
                    <td class="column-id"><?php echo esc_html($integration->id); ?></td>
                    <td class="column-connector"><?php echo esc_html($integration->connector1 ?? 'N/A'); ?></td>
                    <td class="column-connector"><?php echo esc_html($integration->connector2 ?? 'N/A'); ?></td>
                    <td class="description">
                        <?php if ($integration->is_published) : ?>
                            <?php echo esc_html($integration->description); ?>
                        <?php else : ?>
                            <textarea><?php echo esc_html($integration->description); ?></textarea>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($integration->is_published) : ?>
                            <a href="#" class="edit-integration" data-id="<?php echo esc_attr($integration->id); ?>">Edit</a> |                        <?php else : ?>
                            <a href="<?php echo esc_url(add_query_arg(array('action' => 'publish', 'id' => $integration->id))); ?>">Publish</a> |
                        <?php endif; ?>
                        <a href="<?php echo esc_url(add_query_arg(array('action' => 'delete', 'id' => $integration->id))); ?>" onclick="return confirm('Are you sure you want to delete this connector?');">Delete</a>

                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
