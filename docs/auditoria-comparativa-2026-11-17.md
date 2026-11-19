**Auditoría de JADRIAN Motor Performance — 17 de noviembre de 2026**

Actualización del 18/11/2026: se han corregido el control de solapes al confirmar y el borrado de citas al retirar un vehículo. El detalle, las pruebas y el despliegue están en `agenda-y-archivo-2026-11-18.md`. El resto del documento describe la auditoría original.

**Conclusión**

La aplicación reúne una web comercial, un área de cliente y herramientas del taller. Sus funciones de garaje, fotografías, citas, consultas OBD2 y avisos al cliente ofrecen una base útil. Las prioridades son reforzar la agenda real, conservar el historial y verificar la operación en el hosting. Añadir más efectos visuales o más códigos DTC tendría menos impacto inmediato que resolver estos puntos.

La valoración es cualitativa: no se asignan notas de rendimiento, seguridad o conversión sin mediciones que las sostengan. La comparación se centra en funciones y contenido público, no en la calidad de las reparaciones de otras empresas.

**Alcance y límites**

Se revisaron los archivos actuales del proyecto, rutas y permisos de API, autenticación, sesiones, reservas, vehículos/fotos, correo, OBD2, SEO, recursos 3D y pruebas existentes. Se consultaron páginas oficiales de Bosch Car Service, Midas, Norauto y Talleres Varsán, este último como referencia local de Moraleja de Enmedio.

El dominio público no pudo comprobarse: la petición inicial falló al resolver el host y la comprobación DNS fuera del entorno restringido agotó el tiempo de espera. Otra herramienta web tampoco pudo abrirlo. Esto describe el resultado desde este entorno; no demuestra una caída global. Por tanto, no se certifican el certificado HTTPS actual, la versión desplegada, las fotos del servidor, el cron, las copias de seguridad, el envío real de correo ni los índices de Google.

No se hicieron envíos reales a clientes, pruebas de intrusión ni cambios funcionales. Las comprobaciones de base de datos usaron datos ficticios en SQLite o tablas TEMPORARY de MySQL. No se cambió la configuración de acceso.

**Lo que está bien y conviene conservar**

| Área | Evidencia y valor |
| --- | --- |
| Separación cliente/administración | El router comprueba el rol; los vehículos se consultan por propietario y el correo del mecánico toma el destinatario de la BD. |
| Protección básica | PDO con parámetros, hashes de contraseña, CSRF en operaciones de escritura, regeneración de sesión y límites de intentos por cuenta/IP compartidos entre sesiones. |
| Recuperación de acceso | Tokens aleatorios, hash del token, caducidad y consumo de un solo uso dentro de una transacción. |
| Fotografías | Se comprueban MIME, dimensiones, tamaño y cantidad; nombres aleatorios y bloqueo de scripts en la carpeta de subidas. |
| Reservas comprensibles | Diferencia solicitud pendiente de cita confirmada; contempla duración combinada, descanso y fines de semana. |
| Área del cliente | Garaje, perfil, citas y consultas OBD2 con relación al vehículo. Es una base para fidelización. |
| Comunicación del taller | Formulario integrado de correo y borrador conservado al fallar el envío. |
| OBD2 prudente | Fuentes enlazadas, validación de vehículo propio y advertencia de que marca/modelo no confirman año, motor o aplicación. |
| SEO técnico del código | HTML generado en servidor, títulos/descripciones por página, canonical, sitemap, robots y datos estructurados locales. Que estén programados no prueba su correcta publicación. |
| Accesibilidad prevista | Etiquetas, focos visibles, estados accesibles, diálogos y tratamiento de movimiento reducido. Falta una revisión completa con teclado y lector de pantalla en el sitio desplegado. |
| Experiencia visual | Identidad y navegación distintivas. Existe límite de pixel ratio y una salida del loader si falla la escena; no se debe perder ese mecanismo de recuperación. |

**Problemas y mejoras prioritarias**

