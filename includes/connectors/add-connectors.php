<?php

// Include the Gemini API functions
require_once plugin_dir_path(__FILE__) . 'gemini-api.php';

// Create Connector Page
function apigenie_plugin_create_connector_page() {
    global $wpdb;
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';

    // Fetch all categories from the database
    $categories = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}api_genie_categories");

    // Initialize variables for form fields
    $name = '';
    $description = '';
    $image_url = '';
    $selected_category = '';

    if (isset($_POST['submit'])) {
        // Handle form submission
        if (!isset($_POST['apigenie_plugin_nonce']) || !wp_verify_nonce($_POST['apigenie_plugin_nonce'], 'apigenie_plugin_add_connector')) {
            die('Security check');
        }

        $name = sanitize_text_field($_POST['name']);
        $description = sanitize_textarea_field($_POST['description']);
        $image_url = sanitize_text_field($_POST['image_url']);
        $selected_category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';

        $errors = [];

        // Check for empty fields
        if (empty($name)) {
            $errors[] = 'Connector name is required.';
        }
        if (empty($description)) {
            $errors[] = 'Description is required.';
        }
        if (empty($selected_category)) {
            $errors[] = 'You must select a category.';
        }

        // If there are errors, display them
        if (!empty($errors)) {
            echo '<div class="error"><p>' . implode('</p><p>', array_map('esc_html', $errors)) . '</p></div>';
        } else {
            // Check whether the connector name already exists
            $existing = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $connectors_table WHERE name = %s", $name));
            if ($existing > 0) {
                echo '<div class="error"><p>A connector with this name already exists.</p></div>';
            } else {
                $id = apigenie_plugin_generate_connector_unique_id();

                $wpdb->insert($connectors_table, array(
                    'id' => $id,
                    'name' => $name,
                    'image' => $image_url,
                    'description' => $description,
                    'category_id' => intval($selected_category),
                ), array('%s', '%s', '%s', '%s', '%d'));

                // Automatically create integrations
                apigenie_plugin_create_integrations($id, $name, $description);
                echo '<div class="updated"><p>Connector added successfully!</p></div>';

                // Clear the form data after successful submission
                $name = '';
                $description = '';
                $image_url = '';
                $selected_category = '';
            }
        }
    }

    ?>
    <div class="wrap">
        <h1>Create New Connector</h1>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('apigenie_plugin_add_connector', 'apigenie_plugin_nonce'); ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Name</th>
                    <td><input type="text" id="add-connector-input" name="name" value="<?php echo esc_attr($name); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Image</th>
                    <td>
                        <div id="image_container">
                            <img id="image_preview" src="<?php echo esc_url($image_url); ?>" style="display: <?php echo !empty($image_url) ? 'block' : 'none'; ?>;" />
                            <input type="hidden" id="image_url" name="image_url" value="<?php echo esc_url($image_url); ?>" />
                            <input type="button" class="button" value="Upload Image" id="upload_image_button" />
                        </div>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Description</th>
                    <td><textarea id="add-connector-input" name="description" rows="5"><?php echo esc_textarea($description); ?></textarea></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Category</th>
                    <td>
                        <select name="category">
                            <option value="">Select a Category</option>
                            <?php if ($categories): ?>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo esc_attr($category->id); ?>" <?php selected($category->id, $selected_category); ?>>
                                        <?php echo esc_html($category->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">No categories found</option>
                            <?php endif; ?>
                        </select>
                        <button type="button" id="show_add_category" class="button">Add New Category</button>
                        <div id="add_category_form" style="display:none;">
                            <h3>Add New Category</h3>
                            <input type="text" id="category_name" placeholder="Category Name" />
                            <button type="button" id="submit_category" class="button button-primary">Add Category</button>
                            <button type="button" id="cancel_category" class="button">Cancel</button>
                            <p id="category_error" style="display: none;"></p>
                        </div>
                    </td>
                </tr>
            </table>
            <input type="submit" name="submit" value="Add Connector" class="button-primary" id="add-connector-submit" />
        </form>
    </div>

    <script type="text/javascript">
jQuery(document).ready(function($) {
    $('#show_add_category').on('click', function() {
        $('#add_category_form').toggle();
    });

    $('#submit_category').on('click', function() {
        var categoryName = $('#category_name').val();
        var errorDiv = $('#category_error');

        errorDiv.hide().text('');

        if (categoryName === '') {
            errorDiv.text('Category name cannot be empty.').show();
            return;
        }

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'apigenie_add_category',
                category_name: categoryName,
                _ajax_nonce: '<?php echo wp_create_nonce('add_category_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var category = response.data;
                    var categorySelect = $('select[name="category"]');
                    categorySelect.append('<option value="' + category.id + '" selected>' + category.name + '</option>');
                    $('#category_name').val('');
                    $('#add_category_form').hide();
                } else {
                    errorDiv.text(response.data.message).show();
                }
            },
            error: function() {
                errorDiv.text('An unexpected error occurred.').show();
            }
        });
    });

    $('#cancel_category').on('click', function() {
        $('#category_name').val('');
        $('#add_category_form').hide();
    });
});


        
    </script>

    <?php
}

