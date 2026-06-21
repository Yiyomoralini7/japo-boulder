<?php
/**
 * admin/reservas.php
 * Panel de administración básico para ver reservas
 * Protegido por contraseña simple
 *
 * ACCESO: tudominio.cl/admin/reservas.php
 * Cambiar la contraseña abajo antes de subir a producción
 */

// ── Contraseña de acceso ─────────────────────────────────
define('ADMIN_PASS', 'japo2024admin'); // ← CAMBIAR antes de producción

session_start();

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pass'])) {
    if ($_POST['pass'] === ADMIN_PASS) {
        $_SESSION['admin_ok'] = true;
    } else {
        $error = 'Contraseña incorrecta';
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_ok']);
    header('Location: reservas.php');
    exit;
}

// Datos de prueba (reemplazar con consulta a BD real)
$reservas_demo = [
    ['orden'=>'JAPO-20240615-A1B2C3','nombre'=>'María González','tel'=>'+56912345678','dia'=>'Lun 15','slot'=>'09:00–10:00','monto'=>5000,'estado'=>'pagado','metodo'=>'WebPay','fecha'=>'2024-06-15 09:23:01'],
    ['orden'=>'JAPO-20240615-D4E5F6','nombre'=>'Pedro Soto','tel'=>'+56987654321','dia'=>'Lun 15','slot'=>'18:00–19:00','monto'=>5000,'estado'=>'pendiente','metodo'=>'Transferencia','fecha'=>'2024-06-15 14:10:45'],
    ['orden'=>'JAPO-20240616-G7H8I9','nombre'=>'Valentina Pérez','tel'=>'+56911223344','dia'=>'Mar 16','slot'=>'10:00–11:00','monto'=>5000,'estado'=>'pagado','metodo'=>'WebPay','fecha'=>'2024-06-15 16:55:30'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin — Japo Bulder</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',Arial,sans-serif;background:#0f0f0f;color:#fff;min-height:100vh}
.login-wrap{display:flex;align-items:center;justify-content:center;min-height:100vh}
.login-box{background:#1a1a1a;border:1px solid #2a2a2a;border-radius:8px;padding:40px;width:340px;text-align:center}
.login-logo{font-size:28px;font-weight:900;color:#FF5500;letter-spacing:2px;margin-bottom:6px}
.login-sub{font-size:12px;color:#666;letter-spacing:2px;text-transform:uppercase;margin-bottom:28px}
.login-input{width:100%;background:#111;border:1px solid #2a2a2a;border-radius:4px;padding:12px 14px;color:#fff;font-size:14px;margin-bottom:12px;outline:none}
.login-input:focus{border-color:#FF5500}
.login-btn{width:100%;background:#FF5500;color:#fff;border:none;border-radius:4px;padding:13px;font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;cursor:pointer}
.login-btn:hover{background:#e04800}
.error{color:#e74c3c;font-size:12px;margin-bottom:12px}
/* Admin panel */
.topbar{background:#1a1a1a;border-bottom:1px solid #2a2a2a;padding:14px 32px;display:flex;align-items:center;justify-content:space-between}
.topbar-logo{font-size:16px;font-weight:900;color:#FF5500;letter-spacing:1px}
.topbar-right{display:flex;align-items:center;gap:20px}
.topbar-right a{font-size:12px;color:#aaa;text-decoration:none;letter-spacing:1px;text-transform:uppercase}
.topbar-right a:hover{color:#FF5500}
.content{max-width:1100px;margin:0 auto;padding:36px 24px}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px}
.stat-card{background:#1a1a1a;border:1px solid #2a2a2a;border-radius:6px;padding:22px 20px}
.stat-card .num{font-size:32px;font-weight:900;color:#fff;line-height:1}
.stat-card .lbl{font-size:10px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#555;margin-top:4px}
.stat-card .num.or{color:#FF5500}
.stat-card .num.gr{color:#25D366}
.section-title{font-size:12px;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:#555;margin-bottom:16px}
.tabla{width:100%;border-collapse:collapse;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:6px;overflow:hidden}
.tabla th{background:#111;font-size:10px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#555;padding:12px 16px;text-align:left;border-bottom:1px solid #2a2a2a}
.tabla td{padding:13px 16px;font-size:13px;color:#ccc;border-bottom:1px solid #1f1f1f}
.tabla tr:last-child td{border-bottom:none}
.tabla tr:hover td{background:#1f1f1f}
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase}
.badge-ok{background:rgba(37,211,102,.15);color:#25D366;border:1px solid rgba(37,211,102,.3)}
.badge-pend{background:rgba(255,193,7,.1);color:#ffc107;border:1px solid rgba(255,193,7,.25)}
.badge-wp{background:rgba(255,85,0,.1);color:#FF5500;border:1px solid rgba(255,85,0,.2)}
.badge-tr{background:rgba(100,100,255,.1);color:#8888ff;border:1px solid rgba(100,100,255,.2)}
.wa-btn{background:#25D366;color:#fff;border:none;border-radius:4px;padding:5px 11px;font-size:11px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
@media(max-width:700px){.stats-row{grid-template-columns:1fr 1fr}.tabla{display:block;overflow-x:auto}}
</style>
</head>
<body>

<?php if (!isset($_SESSION['admin_ok'])): ?>
<!-- LOGIN -->
<div class="login-wrap">
  <div class="login-box">
    <div class="login-logo">JAPO BULDER</div>
    <div class="login-sub">Panel de Administración</div>
    <?php if (isset($error)): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif ?>
    <form method="POST">
      <input class="login-input" type="password" name="pass" placeholder="Contraseña" autofocus/>
      <button class="login-btn" type="submit">Ingresar →</button>
    </form>
  </div>
</div>

<?php else: ?>
<!-- PANEL -->
<div class="topbar">
  <div class="topbar-logo">🧗 JAPO BULDER — Admin</div>
  <div class="topbar-right">
    <a href="../index.php">← Ver sitio</a>
    <a href="?logout=1">Cerrar sesión</a>
  </div>
</div>

<div class="content">

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="num"><?= count($reservas_demo) ?></div>
      <div class="lbl">Total Reservas</div>
    </div>
    <div class="stat-card">
      <div class="num gr"><?= count(array_filter($reservas_demo, fn($r)=>$r['estado']==='pagado')) ?></div>
      <div class="lbl">Pagadas</div>
    </div>
    <div class="stat-card">
      <div class="num" style="color:#ffc107"><?= count(array_filter($reservas_demo, fn($r)=>$r['estado']==='pendiente')) ?></div>
      <div class="lbl">Pendientes</div>
    </div>
    <div class="stat-card">
      <div class="num or">$<?= number_format(array_sum(array_column(array_filter($reservas_demo, fn($r)=>$r['estado']==='pagado'),'monto')),0,',','.') ?></div>
      <div class="lbl">Recaudado hoy</div>
    </div>
  </div>

  <!-- Tabla reservas -->
  <div class="section-title">Reservas del día</div>
  <table class="tabla">
    <thead>
      <tr>
        <th>Orden</th>
        <th>Cliente</th>
        <th>Día / Sesión</th>
        <th>Monto</th>
        <th>Método</th>
        <th>Estado</th>
        <th>Fecha</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($reservas_demo as $r): ?>
      <?php
        $msgWA = urlencode("Hola {$r['nombre']}, confirmamos tu reserva en Japo Bulder:\n📅 {$r['dia']} · {$r['slot']}\n✅ Pago recibido. ¡Te esperamos! 🧗");
      ?>
      <tr>
        <td style="font-family:monospace;font-size:11px;color:#555"><?= $r['orden'] ?></td>
        <td>
          <div style="font-weight:700;color:#fff"><?= htmlspecialchars($r['nombre']) ?></div>
          <div style="font-size:11px;color:#555"><?= $r['tel'] ?></div>
        </td>
        <td>
          <div style="font-weight:700"><?= $r['dia'] ?></div>
          <div style="font-size:11px;color:#aaa"><?= $r['slot'] ?></div>
        </td>
        <td style="font-weight:700;color:#FF5500">$<?= number_format($r['monto'],0,',','.') ?></td>
        <td>
          <span class="badge <?= $r['metodo']==='WebPay'?'badge-wp':'badge-tr' ?>">
            <?= $r['metodo'] ?>
          </span>
        </td>
        <td>
          <span class="badge <?= $r['estado']==='pagado'?'badge-ok':'badge-pend' ?>">
            <?= $r['estado'] ?>
          </span>
        </td>
        <td style="font-size:11px;color:#555"><?= $r['fecha'] ?></td>
        <td>
          <a class="wa-btn" href="https://wa.me/<?= ltrim($r['tel'],'+') ?>?text=<?= $msgWA ?>" target="_blank" rel="noopener">
            📲 WA
          </a>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>

  <p style="font-size:11px;color:#333;margin-top:20px;text-align:center">
    Los datos de prueba serán reemplazados por tu base de datos real (MySQL/SQLite). Consulta README.md para la integración.
  </p>

</div>
<?php endif ?>
</body>
</html>
