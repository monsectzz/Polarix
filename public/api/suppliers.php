<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); managerOnly(); $input = jsonInput();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
$q = db()->prepare('INSERT INTO suppliers (name,phone,email) VALUES (?,?,?)');
$q->execute([trim((string)$input['name']), trim((string)$input['phone']), trim((string)($input['email'] ?? ''))]);
jsonResponse(['message' => 'Supplier created.'], 201);
