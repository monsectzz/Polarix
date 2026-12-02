<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); managerOnly(); $input = jsonInput(); $db = db();
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
    $action = (string)($input['action'] ?? 'create');
    if ($action === 'update') {
        $q = $db->prepare('UPDATE products SET name=?, category=?, price=?, minimum_stock=?, active=? WHERE id=?');
        $q->execute([trim((string)$input['name']), trim((string)($input['category'] ?? 'General')), (float)$input['price'], (int)($input['minimum_stock'] ?? 0), (int)($input['active'] ?? 1), (int)$input['id']]);
        jsonResponse(['message' => 'Product updated.']);
    }
    $q = $db->prepare('INSERT INTO products (name,category,price,stock,minimum_stock) VALUES (?,?,?,?,?)');
    $q->execute([trim((string)$input['name']), trim((string)($input['category'] ?? 'General')), (float)$input['price'], (int)($input['stock'] ?? 0), (int)($input['minimum_stock'] ?? 0)]);
    $id = (int)$db->lastInsertId(); $db->prepare('INSERT INTO inventory (product_id,updated_at) VALUES (?,CURRENT_DATE)')->execute([$id]);
    jsonResponse(['message' => 'Product created.', 'id' => $id], 201);
} catch (Throwable $error) { jsonResponse(['error' => $error->getMessage()], 422); }
