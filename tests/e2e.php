<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/env.php';

/**
 * Minimal end-to-end test for the running Polarix HTTP application.
 * Usage: POLARIX_BASE_URL=http://127.0.0.1:8080 php tests/e2e.php
 */
$baseUrl = rtrim(environment('POLARIX_BASE_URL'), '/');
$cookieFile = tempnam(sys_get_temp_dir(), 'polarix-e2e-');

if ($cookieFile === false || !extension_loaded('curl')) {
    throw new RuntimeException('The E2E test requires the cURL PHP extension.');
}

function request(string $url, string $method = 'GET', ?array $payload = null): array
{
    global $cookieFile;
    $handle = curl_init($url);
    if ($handle === false) throw new RuntimeException('Could not initialize cURL.');
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 10,
    ];
    if ($payload !== null) $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
    curl_setopt_array($handle, $options);
    $raw = curl_exec($handle);
    if ($raw === false) throw new RuntimeException('HTTP request failed: ' . curl_error($handle));
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    curl_close($handle);
    $body = json_decode(substr($raw, $headerSize), true);
    return [$status, is_array($body) ? $body : []];
}

function expectStatus(int $actual, int $expected, string $step): void
{
    if ($actual !== $expected) throw new RuntimeException("{$step}: expected HTTP {$expected}, received {$actual}.");
}

try {
    [$status, $login] = request($baseUrl . '/api/login.php', 'POST', [
        'email' => 'employee@polarix.test',
        'password' => 'Polarix123!',
    ]);
    expectStatus($status, 200, 'Employee login');
    if (($login['user']['role'] ?? '') !== 'employee') throw new RuntimeException('Employee role was not returned.');

    [$status, $dashboard] = request($baseUrl . '/api/dashboard.php');
    expectStatus($status, 200, 'Employee dashboard');
    $products = $dashboard['products'] ?? [];
    if (!$products) throw new RuntimeException('The dashboard returned no products.');
    $product = $products[0];
    $initialStock = (int) $product['stock'];

    [$status] = request($baseUrl . '/api/products.php', 'POST', [
        'name' => 'E2E forbidden product', 'category' => 'Test',
        'price' => 1, 'stock' => 1, 'minimum_stock' => 0,
    ]);
    expectStatus($status, 403, 'Employee authorization');

    [$status, $sale] = request($baseUrl . '/api/sales.php', 'POST', [
        'items' => [['product_id' => (int) $product['id'], 'quantity' => 1]],
        'payment' => (float) $product['price'],
    ]);
    expectStatus($status, 201, 'Sale registration');
    if ((int) ($sale['sale_id'] ?? 0) < 1) throw new RuntimeException('Sale ID was not returned.');

    [$status, $after] = request($baseUrl . '/api/dashboard.php');
    expectStatus($status, 200, 'Inventory after sale');
    $updated = array_values(array_filter($after['products'] ?? [], fn(array $row): bool => (int) $row['id'] === (int) $product['id']))[0] ?? null;
    if ($updated === null || (int) $updated['stock'] !== $initialStock - 1) {
        throw new RuntimeException('Inventory was not decreased after the sale.');
    }

    echo "E2E test passed: login, authorization, sale persistence, and inventory update.\n";
} finally {
    if (is_string($cookieFile) && file_exists($cookieFile)) @unlink($cookieFile);
}
