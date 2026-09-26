# Recordatorios de citas

El comando `send_appointment_reminders.php` busca las citas pendientes del día siguiente, envía un correo al cliente y marca el recordatorio como enviado para evitar duplicados.

Prueba sin enviar correos:

```bash
php bin/send_appointment_reminders.php --dry-run
```

Ejecución real:

```bash
php bin/send_appointment_reminders.php
```

En el servidor debe programarse una ejecución diaria. Ejemplo de cron a las 09:00:

```cron
0 9 * * * /usr/bin/php /ruta-del-proyecto/bin/send_appointment_reminders.php >> /ruta-segura/recordatorios.log 2>&1
```

El envío utiliza PHPMailer con SMTP autenticado. Instalar dependencias con `composer install --no-dev` y configurar `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS` y `MAIL_FROM` en `.env`. En producción conviene usar el PHP y las rutas absolutas proporcionadas por el alojamiento.
