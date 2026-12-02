<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); managerOnly(); $input = jsonInput();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
$q = db()->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)');
$q->execute([trim((string)$input['name']), trim((string)$input['email']), password_hash((string)$input['password'], PASSWORD_DEFAULT), $input['role'] === 'manager' ? 'manager' : 'employee']);
jsonResponse(['message' => 'User created.'], 201);
