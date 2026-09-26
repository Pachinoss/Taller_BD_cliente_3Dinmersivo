# Recuperación de acceso

La contraseña actual de cada cliente está guardada como hash y no se puede recuperar ni enviar por correo. El cliente solicita un enlace de un solo uso, válido 30 minutos, y crea una contraseña nueva. El correo de la cuenta es su identificador para iniciar sesión. La cuenta de administración mantiene un acceso separado.

Ejecutar `php config/migrate.php` en una instalación existente o importar `SQL/09_recuperacion_password.sql`. En una instalación nueva, `SQL/00_instalacion_completa.sql` ya incluye la tabla.

Configurar en `.env`:

```ini
APP_PUBLIC_URL="https://tu-dominio.example"
MAIL_FROM="motorperformancemp@icloud.com"
SMTP_HOST="smtp.mail.me.com"
SMTP_PORT="587"
SMTP_ENCRYPTION="tls"
SMTP_USER="motorperformancemp@icloud.com"
SMTP_PASS="CONTRASEÑA_ESPECÍFICA_DE_APP"
```

Instalar las dependencias con `composer install --no-dev`. `APP_PUBLIC_URL` debe ser el origen público, sin la ruta `/Taller_BD_cliente`. PHPMailer envía por SMTP autenticado; la contraseña de iCloud debe ser específica de la aplicación, nunca la contraseña principal de Apple. Usar `tls` con el puerto 587. Para otro proveedor, cambiar los valores SMTP según sus instrucciones. No subir `.env` ni compartir la contraseña por chat.

Verificar la entrega a un buzón real antes de habilitar el flujo para clientes. Cuando falta la configuración o falla el envío, el enlace se revoca y el error queda en el log de PHP sin revelar si el correo solicitado pertenece a una cuenta. El formulario de recuperación siempre muestra una respuesta genérica para evitar enumerar usuarios.

Web3Forms continúa sirviendo al formulario de contacto. Su clave gratuita entrega mensajes al correo asociado a la clave; no envía enlaces de recuperación personalizados a cada cliente.
