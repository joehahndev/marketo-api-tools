<?php
// Simple image proxy for bypassing CORS constraints in html2canvas
if (isset($_GET['action']) && $_GET['action'] === 'proxy' && isset($_GET['url'])) {
    $url = $_GET['url'];
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $data = curl_exec($ch);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        
        if ($data) {
            header("Access-Control-Allow-Origin: *");
            header("Content-Type: " . $contentType);
            header("Cache-Control: max-age=3600");
            echo $data;
            exit;
        }
    }
    http_response_code(404);
    echo "Image not found.";
    exit;
}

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
    return isset($response->access_token) ? $response->access_token : null;
}

// Function to get email full content (HTML)
function getEmailFullContent($host, $accessToken, $emailId) {
    if (!$accessToken) return null;
    $url = $host . "/rest/asset/v1/email/" . $emailId . "/fullContent.json?access_token=" . $accessToken;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

$emailContentHTML = "";
$errorMsg = "";

// Process the form submission
if (isset($_GET['emailId']) && !empty($_GET['emailId'])) {
    $emailId = intval($_GET['emailId']);
    $accessToken = authenticate($host, $clientId, $clientSecret);
    
    if ($accessToken) {
        $emailContent = getEmailFullContent($host, $accessToken, $emailId);
        if (isset($emailContent['result'][0]['content'])) {
            $emailContentHTML = $emailContent['result'][0]['content'];
        } else {
            $errorMsg = "Email content not found for ID: " . $emailId . ". It may not exist or cannot be accessed.";
        }
    } else {
        $errorMsg = "Authentication with Marketo failed. Check credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email to PDF Generator</title>
    <!-- Modern Typography: Google Fonts (Outfit) -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- html2pdf.js for client-side pixel-perfect PDF rendering -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        :root {
            --bg-grad-1: #0f172a;
            --bg-grad-2: #1e1b4b;
            --surface: rgba(30, 41, 59, 0.75);
            --primary: #818cf8;
            --primary-hover: #6366f1;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
        }

        body {
            margin: 0;
            padding: 2rem;
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--bg-grad-1) 0%, var(--bg-grad-2) 100%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin-top: 2rem;
            z-index: 10;
        }

        .glass-card {
            background: var(--surface);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.6);
        }

        h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2.8rem;
            font-weight: 600;
            background: linear-gradient(to right, #818cf8, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.02em;
        }

        p.subtitle {
            color: var(--text-dim);
            margin-bottom: 2.5rem;
            font-weight: 300;
            font-size: 1.1rem;
        }

        .form-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        input[type="number"] {
            flex: 1;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: var(--text-main);
            padding: 1.1rem 1.5rem;
            border-radius: 12px;
            font-size: 1.1rem;
            outline: none;
            transition: all 0.3s ease;
            font-family: 'Outfit', sans-serif;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }

        input[type="number"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(129, 140, 248, 0.15), inset 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Remove number spinners from inputs */
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; 
            margin: 0; 
        }

        button.btn-primary {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 1.1rem 2.2rem;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Outfit', sans-serif;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.2);
        }

        button.btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3);
        }

        button.btn-primary:active {
            transform: translateY(0);
        }

        .error {
            color: #fca5a5;
            background: rgba(239, 68, 68, 0.15);
            padding: 1rem;
            border-radius: 12px;
            margin-top: 1.5rem;
            border: 1px solid rgba(239, 68, 68, 0.2);
            font-weight: 400;
            font-size: 1rem;
        }

        /* Success / Preview Area */
        .preview-area {
            margin-top: 4rem;
            width: 100%;
            max-width: 900px;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            z-index: 10;
        }

        .preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 0.5rem;
        }
        
        .preview-header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 500;
            color: #e2e8f0;
        }

        .iframe-container {
            width: 100%;
            background: #ffffff;  /* Emails expect standard white background */
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            /* Email standard width is often 600px, centering helps maintain fidelity but we'll let iframe flex */
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        iframe {
            width: 100%;
            height: 700px;
            border: none;
            display: block;
        }

        /* Loading Overlay overlay */
        #loadingOverlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease;
        }

        #loadingOverlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s cubic-bezier(0.5, 0, 0.5, 1) infinite;
            margin-bottom: 1.5rem;
        }

        @keyframes spin { 100% { transform: rotate(360deg); } }

        .loading-text {
            font-size: 1.5rem;
            font-weight: 500;
            margin: 0 0 0.5rem 0;
        }
        
        .loading-subtext {
            color: var(--text-dim);
            margin: 0;
            font-size: 1rem;
        }
        
        /* Subtle background decoration */
        .bg-glow {
            position: fixed;
            top: -10%; left: -10%;
            width: 50%; height: 50%;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
            z-index: 0;
            pointer-events: none;
        }
        
        .bg-glow-2 {
            position: fixed;
            bottom: -10%; right: -10%;
            width: 50%; height: 50%;
            background: radial-gradient(circle, rgba(192, 132, 252, 0.15) 0%, transparent 70%);
            z-index: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <div class="bg-glow"></div>
    <div class="bg-glow-2"></div>

    <!-- Active Loading Overlay for PDF generation -->
    <div id="loadingOverlay">
        <div class="spinner"></div>
        <h2 class="loading-text">Generating Pixel Perfect PDF...</h2>
        <p class="loading-subtext">Optimizing design, images, and dimensions.</p>
    </div>

    <div class="container">
        <div class="glass-card">
            <h1>Email to PDF Generator</h1>
            <p class="subtitle">Convert any Marketo Email ID into a high-fidelity PDF document</p>
            
            <form method="GET" action="">
                <div class="form-group">
                    <input type="number" name="emailId" id="emailIdInput" placeholder="Enter Marketo Email ID (e.g. 1957)" required value="<?php echo isset($_GET['emailId']) ? htmlspecialchars($_GET['emailId']) : ''; ?>">
                    <button type="submit" class="btn-primary">Fetch Email</button>
                </div>
            </form>

            <?php if (!empty($errorMsg)): ?>
                <div class="error"><?php echo htmlspecialchars($errorMsg); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Render Email Content if available -->
    <?php if (!empty($emailContentHTML)): ?>
        <div class="preview-area">
            <div class="preview-header">
                <h2>Email Preview (ID: <?php echo htmlspecialchars($emailId); ?>)</h2>
                <button id="downloadBtn" class="btn-primary">
                    <svg style="width:18px;height:18px;vertical-align:text-bottom;margin-right:6px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Export to PDF
                </button>
            </div>
            
            <div class="iframe-container">
                <!-- Using an iframe completely isolates the email CSS from our site's CSS -->
                <iframe id="emailPreview" srcdoc="<?php echo htmlspecialchars($emailContentHTML, ENT_QUOTES, 'UTF-8'); ?>"></iframe>
            </div>
        </div>

        <script>
            document.getElementById('downloadBtn').addEventListener('click', async function() {
                const overlay = document.getElementById('loadingOverlay');
                overlay.classList.add('active');

                try {
                    const iframe = document.getElementById('emailPreview');
                    const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                    
                    // 1. Process standard <img> tags via local PHP CORS proxy
                    const images = iframeDoc.querySelectorAll('img');
                    for(let img of images) {
                        if(img.src && !img.src.startsWith('data:')) {
                            try {
                                const response = await fetch(`?action=proxy&url=${encodeURIComponent(img.src)}`);
                                if(response.ok) {
                                    const blob = await response.blob();
                                    const reader = new FileReader();
                                    await new Promise((resolve) => {
                                        reader.onloadend = () => {
                                            img.src = reader.result;
                                            resolve();
                                        };
                                        reader.readAsDataURL(blob);
                                    });
                                }
                            } catch(e) { console.warn('Proxy failed for img', img.src); }
                        }
                    }

                    // 2. Process background="..." attributes on layout tables
                    const bgElements = iframeDoc.querySelectorAll('[background]');
                    for(let el of bgElements) {
                        let bgUrl = el.getAttribute('background');
                        if(bgUrl && !bgUrl.startsWith('data:')) {
                            try {
                                const response = await fetch(`?action=proxy&url=${encodeURIComponent(bgUrl)}`);
                                if(response.ok) {
                                    const blob = await response.blob();
                                    const reader = new FileReader();
                                    await new Promise((resolve) => {
                                        reader.onloadend = () => {
                                            el.setAttribute('background', reader.result);
                                            resolve();
                                        };
                                        reader.readAsDataURL(blob);
                                    });
                                }
                            } catch(e) { console.warn('Proxy failed for bg', bgUrl); }
                        }
                    }

                    // 3. Process inline CSS style="background-image: url(...)" 
                    const elsWithStyle = iframeDoc.querySelectorAll('[style*="background-image"]');
                    for(let el of elsWithStyle) {
                        let style = el.getAttribute('style');
                        let match = style.match(/background-image:\s*url\s*\(\s*['"]?(http[^'"\)]+)['"]?\s*\)/i);
                        if(match && match[1]) {
                            let imgUrl = match[1];
                            try {
                                const response = await fetch(`?action=proxy&url=${encodeURIComponent(imgUrl)}`);
                                if(response.ok) {
                                    const blob = await response.blob();
                                    const reader = new FileReader();
                                    await new Promise((resolve) => {
                                        reader.onloadend = () => {
                                            let newStyle = style.replace(imgUrl, reader.result);
                                            el.setAttribute('style', newStyle);
                                            resolve();
                                        };
                                        reader.readAsDataURL(blob);
                                    });
                                }
                            } catch(e) { console.warn('Proxy failed for CSS bg', imgUrl); }
                        }
                    }

                    // Give DOM a frame to rapidly swap the src's to base-64
                    await new Promise(r => setTimeout(r, 150));

                    const elementToRender = iframeDoc.documentElement; 
                    const contentWidth = iframeDoc.body.scrollWidth || 600;
                    const contentHeight = iframeDoc.body.scrollHeight || 1200;

                    const opt = {
                        margin:       [0, 0, 0, 0],
                        filename:     `Email_${<?php echo $emailId; ?>}.pdf`,
                        image:        { type: 'jpeg', quality: 1.0 },
                        html2canvas:  { 
                            scale: 2, 
                            useCORS: true, 
                            letterRendering: true,
                            backgroundColor: '#ffffff'
                        },
                        jsPDF: { 
                            unit: 'px', 
                            format: [contentWidth, contentHeight],
                            orientation: contentWidth > contentHeight ? 'landscape' : 'portrait',
                            hotfixes: ['px_scaling']
                        }
                    };

                    await html2pdf().set(opt).from(elementToRender).save();
                } catch (err) {
                    console.error('PDF Generation Error:', err);
                    alert('Ran into an issue while generating the PDF. See console for details.');
                } finally {
                    overlay.classList.remove('active');
                }
            });
            
            // Auto focus input if it's empty
            document.addEventListener("DOMContentLoaded", () => {
                if(!document.getElementById('emailIdInput').value) {
                    document.getElementById('emailIdInput').focus();
                }
            });
        </script>
    <?php endif; ?>

</body>
</html>
