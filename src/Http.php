<?php
declare(strict_types=1);

function jsonInput(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : $_POST;
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function currentUser(): array
{
    if (empty($_SESSION['user'])) jsonResponse(['error' => 'Authentication required'], 401);
    return $_SESSION['user'];
}

function managerOnly(): array
{
    $user = currentUser();
    if (($user['role'] ?? '') !== 'manager') jsonResponse(['error' => 'A manager account is required'], 403);
    return $user;
}
