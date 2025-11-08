<?php
function apigenie_plugin_view_connectors_page() {
    if (!current_user_can('manage_options')) { // Capability check for security
        wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    global $wpdb;
    $categories_table = $wpdb->prefix . 'api_genie_categories';

    // Fetch categories for the filter dropdown
    $categories = $wpdb->get_results("SELECT id, name FROM $categories_table");

    ?>
    <div class="wrap">
        <div class="page-heading">
            <h1 class="wp-heading-inline">Connectors</h1>
            <a href="admin.php?page=create-connector" class="page-title-action">Create Connector</a>
        </div>
        
        <!-- Search and Filter Form -->
        <form id="connector-filter-form" method="GET" action="">
            <input type="hidden" name="page" value="view-connectors">
            
            <div class="connector-filters">
                <label for="search_name">Search by Name:</label>
                <input type="text" name="search_name" id="search_name" placeholder="Connector Name" class="search-input">
                
                <label for="filter_category">Filter by Category:</label>
                <select name="filter_category" id="filter_category" class="category-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category) : ?>
                        <option value="<?php echo esc_attr($category->id); ?>">
                            <?php echo esc_html($category->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
        
        <div id="connector-list">
            <!-- Table will be loaded here by AJAX -->
        </div>
        
        <div id="connectors_pagination" class="pagination">
            <!-- Pagination controls will be loaded here by AJAX -->
        </div>

        <?php if (isset($_GET['message']) && $_GET['message'] == 'updated') : ?>
            <div class="updated"><p>Connector updated successfully!</p></div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == 'true') : ?>
            <div class="notice notice-success is-dismissible">
                <p>Connector deleted successfully!</p>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function fetch_connectors_ajax() {
    global $wpdb;
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';
    $categories_table = $wpdb->prefix . 'api_genie_categories';

    $search_name = isset($_GET['search_name']) ? sanitize_text_field($_GET['search_name']) : '';
    $filter_category = isset($_GET['filter_category']) ? intval($_GET['filter_category']) : '';
    $paged = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
    $items_per_page = 2;
    $offset = ($paged - 1) * $items_per_page;

    $where_conditions = [];

    if (!empty($search_name)) {
        $where_conditions[] = $wpdb->prepare('c.name LIKE %s', '%' . $wpdb->esc_like($search_name) . '%');
    }

    if (!empty($filter_category)) {
        $where_conditions[] = $wpdb->prepare('c.category_id = %d', $filter_category);
    }

    $where_sql = '';
    if (!empty($where_conditions)) {
        $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
    }

    // Count total items for pagination
    $count_query = "
        SELECT COUNT(*) as total
        FROM $connectors_table c
        LEFT JOIN $categories_table cat ON c.category_id = cat.id
        $where_sql
    ";
    $total_count = $wpdb->get_var($count_query);
    $total_pages = ceil($total_count / $items_per_page);

    // Query for the current page
    $query = "
        SELECT c.id, c.name, c.image, c.description, c.category_id, cat.name AS category_name
        FROM $connectors_table c
        LEFT JOIN $categories_table cat ON c.category_id = cat.id
        $where_sql
        LIMIT %d OFFSET %d
    ";
    $query = $wpdb->prepare($query, $items_per_page, $offset);
    $connectors = $wpdb->get_results($query);

    ob_start();
    ?>
    <table class="wp-list-table widefat fixed striped connectors-table">
        <thead>
            <tr>
                <th scope="col" class="manage-column column-name">Name</th>
                <th scope="col" class="manage-column column-image">Image</th>
                <th scope="col" class="manage-column column-description">Description</th>
                <th scope="col" class="manage-column column-category">Category</th>
                <th scope="col" class="manage-column column-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($connectors as $connector) : ?>
            <tr data-id="<?php echo esc_attr($connector->id); ?>">
                <td class="column-name"><?php echo esc_html($connector->name); ?></td>
                <td class="column-image">
                    <img src="<?php echo esc_url($connector->image); ?>" alt="<?php echo esc_attr($connector->name); ?>" style="max-width: 100px; height: auto;" />
                </td>
                <td class="column-description"><?php echo esc_html($connector->description); ?></td>
                <td class="column-category"><?php echo esc_html($connector->category_name ? $connector->category_name : 'No category'); ?></td>
                <td class="column-actions">
                    <a class="button button-primary" href="admin.php?page=edit-connector&id=<?php echo esc_attr($connector->id); ?>">Edit</a>
                    <a href="#" class="button button-secondary delete-connector" data-id="<?php echo esc_attr($connector->id); ?>">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    $connectors_html = ob_get_clean();

    // Pagination
    $connectors_pagination_html = '<div class="tablenav bottom">';
    $connectors_pagination_html .= '<div class="tablenav-pages">';

    // Total pages must be calculated beforehand
    $total_pages = ceil($total_count / $items_per_page);

    if ($total_pages > 1) {
        $connectors_pagination_html .= '<span class="pagination-info">' . esc_html($total_count) . ' items</span>';
        $connectors_pagination_html .= '<span class="pagination-links">';

        // Display arrows based on the current page
        if ($paged > 1) {
            $connectors_pagination_html .= '<a class="first-page" href="#" data-page="1">&laquo;</a>'; // First page link (<<)
            $connectors_pagination_html .= '<a class="prev-page" href="#" data-page="' . esc_attr($paged - 1) . '">&lsaquo;</a>'; // Previous page link (<)
        } else {
            $connectors_pagination_html .= '<span class="disabled">&laquo;</span>'; // Disabled first page link
            $connectors_pagination_html .= '<span class="disabled">&lsaquo;</span>'; // Disabled previous page link
        }

        $connectors_pagination_html .= '<span class="paging-input">';
        $connectors_pagination_html .= '<span class="current-page">' . esc_html($paged) . '</span> of <span class="total-pages">' . esc_html($total_pages) . '</span>';
        $connectors_pagination_html .= '</span>';

        if ($paged < $total_pages) {
            $connectors_pagination_html .= '<a class="next-page" href="#" data-page="' . esc_attr($paged + 1) . '">&rsaquo;</a>'; // Next page link (>)
            $connectors_pagination_html .= '<a class="last-page" href="#" data-page="' . esc_attr($total_pages) . '">&raquo;</a>'; // Last page link (>>)
        } else {
            $connectors_pagination_html .= '<span class="disabled">&rsaquo;</span>'; // Disabled next page link
            $connectors_pagination_html .= '<span class="disabled">&raquo;</span>'; // Disabled last page link
        }

        $connectors_pagination_html .= '</span>'; // End pagination-links
    }


    $connectors_pagination_html .= '</div>'; // End tablenav-pages
    $connectors_pagination_html .= '</div>'; // End tablenav bottom

    echo json_encode([
        'connectors_html' => $connectors_html,
        'connectors_pagination_html' => $connectors_pagination_html,
    ]);
    wp_die(); // This is required to terminate immediately and return a proper response
}

add_action('wp_ajax_fetch_connectors', 'fetch_connectors_ajax');
