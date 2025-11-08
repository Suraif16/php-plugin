<?php
function apigenie_plugin_view_integrations_page() {
    if (!current_user_can('manage_options')) { // Capability check for security
        wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    ?>
    <div class="wrap">
        <div class="page-heading">
            <h1 class="wp-heading-inline">Integrations</h1>
            <!-- <a href="admin.php?page=create-connector" class="page-title-action">Add Integration</a> -->
        </div>

        <!-- Search and Filter Form -->
        <form id="integration-filter-form" method="GET" action="">
            <input type="hidden" name="page" value="view-intgerations">
            
            <div class="integration-filters">
                <label for="search_name">Search by Name:</label>
                <input type="text" name="search_name" id="search_name" placeholder="Connector Name" class="search-input">
                
                <label for="filter_status">Filter by Status:</label>
                <select name="filter_status" id="filter_status" class="filter-select">
                    <option value="">All Status</option>
                    <option value="published">Published</option>
                    <option value="unpublished">Unpublished</option>
                </select>
            </div>
        </form>

        <div id="integration-list">
            <!-- Table will be loaded here by AJAX -->
        </div>

        <div id="integrations_pagination" class="pagination">
            <!-- Pagination controls will be loaded here by AJAX -->
        </div>
    <?php
}

function fetch_integrations_ajax() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';

    // Handle search and filters
    $search_name = isset($_GET['search_name']) ? sanitize_text_field($_GET['search_name']) : '';
    $filter_status = isset($_GET['filter_status']) ? sanitize_text_field($_POST['filter_status']) : '';
    $paged = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
    $items_per_page = 3;
    $offset = ($paged - 1) * $items_per_page;

    $where_conditions = [];

    // Search by connector names
    if (!empty($search_name)) {
        $where_conditions[] = $wpdb->prepare('(c1.name LIKE %s OR c2.name LIKE %s)', '%' . $wpdb->esc_like($search_name) . '%', '%' . $wpdb->esc_like($search_name) . '%');
    }

    // Filter by status
    if (!empty($filter_status)) {
        if ($filter_status === "published") {
            $where_conditions[] = $wpdb->prepare('i.is_published = 1');
        } elseif ($filter_status === "unpublished") {
            $where_conditions[] = $wpdb->prepare('i.is_published = 0');
        }
    }

    $where_sql = '';
    if (!empty($where_conditions)) {
        $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
    }

    // Count total items for pagination
    $count_query = "
        SELECT COUNT(*) as total
        FROM $integrations_table i
        INNER JOIN $connectors_table c1 ON i.connector1_id = c1.id
        INNER JOIN $connectors_table c2 ON i.connector2_id = c2.id
        $where_sql
    ";
    $total_count = $wpdb->get_var($count_query);

    // Query for the current page
    $query = "
        SELECT 
            i.id AS integration_id,
            c1.name AS connector1_name,
            c2.name AS connector2_name,
            i.description,
            i.is_published
        FROM $integrations_table i
        INNER JOIN $connectors_table c1 ON i.connector1_id = c1.id
        INNER JOIN $connectors_table c2 ON i.connector2_id = c2.id
        $where_sql
        LIMIT %d OFFSET %d
    ";
    $query = $wpdb->prepare($query, $items_per_page, $offset);
    $integrations = $wpdb->get_results($query);
    
    ob_start();
    ?>
    <table class="wp-list-table widefat fixed striped integrations-table">
        <thead>
            <tr>
                <th class="manage-column column-connector">Connector 1</th>
                <th class="manage-column column-connector">Connector 2</th>
                <th class="manage-column column-description">Description</th>
                <th class="manage-column column-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($integrations as $integration) : ?>
                <tr data-id="<?php echo esc_attr($integration->integration_id); ?>" class="<?php echo $integration->is_published ? 'published' : 'unpublished'; ?>">
                    <td class="column-connector"><?php echo esc_html($integration->connector1_name); ?></td>
                    <td class="column-connector"><?php echo esc_html($integration->connector2_name); ?></td>
                    <td class="column-description">
                        <?php if ($integration->is_published) : ?>
                            <?php echo esc_html($integration->description); ?>
                        <?php else : ?>
                            <textarea class="description-textarea"><?php echo esc_html($integration->description); ?></textarea>
                        <?php endif; ?>
                    </td>
                    <td class="column-actions actions">
                        <?php if ($integration->is_published) : ?>
                            <a href="#" class="button edit-integration button-primary" data-id="<?php echo esc_attr($integration->integration_id); ?>">Edit</a>
                            <a href="#" class="button unpublish-integration button-secondary" data-id="<?php echo esc_attr($integration->integration_id); ?>">Unpublish</a>
                        <?php else : ?>
                            <a href="#" class="button publish-integration button-primary" data-id="<?php echo esc_attr($integration->integration_id); ?>">Publish</a>
                            <a href="#" class="button delete-integration button-secondary" data-id="<?php echo esc_attr($integration->integration_id); ?>">Delete</a>
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>
    </table>
    <?php
    $integrations_html = ob_get_clean();

   // Pagination
$integrations_pagination_html = '<div class="tablenav bottom">';
$integrations_pagination_html .= '<div class="tablenav-pages">';

// Total pages must be calculated beforehand
$total_pages = ceil($total_count / $items_per_page);

if ($total_pages > 1) {
    $integrations_pagination_html .= '<span class="pagination-info">' . esc_html($total_count) . ' items</span>';
    $integrations_pagination_html .= '<span class="pagination-links">';

    // Display arrows based on the current page
    if ($paged > 1) {
        $integrations_pagination_html .= '<a class="first-page" href="#" data-page="1">&laquo;</a>'; // First page link (<<)
        $integrations_pagination_html .= '<a class="prev-page" href="#" data-page="' . esc_attr($paged - 1) . '">&lsaquo;</a>'; // Previous page link (<)
    } else {
        $integrations_pagination_html .= '<span class="disabled">&laquo;</span>'; // Disabled first page link
        $integrations_pagination_html .= '<span class="disabled">&lsaquo;</span>'; // Disabled previous page link
    }

    $integrations_pagination_html .= '<span class="paging-input">';
    $integrations_pagination_html .= '<span class="current-page">' . esc_html($paged) . '</span> of <span class="total-pages">' . esc_html($total_pages) . '</span>';
    $integrations_pagination_html .= '</span>';

    if ($paged < $total_pages) {
        $integrations_pagination_html .= '<a class="next-page" href="#" data-page="' . esc_attr($paged + 1) . '">&rsaquo;</a>'; // Next page link (>)
        $integrations_pagination_html .= '<a class="last-page" href="#" data-page="' . esc_attr($total_pages) . '">&raquo;</a>'; // Last page link (>>)
    } else {
        $integrations_pagination_html .= '<span class="disabled">&rsaquo;</span>'; // Disabled next page link
        $integrations_pagination_html .= '<span class="disabled">&raquo;</span>'; // Disabled last page link
    }

    $integrations_pagination_html .= '</span>'; // End pagination-links
}


$integrations_pagination_html .= '</div>'; // End tablenav-pages
$integrations_pagination_html .= '</div>'; // End tablenav bottom




    echo json_encode([
        'integrations_html' => $integrations_html,
        'integrations_pagination_html' => $integrations_pagination_html,
    ]);
    wp_die(); // This is required to terminate immediately and return a proper response

}
add_action('wp_ajax_fetch_integrations', 'fetch_integrations_ajax');

