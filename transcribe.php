<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['success'=>false,'error'=>'Method not allowed']);
if (!isset($_FILES['audio'])) respond(400, ['success'=>false,'error'=>'לא התקבל קובץ שמע']);
$f = $_FILES['audio'];
if ($f['error'] !== UPLOAD_ERR_OK) respond(400, ['success'=>false,'error'=>'העלאת הקובץ נכשלה: '.$f['error']]);
if ($f['size'] < 1 || $f['size'] > 50*1024*1024) respond(413, ['success'=>false,'error'=>'גודל הקובץ חייב להיות עד 50MB']);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$allowed = ['audio/wav','audio/x-wav','audio/mpeg','audio/mp3','audio/ogg','audio/mp4','audio/x-m4a','audio/webm','application/octet-stream'];
if (!in_array($mime, $allowed, true)) respond(415, ['success'=>false,'error'=>'סוג הקובץ אינו נתמך: '.$mime]);
$ch = curl_init('http://127.0.0.1:8011/transcribe');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => ['file' => new CURLFile($f['tmp_name'], $mime, basename($f['name']))],
    CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 1800
]);
$body = curl_exec($ch); $curlError = curl_error($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($body === false) respond(502, ['success'=>false,'error'=>'לא ניתן להתחבר למנוע התמלול','details'=>$curlError]);
$data = json_decode($body, true);
if ($status !== 200 || !is_array($data) || empty($data['success'])) respond(502, ['success'=>false,'error'=>$data['detail'] ?? 'שירות התמלול החזיר שגיאה']);
respond(200, $data);
