<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $status = 200): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['user'])) out(['error' => 'Autenticación requerida.'], 401);
$db = db();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = (string)($_GET['action'] ?? $input['action'] ?? 'dashboard');
$managerOnly = ['product_create','product_update','supplier_create','request_create','entry_create','user_create','closing_create'];
if (in_array($action, $managerOnly, true) && ($_SESSION['user']['role'] ?? '') !== 'manager') out(['error' => 'Se requiere una cuenta de gerente.'], 403);

try {
    if ($method === 'GET') {
        $products = $db->query('SELECT p.*, i.updated_at FROM products p LEFT JOIN inventory i ON i.product_id = p.id ORDER BY p.active DESC, p.name')->fetchAll();
        $suppliers = $db->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
        $requests = $db->query('SELECT r.*, s.name supplier_name, p.name product_name FROM supplier_requests r JOIN suppliers s ON s.id=r.supplier_id JOIN products p ON p.id=r.product_id ORDER BY r.id DESC')->fetchAll();
        $customers = $db->query('SELECT c.*, s.total, s.sale_date, u.name employee FROM customers_attended c JOIN sales s ON s.id=c.sale_id JOIN users u ON u.id=s.user_id ORDER BY c.id DESC LIMIT 50')->fetchAll();
        $sales = $db->query('SELECT COUNT(*) sales_count, COALESCE(SUM(total),0) sales_total FROM sales')->fetch();
        $users = ($_SESSION['user']['role'] ?? '') === 'manager' ? $db->query('SELECT id,name,email,role,active FROM users ORDER BY name')->fetchAll() : [];
        out(['user' => $_SESSION['user'], 'products' => $products, 'suppliers' => $suppliers, 'requests' => $requests, 'customers' => $customers, 'sales' => $sales, 'users' => $users]);
    }
    if ($action === 'product_create') {
        $q = $db->prepare('INSERT INTO products (name,category,price,stock,minimum_stock) VALUES (?,?,?,?,?)');
        $q->execute([trim((string)$input['name']), trim((string)($input['category'] ?? 'General')), (float)$input['price'], (int)($input['stock'] ?? 0), (int)($input['minimum_stock'] ?? 0)]);
        $id = (int)$db->lastInsertId(); $db->prepare('INSERT INTO inventory (product_id,updated_at) VALUES (?,CURRENT_DATE)')->execute([$id]); out(['message'=>'Producto creado.','id'=>$id],201);
    }
    if ($action === 'product_update') {
        $q = $db->prepare('UPDATE products SET name=?, category=?, price=?, minimum_stock=?, active=? WHERE id=?');
        $q->execute([trim((string)$input['name']), trim((string)($input['category'] ?? 'General')), (float)$input['price'], (int)($input['minimum_stock'] ?? 0), (int)($input['active'] ?? 1), (int)$input['id']]); out(['message'=>'Producto actualizado.']);
    }
    if ($action === 'supplier_create') {
        $q=$db->prepare('INSERT INTO suppliers (name,phone,email) VALUES (?,?,?)'); $q->execute([trim((string)$input['name']),trim((string)$input['phone']),trim((string)($input['email']??''))]); out(['message'=>'Proveedor creado.'],201);
    }
    if ($action === 'request_create') {
        $q=$db->prepare('INSERT INTO supplier_requests (supplier_id,product_id,request_date,status,quantity,observations) VALUES (?,?,CURRENT_DATE,\'pending\',?,?)'); $q->execute([(int)$input['supplier_id'],(int)$input['product_id'],(int)$input['quantity'],trim((string)($input['observations']??''))]); out(['message'=>'Solicitud creada.'],201);
    }
    if ($action === 'entry_create') {
        $db->beginTransaction(); $request=(int)$input['request_id']; $product=(int)$input['product_id']; $quantity=(int)$input['quantity'];
        $db->prepare('INSERT INTO product_entries (request_id,product_id,received_at,quantity,observations) VALUES (?,?,CURRENT_DATE,?,?)')->execute([$request,$product,$quantity,trim((string)($input['observations']??''))]);
        $db->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$quantity,$product]); $db->prepare("UPDATE supplier_requests SET status='received' WHERE id=?")->execute([$request]); $db->commit(); out(['message'=>'Entrada registrada y stock actualizado.']);
    }
    if ($action === 'customer_create') {
        $q=$db->prepare('INSERT INTO customers_attended (sale_id,attended_at) VALUES (?,CURRENT_DATE)'); $q->execute([(int)$input['sale_id']]); out(['message'=>'Cliente atendido contabilizado.'],201);
    }
    if ($action === 'closing_create') {
        $date=(string)($input['date']??date('Y-m-d')); $total=(float)$db->prepare('SELECT COALESCE(SUM(total),0) FROM sales WHERE sale_date=?')->execute([$date]);
        $q=$db->prepare('SELECT COALESCE(SUM(total),0) FROM sales WHERE sale_date=?'); $q->execute([$date]); $total=(float)$q->fetchColumn(); $cash=(float)$input['cash_counted'];
        $q=$db->prepare('INSERT INTO cash_closings (user_id,closing_date,sales_total,cash_counted,difference,observations) VALUES (?,?,?,?,?,?)'); $q->execute([$_SESSION['user']['id'],$date,$total,$cash,$cash-$total,trim((string)($input['observations']??''))]); out(['message'=>'Corte registrado.','sales_total'=>$total,'difference'=>$cash-$total],201);
    }
    if ($action === 'user_create') {
        $q=$db->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)'); $q->execute([trim((string)$input['name']),trim((string)$input['email']),password_hash((string)$input['password'],PASSWORD_DEFAULT),$input['role']==='manager'?'manager':'employee']); out(['message'=>'Usuario creado.'],201);
    }
    out(['error'=>'Acción no reconocida.'],400);
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); out(['error'=>$e->getMessage()],422); }
