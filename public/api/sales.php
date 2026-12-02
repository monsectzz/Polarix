<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php'; require_once __DIR__ . '/../../src/SaleService.php'; require_once __DIR__ . '/../../src/Http.php';
session_start(); $user = currentUser(); $input = jsonInput();
try { $id=(new SaleService(db()))->register((int)$user['id'],$input['items']??[],(float)($input['payment']??0)); jsonResponse(['sale_id'=>$id], 201); }
catch (InvalidArgumentException|RuntimeException $error) { jsonResponse(['error'=>$error->getMessage()], 422); }
