<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opening Hidaya App...</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .container {
            text-align: center;
            padding: 20px;
        }
        .loader {
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .message {
            font-size: 18px;
            margin: 20px 0;
        }
        .store-button {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 25px;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .store-button:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="loader"></div>
        <div class="message">Opening Hidaya App...</div>
        <p>If the app doesn't open automatically, tap the button below:</p>
        <a href="{{ $storeUrl }}" class="store-button">
            @if($isAndroid)
                Open in Play Store
            @else
                Open in App Store
            @endif
        </a>
    </div>

    <script>
        (function() {
            // Track if user left the page (app opened)
            var appOpened = false;
            var timeout;
            var startTime = Date.now();
            var deepLink = "{{ $appDeepLink }}";
            var storeUrl = "{{ $storeUrl }}";
            
            @if($isIOS)
                // For iOS: Use ONLY iframe approach to avoid "invalid URL" error in all Safari versions
                // This is critical for older iOS versions (18.6.2 and below) that show errors on direct navigation
                
                var iframe = document.createElement('iframe');
                iframe.style.border = 'none';
                iframe.style.width = '1px';
                iframe.style.height = '1px';
                iframe.style.position = 'absolute';
                iframe.style.top = '-9999px';
                
                // Add error handler to suppress any errors
                iframe.onerror = function() {
                    // Silently fail - this is expected if app is not installed
                    return true;
                };
                
                document.body.appendChild(iframe);
                
                // Try to open the app via iframe
                setTimeout(function() {
                    try {
                        iframe.src = deepLink;
                    } catch(e) {
                        // Silently catch any errors
                    }
                }, 100);
                
                // Set timeout to redirect to App Store if app didn't open
                // Using longer timeout (2.5s) to give app enough time to launch
                timeout = setTimeout(function() {
                    // Check if page is still visible (app didn't open)
                    if (!appOpened && !document.hidden) {
                        // Remove the iframe before redirecting
                        try {
                            if (iframe && iframe.parentNode) {
                                iframe.parentNode.removeChild(iframe);
                            }
                        } catch(e) {
                            // Ignore cleanup errors
                        }
                        window.location.href = storeUrl;
                    }
                }, 2500);
            @else
                // For Android: Direct redirect approach works better
                window.location.href = "{{ $appDeepLink }}";
                
                // Redirect to store after 2.5 seconds if still on page
                timeout = setTimeout(function() {
                    if (!appOpened) {
                        window.location.href = "{{ $storeUrl }}";
                    }
                }, 2500);
            @endif
            
            // Detect if user leaves the page (app opened successfully)
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    appOpened = true;
                    clearTimeout(timeout);
                }
            });
            
            window.addEventListener('pagehide', function() {
                appOpened = true;
                clearTimeout(timeout);
            });
            
            window.addEventListener('blur', function() {
                // Only consider blur if it happens quickly (likely app opening)
                if (Date.now() - startTime < 3000) {
                    appOpened = true;
                    clearTimeout(timeout);
                }
            });
            
            window.addEventListener('focus', function() {
                // If user returns to page, they likely dismissed app or it's not installed
                // Clear the timeout to prevent redirect if they manually went to store
                if (Date.now() - startTime > 3000) {
                    clearTimeout(timeout);
                }
            });
        })();
    </script>
</body>
</html>
