<?php

// Marketo access credentials — copy config.example.php to config.php and fill in.
$config = require __DIR__ . '/../config.php';
$host = $config['host'];
$clientId = $config['client_id'];
$clientSecret = $config['client_secret'];

// Function to authenticate and get access token
function authenticate($host, $clientId, $clientSecret) {
    $url = $host . "/identity/oauth/token?grant_type=client_credentials&client_id=" . $clientId . "&client_secret=" . $clientSecret;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    $response = json_decode($response);
    return $response->access_token;
}

// Function to get email mandatory fields (preHeader and subject)
function getEmailById($host, $accessToken, $emailId) {
    $url = $host . "/rest/asset/v1/email/" . $emailId . ".json?access_token=" . $accessToken;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Function to get email full content (HTML)
function getEmailFullContent($host, $accessToken, $emailId) {
    $url = $host . "/rest/asset/v1/email/" . $emailId . "/fullContent.json?access_token=" . $accessToken;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Main script
if (isset($_GET['emailId'])) {
    $emailId = intval($_GET['emailId']); // Get email ID from URL parameter and ensure it's an integer

    $accessToken = authenticate($host, $clientId, $clientSecret);

    // Get email by ID
    $emailDetails = getEmailById($host, $accessToken, $emailId);

    if (isset($emailDetails['result'][0])) {
        $email = $emailDetails['result'][0];
        $from = isset($email['fromName']['value']) ? $email['fromName']['value'] : 'N/A';
        $fromEmail = isset($email['fromEmail']['value']) ? $email['fromEmail']['value'] : 'N/A';
        $replyTo = isset($email['replyEmail']['value']) ? $email['replyEmail']['value'] : 'N/A';
        $subject = isset($email['subject']['value']) ? $email['subject']['value'] : 'N/A';
        $preHeader = isset($email['preHeader']) ? $email['preHeader'] : 'N/A';

        // Display the required fields with labels
        echo "<p><strong>From:</strong> " . htmlspecialchars($from) . "</p>";
        echo "<p><strong>From Email:</strong> " . htmlspecialchars($fromEmail) . "</p>";
        echo "<p><strong>Reply To:</strong> " . htmlspecialchars($replyTo) . "</p>";
        echo "<p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>";
        echo "<p><strong>PreHeader:</strong> " . htmlspecialchars($preHeader) . "</p>";
    } else {
        echo "Email details not found.<br>";
    }

    // Get email full content
    $emailContent = getEmailFullContent($host, $accessToken, $emailId);

    if (isset($emailContent['result'][0])) {
        $htmlContent = $emailContent['result'][0]['content'];
        echo $htmlContent; // Output the HTML content directly
    } else {
        echo "Email content not found.<br>";
    }
} else {
    echo "No email ID provided.<br>";
}
?>

<!-- Add jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Add the checkbox to the top of the page -->
<div style="position: fixed; top: 10px; left: 10px; z-index: 1000;">
    <label>
        <input type="checkbox" id="showAltTextLinks"> Show Alt Text and Links
    </label>
</div>

<!-- jQuery script to handle the checkbox state and display the floating box -->
<script>
$(document).ready(function() {
    $('#showAltTextLinks').change(function() {
        if ($(this).is(':checked')) {
            $('img, a').each(function() {
                var altText = $(this).is('img') ? $(this).attr('alt') : '';
                var linkText = $(this).is('a') ? $(this).attr('href') : '';
                var displayText = altText || linkText;

                if (displayText) {
                    var offset = $(this).offset();
                    var width = $(this).width();
                    var height = $(this).height();

                    var infoBox = $('<div class="info-box">' + displayText + '</div>').css({
                        position: 'absolute',
                        top: offset.top + height / 2,
                        left: offset.left + width / 2,
                        transform: 'translate(-50%, -50%)',
                        background: 'rgba(0, 0, 0, 0.7)',
                        color: '#fff',
                        padding: '5px',
                        borderRadius: '5px',
                        zIndex: 9999
                    });

                    $('body').append(infoBox);
                }
            });
        } else {
            $('.info-box').remove();
        }
    });
});
</script>

<style>
.info-box {
    pointer-events: none;
}
</style>