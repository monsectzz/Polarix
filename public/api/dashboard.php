<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Http.php';
session_start();
$user = currentUser();
$db = db();
$products = $db->query('SELECT p.*, i.updated_at FROM products p LEFT JOIN inventory i ON i.product_id = p.id ORDER BY p.active DESC, p.name')->fetchAll();
$suppliers = $db->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
$requests = $db->query('SELECT r.*, s.name supplier_name, p.name product_name FROM supplier_requests r JOIN suppliers s ON s.id=r.supplier_id JOIN products p ON p.id=r.product_id ORDER BY r.id DESC')->fetchAll();
$customers = $db->query('SELECT c.*, s.total, s.sale_date, u.name employee FROM customers_attended c JOIN sales s ON s.id=c.sale_id JOIN users u ON u.id=s.user_id ORDER BY c.id DESC LIMIT 50')->fetchAll();
$sales = $db->query('SELECT COUNT(*) sales_count, COALESCE(SUM(total),0) sales_total FROM sales')->fetch();
$closings = $db->query('SELECT c.*, u.name manager_name FROM cash_closings c JOIN users u ON u.id=c.user_id ORDER BY c.closing_date DESC, c.id DESC LIMIT 30')->fetchAll();
$users = ($user['role'] ?? '') === 'manager' ? $db->query('SELECT id,name,email,role,active FROM users ORDER BY name')->fetchAll() : [];
jsonResponse(compact('user', 'products', 'suppliers', 'requests', 'customers', 'sales', 'closings', 'users'));
