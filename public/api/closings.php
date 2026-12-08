<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Http.php';

session_start();
$user = managerOnly();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $date = trim((string)($_GET['date'] ?? ''));
    if ($date !== '') {
        $query = $db->prepare('SELECT COUNT(*) sales_count, COALESCE(SUM(total),0) sales_total FROM sales WHERE sale_date=? AND NOT EXISTS (SELECT 1 FROM cash_closing_sales ccs WHERE ccs.sale_id=sales.id)');
        $query->execute([$date]);
        $pending = $query->fetch();
        jsonResponse(['date' => $date, 'pending_sales_count' => (int)$pending['sales_count'], 'pending_sales_total' => (float)$pending['sales_total']]);
    }
    $closings = $db->query('SELECT c.*, u.name manager_name FROM cash_closings c JOIN users u ON u.id=c.user_id ORDER BY c.closing_date DESC, c.id DESC')->fetchAll();
    jsonResponse(['closings' => $closings]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
$input = jsonInput();
$date = trim((string)($input['date'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) jsonResponse(['error' => 'A valid closing date is required.'], 422);
$cash = (float)($input['cash_counted'] ?? -1);
if ($cash < 0) jsonResponse(['error' => 'Counted cash cannot be negative.'], 422);

try {
    $db->beginTransaction();
    $query = $db->prepare('SELECT s.id, s.total FROM sales s WHERE s.sale_date=? AND NOT EXISTS (SELECT 1 FROM cash_closing_sales ccs WHERE ccs.sale_id=s.id) ORDER BY s.id FOR UPDATE');
    $query->execute([$date]);
    $sales = $query->fetchAll();
    $total = array_reduce($sales, fn(float $sum, array $sale): float => $sum + (float)$sale['total'], 0.0);
    $insert = $db->prepare('INSERT INTO cash_closings (user_id,closing_date,sales_count,sales_total,cash_counted,difference,observations) VALUES (?,?,?,?,?,?,?)');
    $insert->execute([$user['id'], $date, count($sales), $total, $cash, $cash - $total, trim((string)($input['observations'] ?? ''))]);
    $closingId = (int)$db->lastInsertId();
    $link = $db->prepare('INSERT INTO cash_closing_sales (closing_id,sale_id) VALUES (?,?)');
    foreach ($sales as $sale) $link->execute([$closingId, $sale['id']]);
    $db->commit();
    jsonResponse(['message' => 'Cash closing recorded.', 'closing_id' => $closingId, 'sales_count' => count($sales), 'sales_total' => $total, 'difference' => $cash - $total], 201);
} catch (PDOException $error) {
    if ($db->inTransaction()) $db->rollBack();
    if ((int)($error->errorInfo[1] ?? 0) === 1062) jsonResponse(['error' => 'A closing already exists for this date.'], 409);
    throw $error;
}
