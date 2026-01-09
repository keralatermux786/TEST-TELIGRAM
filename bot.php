
<?php
// bot.php - Telegram webhook handler (place on an HTTPS-enabled webserver)
//
// Configure your bot token either by replacing the placeholder below or
// set the environment variable TELEGRAM_BOT_TOKEN before running.
$token = getenv('TELEGRAM_BOT_TOKEN') ?: 'YOUR_BOT_TOKEN_HERE';

// Optional secret-token validation. Set when you call setWebhook with secret_token.
$secret_token = getenv('TELEGRAM_SECRET_TOKEN') ?: ''; // e.g. 'my-secret-token'

$input = file_get_contents('php://input');
if (!$input) {
    http_response_code(400);
    echo 'no input';
    exit;
}

// Optional: validate secret token header if you configured it in setWebhook
if ($secret_token) {
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        // fallback for some PHP setups
        foreach ($_SERVER as $k => $v) {
            if (strpos($k, 'HTTP_') === 0) {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($k, 5)))))] = $v;
            }
        }
    }
    $h = $headers['X-Telegram-Bot-Api-Secret-Token'] ?? $headers['x-telegram-bot-api-secret-token'] ?? null;
    if ($h === null || $h !== $secret_token) {
        http_response_code(403);
        echo 'forbidden';
        exit;
    }
}

$update = json_decode($input, true);
if (!$update) {
    http_response_code(400);
    echo 'invalid json';
    exit;
}

function apiRequest(string $token, string $method, array $params = [])
{
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $res = curl_exec($ch);
    if ($res === false) {
        error_log('CURL error: ' . curl_error($ch));
        curl_close($ch);
        return null;
    }
    curl_close($ch);
    return json_decode($res, true);
}

// Simple handlers: /start, /help, /echo and a default echo-back
if (isset($update['message'])) {
    $msg = $update['message'];
    $chat_id = $msg['chat']['id'];
    $text = $msg['text'] ?? '';

    if (strpos($text, '/start') === 0) {
        apiRequest($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text' => "Hello! I'm a PHP bot. Send me text and I'll echo it back.\nTry /help or /echo hello"
        ]);
    } elseif (strpos($text, '/help') === 0) {
        apiRequest($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text' => "/start - welcome\n/help - this help\n/echo <text> - I will echo the text"
        ]);
    } elseif (preg_match('/^\/echo\s+(.+)/s', $text, $m)) {
        apiRequest($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text' => $m[1]
        ]);
    } else {
        apiRequest($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text' => "You said: " . ($text ?: '[non-text message]'),
        ]);
    }
}

// Respond to Telegram server that we handled the update
http_response_code(200);
echo 'ok';
