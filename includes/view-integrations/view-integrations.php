<?php
// View Integrations Page
function apigenie_plugin_view_integrations_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';
    $integrations = $wpdb->get_results("SELECT * FROM $table_name");
    ?>
    
    <div class="wrap">
        <h1>View Integrations</h1>
        <form method="post">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Connector 1</th>
                        <th>Connector 2</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($integrations as $integration) : ?>
                    <tr>
                        <td><?php echo esc_html($integration->id); ?></td>
                        <td><?php echo esc_html($integration->connector1_id); ?></td>
                        <td><?php echo esc_html($integration->connector2_id); ?></td>
                        <td>
                            <textarea name="descriptions[<?php echo esc_attr($integration->id); ?>]"><?php echo esc_textarea($integration->description); ?></textarea>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        </form>
    </div>
    <?php
}
?>