function apigenie_plugin_add_category() {
    global $wpdb;

    check_ajax_referer('add_category_nonce', '_ajax_nonce');

    $category_name = sanitize_text_field($_POST['category_name']);
    $categories_table = $wpdb->prefix . 'api_genie_categories';

    // Check whether the category name already exists
    $existing_category = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $categories_table WHERE name = %s", $category_name));
    if ($existing_category > 0) {
        wp_send_json_error(array('message' => 'A category with this name already exists.'));
    } else {
        $wpdb->insert($categories_table, array('name' => $category_name), array('%s'));
        $category_id = $wpdb->insert_id;

        // Return the new category details
        wp_send_json_success(array('id' => $category_id, 'name' => $category_name));
    }
}
add_action('wp_ajax_apigenie_add_category', 'apigenie_plugin_add_category');

function apigenie_plugin_create_integrations($new_connector_id, $new_connector_name, $new_connector_description) {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    // Handle self-integration (new connector with itself)
    $self_integration_description = call_gemini_api_for_self_integration($new_connector_name, $new_connector_description);
    $integration_id = apigenie_plugin_generate_integration_unique_id();
    $wpdb->insert($integrations_table, array(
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
        $integration_description = call_gemini_api_for_integration($new_connector_name, $new_connector_description, $connector->name, $connector->description);
        $wpdb->insert($integrations_table, array(
            'id' => $integration_id,
            'connector1_id' => $new_connector_id,
            'connector2_id' => $connector->id,
            'description' => $integration_description,
            'is_published' => false,
        ), array('%s', '%s', '%s', '%s', '%d' ));
    }
}

// Generate a unique ID for the Connector
function apigenie_plugin_generate_connector_unique_id() {
    global $wpdb;
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';

    // Fetch the highest existing ID
    $highest_id = $wpdb->get_var("SELECT MAX(id) FROM $connectors_table");

    // Determine the numeric part of the new ID
    if ($highest_id) {
        $numeric_part = intval(substr($highest_id, 3)) + 1;
    } else {
        $numeric_part = 1;
    }

    // Generate and return the new unique ID with proper padding
    return 'AGC' . str_pad($numeric_part, 4, '0', STR_PAD_LEFT);
}

// Generate a unique ID for the Integration
function apigenie_plugin_generate_integration_unique_id() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    // Fetch the highest existing ID
    $highest_id = $wpdb->get_var("SELECT MAX(id) FROM $integrations_table");

    // Determine the numeric part of the new ID
    if ($highest_id) {
        $numeric_part = intval(substr($highest_id, 3)) + 1;
    } else {
        $numeric_part = 1;
    }

    // Generate and return the new unique ID with proper padding
    return 'AGI' . str_pad($numeric_part, 7, '0', STR_PAD_LEFT);
}
