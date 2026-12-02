<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/AuthService.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); $input = jsonInput();
$user = (new AuthService(db()))->login(trim((string)($input['email'] ?? '')), (string)($input['password'] ?? ''));
if (!$user) jsonResponse(['error' => 'Invalid credentials'], 401);
session_regenerate_id(true); $_SESSION['user'] = $user; jsonResponse(['user' => $user]);
