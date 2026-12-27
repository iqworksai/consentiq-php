<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$body = (string) file_get_contents('php://input');

if ($path === '/slow' || str_contains($body, '"token":"slow"')) {
    usleep(700_000);
    echo '{}';
    return true;
}
if ($path === '/huge') {
    echo str_repeat('a', 10 * 1024 * 1024 + 1);
    return true;
}
if ($path === '/redirect') {
    header('Location: /echo', true, 302);
    return true;
}
http_response_code(201);
header('Content-Type: application/json');
header('Idempotent-Replayed: true');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'test' => $_SERVER['HTTP_X_TEST'] ?? null,
    'body' => $body,
]);
return true;
