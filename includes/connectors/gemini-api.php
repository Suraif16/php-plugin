<?php
// Function to retrieve the API key from the database
function get_gemini_api_key() {
    return get_option('gemini_api_key');
}

function call_gemini_api_for_integration($new_connector_name, $new_connector_description, $other_connector_name, $other_connector_description) {

    $apiKey = get_gemini_api_key();
    
    // Define the API URL with the key
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";

    $postData = json_encode([
        "contents" => [
            [
                "parts" => [
                    ["text" => "Create a detailed integration description between '{$new_connector_name}' (description: '{$new_connector_description}') and '{$other_connector_name}' (description: '{$other_connector_description}') using API Genie. The description should be approximately 200 words, including the benefits and features of integrating these two different connectors, how they complement each other, the supported actions (e.g., Create, Update, Delete for Orders, Products, Inventory), and the ease of setup. Highlight any unique advantages and how API Genie facilitates seamless interaction between these systems. Ensure the description is clear, informative, and well-rounded. Give me the content without any text-formatting so that output from you won't have any asterisk mark used to bold the text"]
                    ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.9,
            "topK" => 1,
            "topP" => 1,
            "maxOutputTokens" => 2000,
            "stopSequences" => []
        ],
        "safetySettings" => [
            [
                "category" => "HARM_CATEGORY_HARASSMENT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_HATE_SPEECH",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_SEXUALLY_EXPLICIT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_DANGEROUS_CONTENT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($postData)
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);

    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        return $responseData['candidates'][0]['content']['parts'][0]['text'];
    } else {
        return "No generated text found.";
    }
}

function call_gemini_api_for_self_integration($new_connector_name, $new_connector_description) {
    $apiKey = get_gemini_api_key();

    // Define the API URL with the key
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";

    $postData = json_encode([
        "contents" => [
            [
                "parts" => [
                    ["text" => "Create a detailed integration description for connecting two instances of the same connector, specifically '{$new_connector_name}' (description: '{$new_connector_description}'). The description should be approximately 200 words, outlining the benefits, features, and functionalities of integrating these two instances using API Genie. Include specific use cases, supported actions, and the ease of setup. Highlight how this integration enhances functionality and streamlines operations, and ensure the description is comprehensive and clear. Give me the content without any text-formatting so that output from you won't have any asterisk mark used to bold the text"]
                    ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.9,
            "topK" => 1,
            "topP" => 1,
            "maxOutputTokens" => 2000,
            "stopSequences" => []
        ],
        "safetySettings" => [
            [
                "category" => "HARM_CATEGORY_HARASSMENT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_HATE_SPEECH",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_SEXUALLY_EXPLICIT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ],
            [
                "category" => "HARM_CATEGORY_DANGEROUS_CONTENT",
                "threshold" => "BLOCK_ONLY_HIGH"
            ]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($postData)
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);

    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        return $responseData['candidates'][0]['content']['parts'][0]['text'];
    } else {
        return "No generated text found.";
    }
}
?>