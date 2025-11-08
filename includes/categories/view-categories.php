<?php
function apigenie_plugin_view_categories_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_categories';

    // Get all categories
    $categories = $wpdb->get_results("SELECT * FROM $table_name");

    // Start output buffering
    ob_start();
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline" style="display: inline;">Manage Categories</h1>
        <button id="add-category-btn" class="button-secondary" style="margin-left: 15px;">Add Category</button>

        <!-- Categories table -->
        <table class="wp-list-table widefat fixed striped" style="margin-top: 20px;">
            <thead>
                <tr>
                    <th>Category Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="category-list">
                <?php foreach ($categories as $category) : ?>
                    <tr id="category-<?php echo esc_attr($category->id); ?>">
                        <td><span class="category-name"><?php echo esc_html($category->name); ?></span></td>
                        <td>
                            <button class="edit-category-btn button-secondary" data-id="<?php echo esc_attr($category->id); ?>">Edit</button>
                            <button class="delete-category-btn button-secondary" data-id="<?php echo esc_attr($category->id); ?>">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Add/Update Category form (initially hidden) -->
        <div id="category-form-container" style="display: none; margin-top: 20px;">
            <h3 id="form-title">Add New Category</h3>
            <div class="category-form-fields">
                <input type="hidden" id="category-id" value="0">
                <input type="text" id="category-name" placeholder="Category Name" ">
                <button id="save-category-btn" class="button button-primary">Save Category</button>
                <button id="cancel-category-btn" class="button">Cancel</button>
            </div>
        </div>
    </div>
    <?php
    // Output the buffered content
    echo ob_get_clean();
}

// AJAX handler for adding/updating category
function apigenie_add_or_update_category() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_categories';

    if (isset($_POST['category_name']) && !empty($_POST['category_name'])) {
        $category_name = sanitize_text_field($_POST['category_name']);
        $category_id = intval($_POST['category_id']);

        if ($category_id > 0) {
            // Update existing category
            $wpdb->update($table_name, ['name' => $category_name], ['id' => $category_id]);
            wp_send_json_success(['id' => $category_id, 'name' => $category_name, 'action' => 'updated']);
        } else {
            // Add new category
            $wpdb->insert($table_name, ['name' => $category_name]);
            $new_id = $wpdb->insert_id;
            wp_send_json_success(['id' => $new_id, 'name' => $category_name, 'action' => 'added']);
        }
    } else {
        wp_send_json_error('Category name is required.');
    }
}
add_action('wp_ajax_add_or_update_category', 'apigenie_add_or_update_category');

// AJAX handler for deleting category
function apigenie_delete_category() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_categories';

    if (isset($_POST['category_id']) && is_numeric($_POST['category_id'])) {
        $wpdb->delete($table_name, ['id' => intval($_POST['category_id'])]);
        wp_send_json_success();
    } else {
        wp_send_json_error('Invalid category ID.');
    }
}
add_action('wp_ajax_delete_category', 'apigenie_delete_category');
?>