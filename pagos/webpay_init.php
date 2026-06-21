<?php
/**
 * pagos/webpay_init.php
 * Inicia una transacción WebPay Plus con Transbank SDK
 *
 * MODO: Integración (pruebas) — sin credenciales reales
 * Para producción: reemplazar COMMERCE_CODE y API_KEY con los
 * datos entregados por Transbank al inscribir el comercio.
 *
 * SDK oficial: composer require transbank/transbank-sdk
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// ── Cargar SDK de Transbank ──────────────────────────────
$sdkPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($sdkPath)) {
    echo json_encode([
        'error' => true,
        'mensaje' => 'SDK no instalado. Ejecuta: composer require transbank/transbank-sdk en la raíz del proyecto.',
        'instrucciones' => [
            '1. Instala Composer: https://getcomposer.org',
            '2. En la carpeta del proyecto: composer require transbank/transbank-sdk',
            '3. Vuelve a intentar la reserva'
        ]
    ]);
    exit;
}

require_once $sdkPath;

use Transbank\Webpay\WebpayPlus\Transaction;
use Transbank\Webpay\Options;

// ── Validar datos POST ───────────────────────────────────
$data = json_decode(file_get_contents('php://input'), true);

$nombre  = trim($data['nombre']  ?? '');
$telefono= trim($data['telefono']?? '');
$dia     = trim($data['dia']     ?? '');
$slot    = trim($data['slot']    ?? '');
$monto   = intval($data['monto'] ?? 0);

if (!$nombre || !$dia || !$slot || $monto <= 0) {
    http_response_code(400);
    echo json_encode(['error' => true, 'mensaje' => 'Datos incompletos.']);
    exit;
}

// ── Generar orden única ──────────────────────────────────
$orden    = 'JAPO-' . date('Ymd') . '-' . strtoupper(substr(md5($nombre.$slot.microtime()), 0, 6));
$session  = 'SES-' . uniqid();

// ── URLs de retorno ──────────────────────────────────────
$baseUrl  = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$retorno  = $baseUrl . '/pagos/webpay_retorno.php';

// ── Guardar reserva en sesión temporal ──────────────────
session_start();
$_SESSION['reserva_pendiente'] = [
    'orden'    => $orden,
    'nombre'   => $nombre,
    'telefono' => $telefono,
    'dia'      => $dia,
    'slot'     => $slot,
    'monto'    => $monto,
    'creada'   => date('Y-m-d H:i:s')
];

// ── Configurar SDK ───────────────────────────────────────
// INTEGRACIÓN (pruebas) — usar credenciales de Transbank por defecto
// Para PRODUCCIÓN: descomentar y completar:
/*
Transaction::configureForProduction(
    'TU_COMMERCE_CODE_PRODUCCION',
    'TU_API_KEY_PRODUCCION'
);
*/

// Modo integración/pruebas (credenciales de prueba de Transbank)
Transaction::configureForTesting();

try {
    $response = Transaction::create($orden, $session, $monto, $retorno);

    echo json_encode([
        'error'    => false,
        'token'    => $response->getToken(),
        'url'      => $response->getUrl(),
        'orden'    => $orden
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => true,
        'mensaje' => 'Error al iniciar pago: ' . $e->getMessage()
    ]);
}