function apigenie_plugin_delete_integration() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);

    $wpdb->delete($integrations_table, array('id' => $id));

    wp_send_json_success(array('message' => 'Integration deleted successfully!'));
}
add_action('wp_ajax_apigenie_delete_integration', 'apigenie_plugin_delete_integration');

function apigenie_plugin_publish_integration() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);

    $update_data = array('is_published' => 1);
    $updated = $wpdb->update($integrations_table, $update_data, array('id' => $id));

    if ($updated !== false) {
        wp_send_json_success(array('message' => 'Integration published successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to publish integration.'));
    }
}
add_action('wp_ajax_apigenie_publish_integration', 'apigenie_plugin_publish_integration');

function apigenie_plugin_update_integration() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);
    $description = sanitize_textarea_field($_POST['description']);

    $update_data = array('description' => $description);
    $updated = $wpdb->update($integrations_table, $update_data, array('id' => $id));

    if ($updated !== false) {
        wp_send_json_success(array('message' => 'Integration updated successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to update integration.'));
    }
}
add_action('wp_ajax_apigenie_update_integration', 'apigenie_plugin_update_integration');

function apigenie_plugin_unpublish_integration() {
    global $wpdb;
    $integrations_table = $wpdb->prefix . 'api_genie_integrations';

    $id = sanitize_text_field($_POST['id']);

    $update_data = array('is_published' => 0);
    $updated = $wpdb->update($integrations_table, $update_data, array('id' => $id));

    if ($updated !== false) {
        wp_send_json_success(array('message' => 'Integration unpublished successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to unpublish integration.'));
    }
}
add_action('wp_ajax_apigenie_unpublish_integration', 'apigenie_plugin_unpublish_integration');
