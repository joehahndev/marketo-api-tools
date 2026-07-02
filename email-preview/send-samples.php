<?php

// Marketo credentials — copy config.example.php to config.php and fill in.
$config = require __DIR__ . '/../config.php';
$clientId = $config['client_id'];
$clientSecret = $config['client_secret'];
$identityUrl = $config['host'] . '/identity/oauth/token';
$restUrl = $config['host'] . '/rest';

// Function to get access token
function getAccessToken($clientId, $clientSecret, $identityUrl) {
    $url = $identityUrl . '?grant_type=client_credentials&client_id=' . $clientId . '&client_secret=' . $clientSecret;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = json_decode(curl_exec($ch));
    curl_close($ch);

    if (isset($response->access_token)) {
        return $response->access_token;
    } else {
        exit('Failed to obtain access token.');
    }
}

// Function to fetch emails updated in the last 7 days
function getEmailsEditedLastSevenDays($accessToken, $restUrl) {
    $sevenDaysAgo = date('Y-m-d', strtotime('-7 days')) . 'T00:00:00Z';
    $url = $restUrl . '/asset/v1/emails.json?access_token=' . $accessToken . '&filterType=updatedAt&filterValues=' . $sevenDaysAgo . '&maxReturn=200';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($response['success']) && $response['success']) {
        return $response['result'];
    } else {
        exit('Failed to fetch emails.');
    }
}

// Function to send a sample email
function sendSampleEmail($accessToken, $emailId, $restUrl) {
    $url = $restUrl . "/asset/v1/email/$emailId/sendSample.json";
    $postData = [
        'access_token' => $accessToken,
        //'personId' => '12850707', 
        // This might need to be a specific Marketo lead ID in some setups
        'sendTo' => $config['sample_recipient']
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($response['success']) && $response['success']) {
        echo "Sample email for ID $emailId sent successfully.\n";
    } else {
        echo "Failed to send sample email for ID $emailId.\n";
    }
}

// Main execution
$accessToken = getAccessToken($clientId, $clientSecret, $identityUrl);
$emails = getEmailsEditedLastSevenDays($accessToken, $restUrl);

// Send a sample for each email
foreach ($emails as $email) {
    sendSampleEmail($accessToken, $email['id'], $restUrl);
}

?>
