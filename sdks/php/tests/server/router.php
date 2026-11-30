<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

// A tiny local API for CurlSenderTest: /ok answers JSON, /error a problem, /moved a redirect, /echo
// what it was sent.
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : '/';
header('X-Request-Id: req_local');
if ($path === '/moved') {
    header('Location: http://127.0.0.1:9/elsewhere', true, 302);

    return;
}

header('Content-Type: application/json');
if ($path === '/error') {
    http_response_code(402);
    echo json_encode(['code' => 'insufficient_credits', 'title' => 'Insufficient credits', 'request_id' => 'req_1']);

    return;
}

echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'expect' => $_SERVER['HTTP_EXPECT'] ?? null,
    'body' => file_get_contents('php://input'),
]);
