<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); managerOnly(); $input = jsonInput(); $db = db();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
try {
    if (($input['action'] ?? 'request') === 'request') {
        $q = $db->prepare("INSERT INTO supplier_requests (supplier_id,product_id,request_date,status,quantity,observations) VALUES (?,?,CURRENT_DATE,'pending',?,?)");
        $q->execute([(int)$input['supplier_id'], (int)$input['product_id'], (int)$input['quantity'], trim((string)($input['observations'] ?? ''))]);
        jsonResponse(['message' => 'Restock request created.'], 201);
    }
    $db->beginTransaction();
    $request = (int)$input['request_id']; $product = (int)$input['product_id']; $quantity = (int)$input['quantity'];
    $db->prepare('INSERT INTO product_entries (request_id,product_id,received_at,quantity,observations) VALUES (?,?,CURRENT_DATE,?,?)')->execute([$request, $product, $quantity, trim((string)($input['observations'] ?? ''))]);
    $db->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$quantity, $product]);
    $db->prepare("UPDATE supplier_requests SET status='received' WHERE id=?")->execute([$request]); $db->commit();
    jsonResponse(['message' => 'Product entry recorded and stock updated.']);
} catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); jsonResponse(['error' => $error->getMessage()], 422); }
