<?php

// Register REST API routes
function apigenie_register_rest_routes() {
    register_rest_route('apigenie/v1', '/connectors/', array(
        'methods' => 'GET',
        'callback' => 'apigenie_get_connectors',
    ));

    register_rest_route('apigenie/v1', '/integration/', array(
        'methods' => 'GET',
        'callback' => 'apigenie_get_integration',
        'args' => array(
            'connector1_name' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    return !empty($param);
                }
            ),
            'connector2_name' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    return !empty($param);
                }
            )
        )
    ));

    register_rest_route('apigenie/v1', '/categories/notempty/', array(
        'methods' => 'GET',
        'callback' => 'apigenie_get_categories_notempty',
    ));

    register_rest_route('apigenie/v1', '/categories/all/', array(
        'methods' => 'GET',
        'callback' => 'apigenie_get_categories_all',
    ));
}

add_action('rest_api_init', 'apigenie_register_rest_routes');

// Callback function to get connectors
function apigenie_get_connectors() {
    global $wpdb;
    $connector_table = $wpdb->prefix . 'api_genie_connectors';
    $category_table = $wpdb->prefix . 'api_genie_categories';
    $connector_category_table = $wpdb->prefix . 'api_genie_connector_categories';

    // Fetch connectors with categories
    $results = $wpdb->get_results("
        SELECT c.id, c.name, c.image, GROUP_CONCAT(cat.name ORDER BY cat.name ASC) as categories
        FROM $connector_table c
        LEFT JOIN $connector_category_table cc ON c.id = cc.connector_id
        LEFT JOIN $category_table cat ON cc.category_id = cat.id
        GROUP BY c.id
    ", ARRAY_A);

    if (empty($results)) {
        return new WP_Error('no_connectors', 'No connectors found', array('status' => 404));
    }

    // Format the results
    foreach ($results as &$result) {
        $result['categories'] = array_filter(explode(',', $result['categories']));
    }

    return $results;
}

// Callback function to get integration details
function apigenie_get_integration($data) {
    global $wpdb;
    $integration_table = $wpdb->prefix . 'api_genie_integrations';
    $connector_table = $wpdb->prefix . 'api_genie_connectors';

    $connector1_name = sanitize_text_field($data['connector1_name']);
    $connector2_name = sanitize_text_field($data['connector2_name']);

    $sql = $wpdb->prepare(
        "SELECT 
            c1.name as connector1_name, c1.image as connector1_image, 
            c2.name as connector2_name, c2.image as connector2_image, 
            i.description 
        FROM $integration_table i
        JOIN $connector_table c1 ON i.connector1_id = c1.id
        JOIN $connector_table c2 ON i.connector2_id = c2.id
        WHERE (
            (c1.name = %s AND c2.name = %s) OR
            (c1.name = %s AND c2.name = %s)
        ) AND i.is_published = true",
        $connector1_name, $connector2_name,
        $connector2_name, $connector1_name
    );

    $result = $wpdb->get_row($sql, ARRAY_A);

    if(!$result) {
        return new WP_Error('no_integration', 'No integration found for the given connectors', array('status' => 404));
    }

    // Determine which is connector1 and which is connector2
    $is_connector1_first = ($result['connector1_name'] === $connector1_name && $result['connector2_name'] === $connector2_name);
    
    // Format the result based on which connector should be first
    $formatted_result = array(
        'connector_1' => array(
            'name' => $is_connector1_first ? $result['connector1_name'] : $result['connector2_name'],
            'image' => $is_connector1_first ? $result['connector1_image'] : $result['connector2_image']
        ),
        'connector_2' => array(
            'name' => $is_connector1_first ? $result['connector2_name'] : $result['connector1_name'],
            'image' => $is_connector1_first ? $result['connector2_image'] : $result['connector1_image']
        ),
        'description' => $result['description']
    );

    return $formatted_result;
}

// Callback function to get categories with at least one connector
function apigenie_get_categories_notempty() {
    global $wpdb;
    $category_table = $wpdb->prefix . 'api_genie_categories';
    $connector_table = $wpdb->prefix . 'api_genie_connectors'; // Assuming this is the table name for connectors

    // Get categories with at least one connector
    $results = $wpdb->get_results("
        SELECT DISTINCT cat.name
        FROM $category_table cat
        JOIN $connector_table con ON cat.id = con.category_id
    ", ARRAY_A);

    if (empty($results)) {
        return new WP_Error('no_categories', 'No categories found with connectors', array('status' => 404));
    }

    // Extract category names
    $categories = array_map(function($item) {
        return $item['name'];
    }, $results);

    return $categories;
}


// Callback function to get all categories
function apigenie_get_categories_all() {
    global $wpdb;
    $category_table = $wpdb->prefix . 'api_genie_categories';

    $results = $wpdb->get_results("
        SELECT name
        FROM $category_table
    ", ARRAY_A);

    if (empty($results)) {
        return new WP_Error('no_categories', 'No categories found', array('status' => 404));
    }

    // Extract category names
    $categories = array_map(function($item) {
        return $item['name'];
    }, $results);

    return $categories;
}