| Prioridad | Hallazgo | Evidencia / alcance | Acción recomendada |
| --- | --- | --- | --- |
| Alta | Se pueden confirmar citas que ocupan la misma hora sin comprobar capacidad | Reproducido con el modelo real y una BD efímera: dos citas de mantenimiento a las 09:30 se confirmaron. `Appointment::confirmByAdmin()` solo comprueba estado y fecha futura. | Definir número de puestos/mecánicos y evitar solapes al confirmar, con bloqueo/transacción. Varias citas simultáneas pueden ser válidas si existe capacidad, pero esa capacidad debe estar modelada. |
| Alta | Eliminar un vehículo elimina sus citas | `Vehicle::delete()` ejecuta un DELETE de todas las citas del vehículo. La confirmación de interfaz informa del borrado, pero el historial operativo se pierde. | Archivar/desactivar vehículos y conservar intervenciones; aplicar una política explícita de borrado y conservación. |
| Alta | La credencial local del administrador sigue siendo la de pruebas predecible | Se verificó la coincidencia contra el hash, sin registrar el valor en este informe. La credencial de producción no se ha inspeccionado. | Sustituirla por una contraseña única y comprobar el servidor. No copiar la credencial de pruebas al hosting. |
| Alta | El modelo 3D activo declara una licencia no comercial | Los metadatos de `public/models/audi.glb` declaran CC-BY-NC-SA-4.0. No se ha aportado una autorización comercial aparte. | Aportar permiso compatible con el uso del taller o sustituir el recurso. La [licencia oficial](https://creativecommons.org/licenses/by-nc-sa/4.0/deed.es) contiene la restricción de uso comercial. |
| Alta en puesta en servicio | El envío real depende de una configuración incompleta en local | `SMTP_PASS` local está vacío. El código de envío falla correctamente en ese caso. No se conoce la configuración del hosting. | Configurar SMTP en el servidor y comprobar recuperación, avisos y recordatorios con una cuenta de prueba controlada. No equiparar «formulario probado» con «entrega de correo comprobada». |
| Media | La web habla de turnos disponibles sin consultar ocupación | El formulario genera horas a partir de duración y horario; no consulta reservas existentes. | Mientras sea solicitud, usar «horas solicitables» y confirmar disponibilidad real; posteriormente integrar capacidad y ocupación. |
| Media | Duraciones muy generales por familia | Motor, mantenimiento y embrague usan el mismo bloque de 105 minutos. La reducción solicitada funciona, pero no es una estimación de reparación por operación/motor. | Mantener esos valores como previsión orientativa y permitir al mecánico ajustar duración, tiempos de piezas y margen. No presentarlos como garantía de entrega. |
| Media | Recuperar contraseña no revoca expresamente las otras sesiones abiertas | `PasswordReset::reset()` cambia la contraseña y consume el token; no hay una versión de sesión del usuario que invalide sesiones anteriores. | Incorporar revocación de sesiones al restablecer acceso. Es una conclusión de revisión de código, no una explotación realizada. |
| Media | Una cuenta administrativa compartida y sesiones largas | La administración depende de un usuario/hash de entorno. La duración absoluta es de 16 horas también para administración. | Cuentas por empleado, roles y registro de acciones; caducidad por inactividad adecuada para un equipo de taller compartido. |
| Media | Correos sin historial persistente de entrega | El último aviso se deduplica solo en la sesión. No hay una bandeja persistente de enviados/errores; SMTP aceptado no garantiza recepción. | Guardar remitente interno, destinatario, fecha, estado e identificador; reintentos controlados y deduplicación persistente. |
| Media | Pueden duplicarse recordatorios si dos cron se ejecutan a la vez | El script consulta pendientes, envía y después marca enviado. No se observó reserva atómica del trabajo. | Bloqueo de proceso o cola con reclamación atómica. Riesgo identificado por código; no se enviaron recordatorios concurrentes para probarlo. |
| Media | Datos del vehículo insuficientes para diagnóstico específico | Solo marca/modelo; las referencias actuales tienen límites explícitos y algunas proceden de EE. UU. | Añadir año, combustible y motorización; después contrastar referencias aplicables al mercado y versión. Priorizar cobertura verificada sobre cantidad de códigos. |
| Media | Potencial de consumo alto de datos y GPU | Recursos locales: GLB 5,33 MB, imagen de motor 2,40 MB, Logo PNG 1,14 MB y Logo WebP 0,74 MB. Hay un bucle continuo de animación. No son mediciones de descarga simultánea ni métricas Lighthouse. | Imagen inicial ligera, 3D opcional o diferido, compresión del modelo/texturas y pausa cuando la escena no sea necesaria. Medir antes/después en móvil real. |
| Media | Citas requieren cuenta y vehículo antes de enviar la solicitud | Se ve en el formulario. Es útil para clientes recurrentes, pero añade pasos al primer contacto. No se ha medido abandono. | Añadir una solicitud inicial breve sin cuenta: nombre, teléfono, servicio y vehículo; ofrecer guardar cuenta después. Mantener la cuenta para seguimiento. |
| Media | Las fotos son archivos estáticos con URL | El código no exige sesión para servir el archivo directamente; el nombre aleatorio dificulta adivinarlo, pero conocer/enviar la URL permite acceder. | Decidir si son públicas o privadas. Si deben ser privadas, servirlas con comprobación de propietario/rol y caché privada. No se ha demostrado enumeración de archivos en el hosting. |
| Media | No se observa limpieza de fotos huérfanas ni cuota acumulada por usuario | El borrado de vehículo/cambio de lista no elimina los archivos antiguos de forma evidente. Cinco fotos por vehículo no limita el total si se crean muchos vehículos. | Cuotas, limpieza segura referenciada por BD y límites de almacenamiento. |
| Media | Pruebas de integración antiguas desalineadas | `tests/integration.php` espera una antigua contraseña administrativa fija y que se registre un código desconocido; el controlador actual registra solo códigos conocidos. | Usar configuración y BD exclusivamente de prueba, credenciales efímeras y expectativas actualizadas. No ejecutar ese archivo contra producción. |
| Media | Despliegue manual propenso a mezclar archivos/migraciones | Hay varios ZIP, scripts SQL y rutas antiguas reemplazadas al renderizar. Los incidentes anteriores de fotos ilustran el riesgo, pero no prueban el estado actual del servidor. | Una versión identificada, manifiesto de archivos, migraciones comprobadas, staging y rollback. Verificar archivos ocultos al subir. |

**Comparación con webs similares**

| Referencia pública | Qué observé | Qué tomar para esta aplicación |
| --- | --- | --- |
| [Bosch Car Service](https://www.boschcarservice.com/es/es/buscador-de-talleres/) | Permite localizar taller y explica la solicitud de presupuesto preliminar con datos del vehículo. | Acceso visible a presupuesto, confianza y explicación del siguiente paso. Para un único taller, teléfono/dirección/ruta son más útiles que un buscador nacional. |
| [Midas: diagnóstico electrónico](https://www.midas.es/mantenimiento-coche/diagnostico-electronico) | Diferencia servicios de diagnóstico básico y avanzado, explica alcance y publica importes. | Separar la consulta orientativa OBD de la diagnosis real del taller; explicar qué incluye cada servicio y publicar tarifas propias verificadas, sin copiar precios ajenos. |
| [Norauto: condiciones de reparación](https://www.norauto.es/e/cgr.html) | Documenta presupuesto, autorización de cambios, comunicación de plazos y aviso cuando el coche está listo. No se completó una reserva. | Presupuestos versionados y aceptación del cliente, seguimiento y avisos de recogida. Su home devolvió 403 a la herramienta; la comparación se limita a las páginas accesibles. |
| [Talleres Varsán: contacto](https://www.talleresvarsan.es/contacto/) | Referencia local: dirección, horario, teléfonos y formulario; su navegación enlaza a trabajos e instalaciones. | Fotografías reales del taller y equipo, trabajos autorizados, acceso rápido a cómo llegar y contacto. No se asume que tenga o no tenga un área privada no visible. |

La aplicación propia ofrece más funciones visibles de autoservicio que el formulario público local revisado. No puede afirmarse que sea «mejor que todas» ni más rápida sin comparar recorridos equivalentes en condiciones iguales. Frente a las cadenas, el hueco principal observado es la claridad comercial y el proceso de presupuesto/seguimiento, no la falta de animaciones.

**Cambios comerciales que priorizaría**

1. Hacer «Pedir cita» y «Llamar» las acciones principales del primer pantallazo. La home actual da prioridad visual a «Ver servicios». Conservar WhatsApp como canal complementario.
2. Mostrar una propuesta concreta: taller, ubicación, especialidades reales y cómo se prepara/aprueba el presupuesto.
3. Añadir fotografías reales del equipo/instalaciones y testimonios verificables con autorización y fuente. No inventar reseñas, puntuaciones o certificaciones.
4. Fichas separadas por servicio: síntomas, comprobaciones incluidas, qué no incluye, precio si está definido y siguiente paso. La página actual agrupa casi todo en tres bloques.
5. Convertir el correo libre del mecánico en un seguimiento visible: recibido, en diagnosis, presupuesto pendiente, autorizado, en reparación y listo para recoger. Mantener la escritura de mensajes como complemento.
6. Guardar presupuestos, autorizaciones e intervenciones en el historial del vehículo; exportar un resumen cuando exista un proceso operativo que lo respalde.
7. Mantener horarios, razón social y datos locales coherentes en web y perfil del negocio. El SEO técnico está preparado, pero hace falta comprobar indexación y datos del dominio real.

**Validación ejecutada y resultados**

Pasaron siete pruebas PHP: `session_policy.php`, `audit_regressions.php`, `dtc_catalog.php`, `dtc_vehicle_schedule.php`, `dtc_vehicle_controller.php`, `dtc_query_mysql.php` y `admin_vehicle_email.php`. Pasaron dos pruebas de navegador con vistas reales y transporte simulado: `dtc_schedule_ui.cjs` y `admin_vehicle_email_ui.cjs`.

La reproducción de solapes en SQLite devolvió `SAME_SLOT_CONFIRM_1=accepted` y `SAME_SLOT_CONFIRM_2=accepted`. Esto demuestra la ausencia de control de capacidad en ese método; no demuestra que el taller solo disponga de un puesto.

No se ejecutó `tests/integration.php` porque usa credenciales fijas y modifica datos de la instalación configurada. Tampoco se enviaron correos, se probaron restauraciones ni se midieron LCP/INP/CLS en el dominio público. Pasar los tests existentes no elimina los hallazgos: varias capacidades señaladas todavía no están contempladas por las pruebas.

**Orden de ejecución propuesto**

| Fase | Trabajo | Criterio para darlo por terminado |
| --- | --- | --- |
| 1. Puesta en servicio | Acceso al dominio/HTTPS, credencial definitiva, permiso del modelo 3D, SMTP, fotos, migraciones y restauración de copia de prueba. | Todas las comprobaciones verificadas en el alojamiento con cuentas controladas. |
| 2. Operación | Capacidad de agenda, bloqueo de solapes, archivo sin pérdida de historial y estados de reparación. | Dos confirmaciones concurrentes respetan la capacidad y ninguna eliminación ordinaria destruye el historial. |
| 3. Captación y confianza | Cita breve, páginas de servicios, presupuesto claro, equipo e instalaciones reales. | Una persona nueva puede entender el servicio y solicitar contacto desde móvil sin necesitar aprender el panel. |
| 4. Rendimiento y evolución | 3D diferido, métricas móviles, colas de correo, roles, datos técnicos del vehículo y pruebas de integración aisladas. | Resultados medidos y regresiones cubiertas antes del siguiente despliegue. |

**Referencias locales principales**

- Agenda y confirmación: `app/models/Appointment.php:49`, `app/models/AppointmentSchedule.php:3`, `app/controllers/AppointmentController.php:14`.
- Borrado del historial del vehículo: `app/models/Vehicle.php:57`.
- Duraciones: `app/models/AppointmentService.php:72`.
- Sesiones y recuperación: `config/SessionPolicy.php:4`, `app/models/PasswordReset.php:15`.
- Correo: `app/models/MailService.php`, `app/controllers/AdminVehicleEmailController.php`, `bin/send_appointment_reminders.php`.
- OBD2: `app/models/DtcVehicleKnowledge.php`, `app/controllers/DtcController.php`.
- Escena y recursos: `public/js/scene.js`, `public/models/audi.glb`, `public/img/engine-bay-v2.png`.
- SEO y páginas comerciales: `config/Seo.php`, `app/views/home.php`, `app/views/services.php`, `app/views/contact.php`.

El análisis de licencias se limita a la restricción declarada por el archivo y las condiciones de su licencia; no verifica la existencia de acuerdos privados ni sustituye la revisión de documentos del titular.
