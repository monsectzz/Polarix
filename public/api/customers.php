<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); managerOnly(); $input = jsonInput();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
$q = db()->prepare('INSERT INTO customers_attended (sale_id,attended_at) VALUES (?,CURRENT_DATE)');
$q->execute([(int)$input['sale_id']]); jsonResponse(['message' => 'Attended customer recorded.'], 201);
