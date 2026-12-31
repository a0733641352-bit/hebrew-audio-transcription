<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/health') {
    header('Content-Type: application/json');
    echo '{"status":"ok"}';
    return true;
}
if (preg_match('#^/files/[a-f0-9]{32}\.txt$#', $path)) {
    $ch = curl_init('http://127.0.0.1:8011'.$path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_TIMEOUT=>30]);
    $response = curl_exec($ch);
    if ($response === false) { http_response_code(502); echo 'Download service unavailable'; return true; }
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    http_response_code($status);
    if (preg_match('/Content-Disposition:.*\r?\n/i', $headers, $m)) header(trim($m[0]));
    header('Content-Type: text/plain; charset=utf-8');
    echo $body;
    curl_close($ch);
    return true;
}
if ($path === '/transcribe.php') return false;
if ($path === '/' || $path === '/index.php') { require __DIR__.'/index.php'; return true; }
http_response_code(404); echo 'Not found'; return true;
