<?php
/**
 * contacto/enviar.php
 * Recibe el formulario de contacto y envía correo a Japo Bulder
 *
 * Requiere: composer require phpmailer/phpmailer
 * O usar la función mail() nativa de PHP (más simple, sin composer)
 */

header('Content-Type: application/json');

// ── Leer datos POST ──────────────────────────────────────
$data    = json_decode(file_get_contents('php://input'), true);

$nombre  = htmlspecialchars(trim($data['nombre']  ?? ''));
$email   = filter_var(trim($data['email']   ?? ''), FILTER_SANITIZE_EMAIL);
$telefono= htmlspecialchars(trim($data['telefono']?? 'No indicado'));
$asunto  = htmlspecialchars(trim($data['asunto']  ?? ''));
$mensaje = htmlspecialchars(trim($data['mensaje'] ?? ''));

// ── Validar ──────────────────────────────────────────────
if (!$nombre || !$email || !$asunto || !$mensaje) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Campos requeridos incompletos.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Correo inválido.']);
    exit;
}

// ── Mapeo de asuntos ─────────────────────────────────────
$asuntos = [
    'reserva'   => 'Consulta sobre reservas',
    'clases'    => 'Clases y programas',
    'kids'      => 'Sección Kids',
    'membresia' => 'Membresías y tarifas',
    'otro'      => 'Otro',
];
$asuntoTexto = $asuntos[$asunto] ?? $asunto;

// ── Destino del correo ───────────────────────────────────
$destinatario = 'jam.munoz@outlook.com';
$asuntoEmail  = "[Japo Bulder] {$asuntoTexto} — {$nombre}";

// ── Cuerpo del correo (HTML) ─────────────────────────────
$cuerpoHTML = "
<!DOCTYPE html>
<html lang='es'>
<head><meta charset='UTF-8'/></head>
<body style='margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif'>
  <div style='max-width:580px;margin:30px auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1)'>

    <!-- Header -->
    <div style='background:#111111;padding:28px 32px;text-align:center'>
      <p style='color:#FF5500;font-size:11px;letter-spacing:3px;text-transform:uppercase;margin:0 0 6px'>Japo Bulder · Punta Arenas</p>
      <h1 style='color:#ffffff;font-size:22px;font-weight:900;text-transform:uppercase;margin:0'>Nuevo Mensaje de Contacto</h1>
    </div>

    <!-- Datos -->
    <div style='padding:32px'>

      <table style='width:100%;border-collapse:collapse;margin-bottom:24px'>
        <tr>
          <td style='padding:10px 14px;background:#f9f9f9;border:1px solid #eee;font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:1.5px;width:130px'>Nombre</td>
          <td style='padding:10px 14px;border:1px solid #eee;font-size:15px;font-weight:700;color:#111'>{$nombre}</td>
        </tr>
        <tr>
          <td style='padding:10px 14px;background:#f9f9f9;border:1px solid #eee;font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:1.5px'>Correo</td>
          <td style='padding:10px 14px;border:1px solid #eee;font-size:15px;color:#111'>
            <a href='mailto:{$email}' style='color:#FF5500'>{$email}</a>
          </td>
        </tr>
        <tr>
          <td style='padding:10px 14px;background:#f9f9f9;border:1px solid #eee;font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:1.5px'>Teléfono</td>
          <td style='padding:10px 14px;border:1px solid #eee;font-size:15px;color:#111'>{$telefono}</td>
        </tr>
        <tr>
          <td style='padding:10px 14px;background:#f9f9f9;border:1px solid #eee;font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:1.5px'>Asunto</td>
          <td style='padding:10px 14px;border:1px solid #eee;font-size:15px;font-weight:700;color:#FF5500'>{$asuntoTexto}</td>
        </tr>
      </table>

      <div style='background:#f9f9f9;border:1px solid #eee;border-radius:4px;padding:18px'>
        <p style='font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:1.5px;margin:0 0 10px'>Mensaje</p>
        <p style='font-size:15px;color:#333;line-height:1.7;margin:0'>{$mensaje}</p>
      </div>

      <!-- Botones de respuesta -->
      <div style='margin-top:24px;display:flex;gap:12px;flex-wrap:wrap'>
        <a href='mailto:{$email}?subject=Re: {$asuntoTexto}'
           style='display:inline-block;background:#FF5500;color:#fff;padding:12px 22px;border-radius:4px;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;text-decoration:none'>
          ✉ Responder por correo
        </a>
        <a href='https://wa.me/56" . preg_replace('/[^0-9]/', '', $telefono) . "'
           style='display:inline-block;background:#25D366;color:#fff;padding:12px 22px;border-radius:4px;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;text-decoration:none'>
          📲 Responder por WhatsApp
        </a>
      </div>

    </div>

    <!-- Footer -->
    <div style='background:#111;padding:16px 32px;text-align:center'>
      <p style='color:#444;font-size:11px;margin:0'>
        Mensaje enviado desde japobulder.cl · " . date('d/m/Y H:i') . "
      </p>
    </div>

  </div>
</body>
</html>";

// ── Enviar con mail() nativo de PHP ──────────────────────
$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: Japo Bulder <noreply@japobulder.cl>\r\n";
$headers .= "Reply-To: {$nombre} <{$email}>\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

$enviado = mail($destinatario, $asuntoEmail, $cuerpoHTML, $headers);

if ($enviado) {
    // Correo de confirmación al cliente
    $confirmacionHTML = "
    <div style='max-width:480px;margin:30px auto;font-family:Arial,sans-serif'>
      <div style='background:#111;padding:24px;border-radius:8px 8px 0 0;text-align:center'>
        <h2 style='color:#fff;font-size:18px;text-transform:uppercase;margin:0'>¡Mensaje recibido!</h2>
        <p style='color:#FF5500;font-size:11px;letter-spacing:3px;margin:6px 0 0'>Japo Bulder · Punta Arenas</p>
      </div>
      <div style='background:#f9f9f9;padding:28px;border-radius:0 0 8px 8px'>
        <p style='color:#333;font-size:15px'>Hola <strong>{$nombre}</strong>,</p>
        <p style='color:#555;font-size:14px;line-height:1.7'>Recibimos tu mensaje sobre <strong>{$asuntoTexto}</strong>. Te responderemos a este correo o por WhatsApp en menos de 24 horas.</p>
        <p style='color:#555;font-size:14px'>¡Nos vemos en el muro! 🧗</p>
        <hr style='border:none;border-top:1px solid #ddd;margin:20px 0'/>
        <p style='color:#aaa;font-size:11px;text-align:center'>Japo Bulder · Maipú 1039, Punta Arenas · +56 9 7251 0354</p>
      </div>
    </div>";

    $headersConf  = "MIME-Version: 1.0\r\n";
    $headersConf .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headersConf .= "From: Japo Bulder <noreply@japobulder.cl>\r\n";

    mail($email, '✅ Recibimos tu mensaje — Japo Bulder', $confirmacionHTML, $headersConf);

    echo json_encode(['ok' => true, 'mensaje' => 'Correo enviado correctamente.']);

} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar el correo. Intenta por WhatsApp.']);
}
