<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$db = db();
$db->beginTransaction();
try {
    $user = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), role = VALUES(role), active = 1'
    );
    $user->execute(['Demo Employee', 'employee@polarix.test', password_hash('Polarix123!', PASSWORD_DEFAULT), 'employee']);
    $user->execute(['Demo Manager', 'manager@polarix.test', password_hash('Polarix123!', PASSWORD_DEFAULT), 'manager']);

    $productId = (int) $db->query("SELECT id FROM products WHERE name = 'Strawberry Ice Pop' LIMIT 1")->fetchColumn();
    if ($productId > 0) {
        $product = $db->prepare('UPDATE products SET category = ?, price = ?, minimum_stock = ?, active = 1 WHERE id = ?');
        $product->execute(['Frozen desserts', 15.00, 5, $productId]);
    } else {
        $product = $db->prepare('INSERT INTO products (name, category, price, stock, minimum_stock) VALUES (?, ?, ?, ?, ?)');
        $product->execute(['Strawberry Ice Pop', 'Frozen desserts', 15.00, 20, 5]);
        $productId = (int) $db->lastInsertId();
    }

    $inventory = $db->prepare('INSERT INTO inventory (product_id, updated_at) VALUES (?, CURRENT_DATE) ON DUPLICATE KEY UPDATE updated_at = CURRENT_DATE');
    $inventory->execute([$productId]);

    $supplierId = (int) $db->query("SELECT id FROM suppliers WHERE name = 'Polarix Foods' LIMIT 1")->fetchColumn();
    if ($supplierId > 0) {
        $supplier = $db->prepare('UPDATE suppliers SET phone = ?, email = ? WHERE id = ?');
        $supplier->execute(['449-000-0000', 'proveedor@polarix.test', $supplierId]);
    } else {
        $supplier = $db->prepare('INSERT INTO suppliers (name, phone, email) VALUES (?, ?, ?)');
        $supplier->execute(['Polarix Foods', '449-000-0000', 'proveedor@polarix.test']);
    }

    $db->commit();
    echo "Seed data created or updated.\n";
    echo "Demo employee: employee@polarix.test / Polarix123!\n";
    echo "Demo manager: manager@polarix.test / Polarix123!\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
