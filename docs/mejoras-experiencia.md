# Propuestas para cliente y administrador

Revisión inicial del código, 17/09/2026. Son propuestas, no funcionalidades implementadas ni una auditoría exhaustiva.

## Prioridad alta

- Agenda de administración con búsqueda por nombre o matrícula y filtros por día y estado. Actualmente admin.php imprime todas las citas: añadir paginación al crecer el volumen.
- Disponibilidad del taller: franjas, capacidad, vacaciones y confirmación explícita. Diferenciar una solicitud de una cita confirmada y permitir reprogramación sin cancelar y volver a introducir todo.
- Resumen en el panel del cliente: próxima cita, vehículo y acciones principales a la vista.
- Acceso recuperable: recuperación de contraseña y verificación del correo. Sustituir la credencial provisional del administrador antes de compartir acceso público.
- Pruebas en móviles reales de la escena 3D y un modo ligero opcional. Ya existen ajustes de resolución y movimiento reducido: medir antes de modificar.

## Segunda fase

- Historial por vehículo con intervenciones, kilómetros y documentos.
- Asociar cada consulta DTC a un vehículo concreto y permitir adjuntarla a una cita. El listado actual del administrador muestra los vehículos del cliente en conjunto.
- Estados de trabajo: recibido, en revisión, presupuesto pendiente y listo para recoger, con avisos al cliente.
- Asistente que conserve el contexto de navegación y proponga acciones claras. Actualmente orienta, pero no realiza gestiones ni consulta la base de datos.
- Registro de acciones del administrador y archivo de citas para conservar trazabilidad.

## Validación con otra persona

Usar pruebas.html para recorrer registro, vehículos, citas, DTC, asistente y administración. Recoger dispositivo, pasos para reproducir, resultado esperado y resultado observado. Probar también teclado, móvil y red lenta.
