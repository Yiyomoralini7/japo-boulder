# Japo Bulder — Sitio Web Completo

## Estructura de archivos

```
japo-bulder/
├── index.html              ← Página principal (HTML standalone con imágenes base64)
│                             Abrir directo en navegador O subir a hosting
│
├── index.php               ← Versión PHP modularizada (para hosting con PHP)
├── includes/
│   ├── header.php
│   └── footer.php
│
├── pagos/
│   ├── webpay_init.php     ← Inicia transacción WebPay Plus
│   └── webpay_retorno.php  ← Procesa respuesta de Transbank
│
├── admin/
│   └── reservas.php        ← Panel admin (ver reservas, stats, enviar confirmación WA)
│                             Acceso: tudominio.cl/admin/reservas.php
│                             Contraseña por defecto: japo2024admin  ← CAMBIAR
│
├── assets/
│   ├── images/             ← Imágenes del gimnasio
│   └── css/styles.css      ← CSS externo (si usas versión PHP)
│
├── composer.json           ← Dependencias PHP
└── README.md               ← Este archivo
```

---

## Uso inmediato (sin servidor)

Abrir `index.html` directo en el navegador. Todo funciona excepto WebPay (requiere servidor).

---

## Activar WebPay (requiere hosting PHP)

### Paso 1: Instalar dependencias
```bash
# En la carpeta del proyecto
composer install
# Esto instala: transbank/transbank-sdk
```

### Paso 2: Inscribirse en Transbank
1. Ir a https://www.transbank.cl/web/contacto
2. Solicitar afiliación como comercio WebPay Plus
3. Transbank entregará:
   - `COMMERCE_CODE` (código de comercio)
   - `API_KEY` (clave secreta)

### Paso 3: Configurar producción
En `pagos/webpay_init.php`, descomentar y rellenar:
```php
Transaction::configureForProduction(
    'TU_COMMERCE_CODE',   // ej: 597055555532
    'TU_API_KEY'          // ej: 579B532A7440BB0C9079DED94D31EA1615BACEB56610332264630D42D0A36B1
);
```
Y en `pagos/webpay_retorno.php`, reemplazar:
```php
Transaction::configureForTesting();
// por:
Transaction::configureForProduction('COMMERCE_CODE', 'API_KEY');
```

### Paso 4: Configurar URL de retorno
En `pagos/webpay_init.php`, asegurarse que `$retorno` apunte a la URL real:
```php
$retorno = 'https://www.tudominio.cl/pagos/webpay_retorno.php';
```

---

## Panel de administración

Acceder en: `tudominio.cl/admin/reservas.php`

**Cambiar contraseña** (línea 14 de `admin/reservas.php`):
```php
define('ADMIN_PASS', 'tu-nueva-contraseña-segura');
```

El panel muestra:
- Total reservas del día
- Cuántas están pagadas vs pendientes
- Monto recaudado
- Tabla con todos los datos del cliente
- Botón para enviar confirmación por WhatsApp a cada cliente

---

## Base de datos (opcional, próximo paso)

Para guardar reservas permanentemente, crear tabla MySQL:

```sql
CREATE TABLE reservas (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  orden       VARCHAR(30) UNIQUE NOT NULL,
  nombre      VARCHAR(100) NOT NULL,
  telefono    VARCHAR(20),
  dia         VARCHAR(20),
  slot        VARCHAR(20),
  monto       INT DEFAULT 5000,
  auth_code   VARCHAR(20),
  metodo      ENUM('webpay','transferencia','whatsapp') DEFAULT 'webpay',
  estado      ENUM('pendiente','pagado','cancelado') DEFAULT 'pendiente',
  creada_en   DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

## Datos bancarios actuales (transferencia)

| Campo | Valor |
|---|---|
| Titular | Joaquín Alonso Moreno Muñoz |
| RUT | 19.662.906-8 |
| Banco | BCI / MACH Bank |
| Tipo | Cuenta Corriente |
| N° Cuenta | 0 000 46 38612 2 |

---

## Contacto / configuración

- **WhatsApp negocio:** +56 9 7251 0354
- **Instagram:** @japo_boulder
- **Dirección:** Maipú 1039, Punta Arenas, Magallanes

---

## Precio sesiones

Actualmente: **$5.000 por sesión de 1 hora**

Para cambiar el precio, editar en `index.html` el atributo `data-precio` de cada `.session-card`:
```html
<div class="session-card" data-slot="09:00–10:00" data-precio="5000">
```
