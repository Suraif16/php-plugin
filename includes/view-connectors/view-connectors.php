<?php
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
        wp_redirect(add_query_arg('deleted', 'true', $_SERVER['REQUEST_URI']));
        exit;
    }

    // Fetch connectors after handling deletion
    $connectors = $wpdb->get_results("SELECT * FROM $table_name");
    ?>
    <div class="wrap">
        <h1>View Connectors</h1>
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == 'true') : ?>
            <div class="updated"><p>Connector deleted successfully!</p></div>
        <?php endif; ?>
        <table class="wp-list-table widefat fixed striped connectors-table">
            <thead>
                <tr>
                    <th class="column-id">ID</th>
                    <th class="column-name">Name</th>
                    <th class="column-image">Image</th>
                    <th class="column-description">Description</th>
                    <th class="column-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($connectors as $connector) : ?>
                <tr>
                    <td class="column-id"><?php echo esc_html($connector->id); ?></td>
                    <td class="column-name"><?php echo esc_html($connector->name); ?></td>
                    <td class="column-image"><img src="<?php echo esc_url($connector->image); ?>" alt="<?php echo esc_attr($connector->name); ?>" style="width: 100px; height: auto;" /></td>
                    <td class="column-description"><?php echo esc_html($connector->description); ?></td>
                    <td class="column-actions">
                        <a href="#" class="edit-connector" data-id="<?php echo esc_attr($connector->id); ?>">Edit</a> 
                        <a href="#" class="delete-connector" data-id="<?php echo esc_attr($connector->id); ?>">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
