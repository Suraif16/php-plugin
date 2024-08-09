<?php

// Include the Gemini API functions
require_once plugin_dir_path(__FILE__) . 'gemini-api.php';

// Create Connector Page
function apigenie_plugin_create_connector_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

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

        // Check whether the connector name already exists
        $existing = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE name = %s", $name));
        if ($existing > 0) {
            echo '<div class="error"><p>A connector with this name already exists.</p></div>';
            return;
        }

        // Generate a unique ID for the connector
        $id = apigenie_plugin_generate_connector_unique_id();

        // Insert the new connector into the database
        $wpdb->insert($table_name, array(
            'id' => $id,
            'name' => $name,
            'image' => $image_url,
            'description' => $description,
        ), array('%s', '%s', '%s', '%s'));

        // Automatically create integrations
        apigenie_plugin_create_integrations($id, $name, $description);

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
    $table_name = $wpdb->prefix . 'api_genie_connectors';
    $highest_id = $wpdb->get_var("SELECT MAX(id) FROM $table_name");
    if ($highest_id) {
        $numeric_part = intval(substr($highest_id, 3)) + 1;
    } else {
        $numeric_part = 1;
    }
    return 'AGC' . str_pad($numeric_part, 6, '0', STR_PAD_LEFT);
}


function apigenie_plugin_create_integrations($new_connector_id, $new_connector_name, $new_connector_description) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';
    
    // Retrieve the new connector's description
    // $new_connector_description = $wpdb->get_var($wpdb->prepare("SELECT description FROM {$wpdb->prefix}api_genie_connectors WHERE id = %s", $new_connector_id));
    
    // Handle self-integration (new connector with itself)
    $self_integration_description = call_gemini_api_for_self_integration($new_connector_name, $new_connector_description, $new_connector_name, $new_connector_description);
    $integration_id = apigenie_plugin_generate_integration_unique_id();
    $wpdb->insert($table_name, array(
        'id' => $integration_id,
        'connector1_id' => $new_connector_id,
        'connector2_id' => $new_connector_id,
        'description' => $self_integration_description,
        'is_published' => false,
    ), array('%s', '%s', '%s', '%s', '%d' ));
    
    // Retrieve all other connectors
    $connectors = $wpdb->get_results("SELECT id, name, description FROM {$wpdb->prefix}api_genie_connectors WHERE id != '$new_connector_id'");

    // Handle integrations with other connectors
    foreach ($connectors as $connector) {
        $integration_id = apigenie_plugin_generate_integration_unique_id();
        $integration_description = call_gemini_api($new_connector_name, $new_connector_description, $connector->name, $connector->description);
        $wpdb->insert($table_name, array(
            'id' => $integration_id,
            'connector1_id' => $new_connector_id,
            'connector2_id' => $connector->id,
            'description' => $integration_description,
            'is_published' => false,
        ), array('%s', '%s', '%s', '%s', '%d' ));
    }
}

//// Generate a unique ID for the Integrator
function apigenie_plugin_generate_integration_unique_id() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';
    $highest_id = $wpdb->get_var("SELECT MAX(id) FROM $table_name");
    if ($highest_id) {
        $numeric_part = intval(substr($highest_id, 3)) + 1;
    } else {
        $numeric_part = 1;
    }
    return 'AGI' . str_pad($numeric_part, 4, '0', STR_PAD_LEFT);
}
?>