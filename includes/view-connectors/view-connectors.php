<?php
// View Connectors Page
function apigenie_plugin_view_connectors_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    // Handle deletion before outputting anything
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        $id = sanitize_text_field($_GET['id']);
        $wpdb->delete($table_name, array('id' => $id));

        // Also delete related integrations
        $wpdb->delete($wpdb->prefix . 'api_genie_integrations', array('connector1_id' => $id));
        $wpdb->delete($wpdb->prefix . 'api_genie_integrations', array('connector2_id' => $id));
    }

    // Fetch connectors after handling deletion
    $connectors = $wpdb->get_results("SELECT * FROM $table_name");
    ?>
    <div class="wrap">
        <h1>View Connectors</h1>
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == 'true') : ?>
            <div class="updated"><p>Connector deleted successfully!</p></div>
        <?php endif; ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Image</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($connectors as $connector) : ?>
                <tr>
                    <td><?php echo esc_html($connector->id); ?></td>
                    <td><?php echo esc_html($connector->name); ?></td>
                    <td><img src="<?php echo esc_url($connector->image); ?>" alt="<?php echo esc_attr($connector->name); ?>" style="width: 100px; height: auto;" /></td>
                    <td><?php echo esc_html($connector->description); ?></td>
                    <td>
                        <a href="#" class="edit-connector" data-id="<?php echo esc_attr($connector->id); ?>">Edit</a> |
                        <a href="<?php echo esc_url(add_query_arg(array('action' => 'delete', 'id' => $connector->id))); ?>" onclick="return confirm('Are you sure you want to delete this connector?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
