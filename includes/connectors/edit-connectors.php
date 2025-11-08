<?php
// Edit Connector Page
function apigenie_plugin_edit_connector_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    // Fetch all categories from the database
    $categories = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}api_genie_categories");

    // Get the connector ID from the URL parameter
    $connector_id = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';

    // Fetch the connector details
    $connector = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %s", $connector_id));

    if (!$connector) {
        echo '<div class="error"><p>Invalid connector ID.</p></div>';
        return;
    }

    // Initialize variables for form fields
    $name = $connector->name;
    $description = $connector->description;
    $image_url = $connector->image;
    $selected_category = $connector->category_id;

    if (isset($_POST['submit'])) {
        // Handle form submission
        if (!isset($_POST['apigenie_plugin_nonce']) || !wp_verify_nonce($_POST['apigenie_plugin_nonce'], 'apigenie_plugin_edit_connector')) {
            die('Security check');
        }

        $name = sanitize_text_field($_POST['name']);
        $new_description = sanitize_textarea_field($_POST['description']);
        $image_url = sanitize_text_field($_POST['image_url']);
        $selected_category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';

        $errors = [];

        // Check for empty fields
        if (empty($name)) {
            $errors[] = 'Connector name is required.';
        }
        if (empty($new_description)) {
            $errors[] = 'Description is required.';
        }
        if (empty($selected_category)) {
            $errors[] = 'You must select a category.';
        }

        // If there are errors, display them
        if (!empty($errors)) {
            echo '<div class="error"><p>' . implode('</p><p>', array_map('esc_html', $errors)) . '</p></div>';
        } else {
            // Check whether the connector name already exists (excluding the current one)
            $existing = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE name = %s AND id != %s", $name, $connector_id));
            if ($existing > 0) {
                echo '<div class="error"><p>A connector with this name already exists.</p></div>';
            } else {

                // Fetch the current description
                $current_description = $connector->description;
                
                // Update the connector in the database
                $wpdb->update($table_name, array(
                    'name' => $name,
                    'image' => $image_url,
                    'description' => $new_description,
                    'category_id' => intval($selected_category),
                ), array('id' => $connector_id), array('%s', '%s', '%s', '%d'), array('%s'));

                // Regenerate integration descriptions, unpublish them only when a connector description is edited
                if ($current_description !== $new_description) {
                    apigenie_plugin_update_integrations($connector_id, $name, $new_description);
                }

                echo '<div class="updated"><p>Connector updated successfully!</p></div>';

                // Redirection after 2 seconds
                echo '<script type="text/javascript">
                        setTimeout(function() {
                            window.location.href = "' . admin_url('admin.php?page=view-connectors') . '";
                        }, 1000);
                </script>';
            }
        }
    }

    ?>
    <div class="wrap">
        <h1>Edit Connector</h1>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('apigenie_plugin_edit_connector', 'apigenie_plugin_nonce'); ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Name</th>
                    <td><input id="edit-connector-input" type="text" name="name" value="<?php echo esc_attr($name); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Image</th>
                    <td>
                        <img id="image_preview" src="<?php echo esc_url($image_url); ?>" style="max-width: 150px; display: <?php echo !empty($image_url) ? 'block' : 'none'; ?>; margin-bottom: 10px;" />
                        <input type="hidden" id="image_url" name="image_url" value="<?php echo esc_url($image_url); ?>" />
                        <input type="button" id="upload_image_button" class="button" value="Upload Image" />
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Description</th>
                    <td><textarea id="edit-connector-input" name="description" rows="5"><?php echo esc_textarea($description); ?></textarea></td>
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
                            <p id="category_error" style="color: red; display: none;"></p>
                        </div>
                    </td>
                </tr>
            </table>
            <input type="submit" id="update_connector_submit" name="submit" value="Update Connector" class="button-primary" />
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

function apigenie_plugin_update_integrations($connector_id, $connector_name, $connector_description) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';

    // Update self-integration
    $self_integration_description = call_gemini_api_for_self_integration($connector_name, $connector_description);
    $wpdb->update(
        $table_name,
        array('description' => $self_integration_description, 'is_published' => 0),
        array('connector1_id' => $connector_id, 'connector2_id' => $connector_id),
        array('%s', '%d'),
        array('%s', '%s')
    );

    // Update integrations with other connectors
    $other_connectors = $wpdb->get_results("SELECT id, name, description FROM {$wpdb->prefix}api_genie_connectors WHERE id != '$connector_id'");

    foreach ($other_connectors as $connector) {
        $integration_description = call_gemini_api_for_integration($connector_description, $connector_description, $connector->name, $connector->description);
        $wpdb->update(
            $table_name,
            array('description' => $integration_description, 'is_published' => 0),
            array('connector1_id' => $connector_id, 'connector2_id' => $connector->id),
            array('%s', '%d'),
            array('%s', '%s')
        );
    }
}
