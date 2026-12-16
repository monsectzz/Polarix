<?php
// Uso: php bin/verificar-cobertura.php cobertura.xml 90
// Termina con error (y detiene el CI) si la cobertura de líneas es menor al mínimo.
declare(strict_types=1);

[, $archivo, $minimo] = $argv + [1 => 'cobertura.xml', 2 => '90'];
$xml = is_file($archivo) ? simplexml_load_file($archivo) : false;
$metricas = $xml ? $xml->project->metrics : null;
$total = (int) ($metricas['statements'] ?? 0);
if ($total === 0) {
    fwrite(STDERR, "No hay datos de cobertura en $archivo.\n");
    exit(1);
}
$porcentaje = 100 * (int) $metricas['coveredstatements'] / $total;
printf("Cobertura de líneas: %.2f%% (%d de %d). Mínimo: %s%%.\n", $porcentaje, $metricas['coveredstatements'], $total, $minimo);
exit($porcentaje + 1e-9 < (float) $minimo ? 1 : 0);
