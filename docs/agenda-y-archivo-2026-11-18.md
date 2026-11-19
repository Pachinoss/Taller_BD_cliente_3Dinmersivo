**Mejoras de agenda e historial — 18 de noviembre de 2026**

Continuación de la auditoría del 17 de noviembre. El titular ha indicado que el taller atiende **un vehículo a la vez**.

**Agenda**

La capacidad predeterminada es 1 y puede configurarse con `WORKSHOP_CAPACITY="1"` en el entorno del servidor. No hace falta añadirla al `.env` existente si se mantiene un solo puesto. Los valores admitidos son enteros de 1 a 50.

Las solicitudes pueden coincidir: permanecen pendientes hasta que el mecánico decida. Al confirmar, se calcula la duración de todos los servicios elegidos y se compara con las citas confirmadas. Los solapes parciales también se rechazan; una cita que empieza justo cuando termina otra puede confirmarse. Cancelar una cita libera su ocupación.

La confirmación usa una transacción y una fila de bloqueo InnoDB compartida por las conexiones PHP. Dos confirmaciones simultáneas se serializan y la segunda vuelve a comprobar la ocupación ya confirmada por la primera. La tabla `taller_agenda_lock` debe existir y contener la fila id=1. No se crean tablas desde las peticiones web.

La interfaz muestra un error de conflicto y mantiene la solicitud pendiente cuando no cabe. Las horas del formulario se describen como **solicitables**; no se promete disponibilidad sin confirmación del taller. Las duraciones son las ya acordadas: 105, 30 o 15 minutos por servicio, sumadas cuando se eligen varios.

No se cancelan ni mueven citas anteriores automáticamente. Si ya existían solapes confirmados, el mecánico debe revisarlos y reorganizarlos. Las duraciones de las citas se calculan a partir de sus servicios con la configuración vigente; todavía no existe un editor de duración individual por intervención.

**Archivo de vehículos**

El botón del garaje pasa de «Eliminar» a «Archivar». El archivo guarda `vehiculos.archivado_en`, oculta el coche en el garaje activo y lo excluye de nuevas solicitudes, ediciones y selección OBD2. Conserva la fila del vehículo, fotos, consultas y citas. El cliente sigue viendo sus citas históricas; el administrador puede reconocer que pertenecen a un vehículo archivado.

La foto de perfil seleccionada se conserva aunque proceda del vehículo archivado. La comprobación de pertenencia de esa foto sigue limitándose al mismo cliente.

Para archivar hay que cancelar primero las citas futuras pendientes o confirmadas del coche; también se rechaza un trabajo confirmado que ya empezó pero cuya duración todavía no terminó. El archivo y la confirmación comparten el bloqueo de agenda. Crear una solicitud bloquea y comprueba la fila del vehículo para impedir que una petición simultánea reserve un coche que acaba de archivarse.

El endpoint DELETE de vehículos se conserva por compatibilidad, pero su operación ahora archiva; no borra filas. Esta mejora no modifica los botones existentes para borrar una cita cancelada ni añade todavía una pantalla para restaurar vehículos archivados. Los datos conservados permiten implementar esa gestión después.

**Instalación en el hosting**

1. Hacer una copia privada de la base.
2. Seleccionar la base del alojamiento en phpMyAdmin e importar `actualizacion-agenda-historial.sql`. El archivo reúne las migraciones 13 y 14 y puede repetirse; también sirve si no se había aplicado la actualización OBD2 anterior.
3. Subir el contenido de `actualizacion-agenda-historial.zip` sobre la web existente conservando las carpetas. No sustituye `.env`, fotos, datos ni dependencias. Incluye las mejoras anteriores de OBD2, correos en acordeón y protección de fotos.
4. Recargar con Ctrl + F5. Comprobar confirmación de franjas, rechazo de conflictos y archivo de un coche de prueba sin citas futuras activas.

La migración se aplicó en la base local, sin borrar datos, y se comprobó dos veces. El alojamiento sigue pendiente de actualizar. La instalación nueva y el migrador CLI incluyen también la tabla y columna nuevas.

**Pruebas**

`tests/agenda_archive.php` utiliza SQLite en memoria para comprobar solapes, citas contiguas, liberación de franjas, capacidad, propietario y conservación del historial. `tests/agenda_mysql.php` usa tablas aisladas de nombre aleatorio en MySQL local y dos procesos PHP independientes. Las tablas de prueba se eliminan al terminar, sin consultar ni modificar filas de clientes reales. El resultado esperado es una confirmación y un conflicto para el mismo puesto/hora.

Se mantienen las pruebas anteriores de seguridad, OBD2 y correo simulado. No se envían correos reales durante estas pruebas.

**Pendientes de la auditoría**

Esta actualización cierra los hallazgos de solapes al confirmar y pérdida de historial al retirar un vehículo. Continúan pendientes la credencial definitiva del administrador, el permiso comercial del modelo 3D, la configuración/entrega SMTP del hosting y las mejoras de presupuesto, seguimiento y rendimiento. No se han cambiado contraseñas ni sustituido el recurso visual.
