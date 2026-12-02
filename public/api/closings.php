<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); $user = managerOnly(); $input = jsonInput(); $db = db();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
$date = (string)$input['date']; $q = $db->prepare('SELECT COALESCE(SUM(total),0) FROM sales WHERE sale_date=?'); $q->execute([$date]); $total = (float)$q->fetchColumn();
$cash = (float)$input['cash_counted']; $q = $db->prepare('INSERT INTO cash_closings (user_id,closing_date,sales_total,cash_counted,difference,observations) VALUES (?,?,?,?,?,?)');
$q->execute([$user['id'], $date, $total, $cash, $cash - $total, trim((string)($input['observations'] ?? ''))]);
jsonResponse(['message' => 'Cash closing recorded.', 'sales_total' => $total, 'difference' => $cash - $total], 201);
