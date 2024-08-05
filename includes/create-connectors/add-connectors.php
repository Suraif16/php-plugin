<?php
// Create Connector Page
function apigenie_plugin_create_connector_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'custom_connectors';

    if (isset($_POST['submit'])) {
        // Handle form submission
        if (!isset($_POST['apigenie_plugin_nonce']) || !wp_verify_nonce($_POST['apigenie_plugin_nonce'], 'apigenie_plugin_add_connector')) {
            die('Security check');
        }

        $name = sanitize_text_field($_POST['name']);
        $description = sanitize_textarea_field($_POST['description']);
        $image_url = '';

        // Handle file upload
        if (!empty($_FILES['image']['name'])) {
            $uploadedfile = $_FILES['image'];
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($uploadedfile, $upload_overrides);

            if ($movefile && !isset($movefile['error'])) {
                $image_url = $movefile['url'];
            } else {
                echo '<div class="error"><p>' . $movefile['error'] . '</p></div>';
                return;
            }
        }

        // Check for unique name
        $existing = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE name = %s", $name));
        if ($existing > 0) {
            echo '<div class="error"><p>A connector with this name already exists.</p></div>';
            return;
        }

        // Generate a unique ID
        $id = apigenie_plugin_generate_connector_unique_id();

        // Insert the new connector into the database
        $wpdb->insert($table_name, array(
            'id' => $id,
            'name' => $name,
            'image' => $image_url,
            'description' => $description,
        ), array('%s', '%s', '%s', '%s'));

        // Automatically create integrations
        apigenie_plugin_create_integrations($id);

        echo '<div class="updated"><p>Connector added successfully!</p></div>';
    }

    // Display form
    ?>
    <div class="wrap">
        <h1>Add Connector</h1>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('apigenie_plugin_add_connector', 'apigenie_plugin_nonce'); ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Name</th>
                    <td><input type="text" name="name" required /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Image</th>
                    <td><input type="file" name="image" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Description</th>
                    <td><textarea name="description" rows="5" required></textarea></td>
                </tr>
            </table>
            <input type="submit" name="submit" value="Add Connector" class="button-primary" />
        </form>
    </div>
    <?php
}

// Generate a unique ID for the connector
function apigenie_plugin_generate_connector_unique_id() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'custom_connectors';
    $highest_id = $wpdb->get_var("SELECT MAX(id) FROM $table_name");
    if ($highest_id) {
        $numeric_part = intval(substr($highest_id, 3)) + 1;
    } else {
        $numeric_part = 1;
    }
    return 'AGC' . str_pad($numeric_part, 6, '0', STR_PAD_LEFT);
}

// Automatically create integrations
function apigenie_plugin_create_integrations($new_connector_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'custom_integrations';
    $connectors = $wpdb->get_results("SELECT id FROM {$wpdb->prefix}custom_connectors WHERE id != '$new_connector_id'");

    foreach ($connectors as $connector) {
        $wpdb->insert($table_name, array(
            'connector1_id' => $new_connector_id,
            'connector2_id' => $connector->id,
            'description' => '',
        ), array('%s', '%s', '%s'));
    }
}
?>
