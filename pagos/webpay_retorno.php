<?php
/**
 * pagos/webpay_retorno.php
 * Procesa el retorno de Transbank después del pago
 * Transbank hace POST a esta URL con token_ws
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Transbank\Webpay\WebpayPlus\Transaction;

session_start();

$token = $_POST['token_ws'] ?? $_GET['token_ws'] ?? null;

// Si no hay token: pago cancelado o error
if (!$token) {
    header('Location: /?pago=cancelado');
    exit;
}

// ── Confirmar transacción con Transbank ──────────────────
Transaction::configureForTesting(); // Cambiar a configureForProduction() en producción

try {
    $response = Transaction::commit($token);

    $codigo    = $response->getResponseCode();      // 0 = aprobado
    $estado    = $response->getStatus();
    $monto     = $response->getAmount();
    $orden     = $response->getBuyOrder();
    $auth      = $response->getAuthorizationCode();
    $tarjeta   = $response->getCardDetail()->card_number ?? '****';
    $tipo      = $response->getPaymentTypeCode();
    $fecha     = $response->getTransactionDate();

    // Recuperar datos de la reserva
    $reserva = $_SESSION['reserva_pendiente'] ?? [];

    if ($codigo === 0 && $estado === 'AUTHORIZED') {
        // ── PAGO APROBADO ────────────────────────────────
        // Aquí guardarías en base de datos:
        // INSERT INTO reservas (orden, nombre, telefono, dia, slot, monto, auth_code, estado)
        // VALUES (?, ?, ?, ?, ?, ?, ?, 'pagado')

        // Armar mensaje WhatsApp de confirmación automática
        $nombre   = $reserva['nombre']   ?? 'Cliente';
        $tel      = $reserva['telefono'] ?? '';
        $dia      = $reserva['dia']      ?? '';
        $slot     = $reserva['slot']     ?? '';
        $montoFmt = '$' . number_format($monto, 0, ',', '.');

        $msgWA = urlencode(
            "✅ PAGO CONFIRMADO - Japo Bulder\n" .
            "👤 Nombre: {$nombre}\n" .
            "📅 Día: {$dia}\n" .
            "🕐 Sesión: {$slot}\n" .
            "💰 Monto: {$montoFmt}\n" .
            "🔑 Auth: {$auth}\n" .
            "📋 Orden: {$orden}\n\n" .
            "¡Tu lugar en el muro está reservado! 🧗"
        );

        // Limpiar sesión
        unset($_SESSION['reserva_pendiente']);

        // Redirigir a página de éxito
        header("Location: /?pago=exitoso&orden={$orden}&auth={$auth}&wa=" . urlencode("https://wa.me/56972510354?text={$msgWA}"));
        exit;

    } else {
        // Pago rechazado
        header("Location: /?pago=rechazado&codigo={$codigo}");
        exit;
    }

} catch (Exception $e) {
    // Error en la confirmación
    header('Location: /?pago=error&msg=' . urlencode($e->getMessage()));
    exit;
}
