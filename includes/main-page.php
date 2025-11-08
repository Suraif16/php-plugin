<?php
function apigenie_plugin_main_page() {
    $error_message = '';
    $expected_length = 39;

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['gemini_api_key'])) {
        $api_key = sanitize_text_field($_POST['gemini_api_key']);
        
        if (strlen($api_key) != $expected_length) {
            $error_message = 'Gemini AI API key must be exactly ' . $expected_length . ' characters long.';
        } else {
            update_option('gemini_api_key', $api_key); //saves the API key as "gemini_api_key" in the "wp_options" table
        }
    }

    $api_key = get_option('gemini_api_key', '');

    // Fetch counts for dashboard
    global $wpdb;
    $connectors_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}api_genie_connectors");
    $integrations_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}api_genie_integrations");
    $categories_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}api_genie_categories");

    echo '<div class="wrap">';
    echo '<h1>Welcome to the API Genie Plugin</h1>';

    // Display error message
    if ($error_message) {
        echo '<div class="notice notice-error"><p>' . esc_html($error_message) . '</p></div>';
    }

    echo '<form method="POST" class="apigenie-api-form">';
    echo '<h2 class="title">Gemini API Key</h2>';
    if ($api_key) {
        echo '<p><label for="gemini_api_key">Edit API Key:</label></p>';
    } else {
        echo '<p><label for="gemini_api_key">Enter API Key:</label></p>';
    }
    echo '<input type="text" name="gemini_api_key" id="gemini_api_key" value="' . esc_attr($api_key) . '" class="regular-text">';
    echo '<p><input type="submit" value="Save API Key" class="button button-primary"></p>';
    echo '</form>';

    // Dashboard with cards
    echo '<h2 class="title">Dashboard</h2>';
    echo '<div class="card-container">';
    
    echo '<div class="card">';
    echo '<h3>Connectors</h3>';
    echo '<p><strong>' . esc_html($connectors_count) . '</strong></p>';
    echo '</div>';

    echo '<div class="card">';
    echo '<h3>Integrations</h3>';
    echo '<p><strong>' . esc_html($integrations_count) . '</strong></p>';
    echo '</div>';

    echo '<div class="card">';
    echo '<h3>Categories</h3>';
    echo '<p><strong>' . esc_html($categories_count) . '</strong></p>';
    echo '</div>';
    
    echo '</div>';
    echo '</div>';
}
?>
