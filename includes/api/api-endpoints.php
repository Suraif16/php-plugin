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
}

add_action('rest_api_init', 'apigenie_register_rest_routes');

// Callback function to get connectors
function apigenie_get_connectors() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_connectors';

    $results = $wpdb->get_results("SELECT name, image FROM $table_name", ARRAY_A);
    if(empty($results)) {
        return new WP_Error('no_connectors', 'No connectors found', array('status' => 404));
    }

    return $results;
}

// Callback function to get integration details
function apigenie_get_integration($data) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'api_genie_integrations';
    $connectors_table = $wpdb->prefix . 'api_genie_connectors';

    $connector1_name = sanitize_text_field($data['connector1_name']);
    $connector2_name = sanitize_text_field($data['connector2_name']);

    $sql = $wpdb->prepare(
        "SELECT 
            c1.name as connector1_name, c1.image as connector1_image, 
            c2.name as connector2_name, c2.image as connector2_image, 
            i.description 
        FROM $table_name i
        JOIN $connectors_table c1 ON i.connector1_id = c1.id
        JOIN $connectors_table c2 ON i.connector2_id = c2.id
        WHERE c1.name = %s AND c2.name = %s",
        $connector1_name, $connector2_name
    );

    $result = $wpdb->get_row($sql, ARRAY_A);

    if(!$result) {
        return new WP_Error('no_integration', 'No integration found for the given connectors', array('status' => 404));
    }

    return $result;
}
