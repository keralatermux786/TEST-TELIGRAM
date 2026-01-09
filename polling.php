<?php
// polling.php - simple long-polling bot using getUpdates
// Run from CLI: php polling.php
// Configure TELEGRAM_BOT_TOKEN env var or replace the placeholder.

$token = getenv('TELEGRAM_BOT_TOKEN') ?: 'YOUR_BOT_TOKEN_HERE';
$offsetFile = __DIR__ . '/offset.txt';
$offset = 0;
if (file_exists($offsetFile)) {
    $offset = (int)trim(file_get_contents($offsetFile));
}

function apiRequest(string $token, string $method, array $params = [])
{
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if (!empty($params)) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    $res = curl_exec($ch);
    if ($res === false) {
        echo 'CURL error: ' . curl_error($ch) . PHP_EOL;
        curl_close($ch);
        return null;
    }
    curl_close($ch);
    return json_decode($res, true);
}

echo "Starting polling loop. Press Ctrl+C to stop.\n";
while (true) {
    $resp = apiRequest($token, 'getUpdates', ['offset' => $offset + 1, 'timeout' => 30]);
    if (!$resp || !isset($resp['result'])) {
        // small sleep to avoid hot loop on error
        sleep(1);
        continue;
    }
    foreach ($resp['result'] as $update) {
        $offset = max($offset, $update['update_id']);
        // simple message handling
        if (isset($update['message'])) {
            $m = $update['message'];
            $chat_id = $m['chat']['id'];
            $text = $m['text'] ?? '';
            if (strpos($text, '/start') === 0) {
                api
