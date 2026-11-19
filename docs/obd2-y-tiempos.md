# OBD2 por vehículo y duración de las citas

Actualización del 12 de noviembre de 2026.

## Funcionamiento

El panel del cliente permite seleccionar uno de sus vehículos antes de consultar un DTC. Si solo tiene uno, se selecciona automáticamente; también puede hacer una consulta general. La API obtiene la marca y el modelo de la base de datos y rechaza vehículos de otro cliente. No se envían matrículas, cuentas ni VIN a servicios externos: las referencias se consultan en un catálogo local.

Se añaden 17 definiciones al catálogo: P0087, P0088, P00C6, P0191, P0443, P0452, P0456, P0457, P0460, P0496, P0506, P2195, P2196, P2014, P2015, P0A80 y P0A7F. Los 70 registros CSV y las definiciones anteriores se conservan.

Las referencias relacionadas cubren Ford Focus, Volkswagen con los motores indicados en el boletín, determinados Toyota con batería de tracción, Honda CR-V y determinados Kia Optima/Sorento/Sportage. P1450 se interpreta en el contexto Ford Focus documentado y P1326 en el contexto Kia documentado; no se asignan sus significados a otras marcas o modelos.

La aplicación guarda marca y modelo, pero no año, motor, mercado ni VIN. Por ello, cada referencia se muestra como **aplicación no confirmada**, con su alcance y enlace al fabricante. Fuera de estas coincidencias, se conserva la orientación general y se indica que no hay una referencia específica verificada. No es una cobertura universal de todas las marcas ni un diagnóstico de la pieza averiada. Las fuentes de las referencias son de mercado estadounidense; no confirman campañas, garantías o reparaciones aplicables a una unidad española.

El administrador ve el vehículo de la consulta y la misma referencia que el cliente. Se mantiene una entrada por cliente/código: volver a consultar el mismo código actualiza su fecha y el vehículo de esa última consulta. Las entradas antiguas siguen como consultas generales. Si se elimina el vehículo, el enlace de lectura deja de resolver y no se muestran datos de otro propietario.

## Fuentes primarias revisadas

- [Ford: resumen de funcionamiento OBD de gasolina 2020–2023, revisión 23/10/2023](https://www.fordservicecontent.com/Ford_Content/Catalog/OBDII/OBD-Operations-Summary-Gasoline-2020-2023-Update.pdf). Definiciones de combustible, EVAP, ralentí y oxígeno. No se trasladan los umbrales específicos del documento a otros motores.
- [Ford: referencia 18S32, suplemento de 2019](https://static.nhtsa.gov/odi/rcl/2018/RCMN-18V735-4315.pdf). Determinados Focus 2.0 GDI/GTDI, 2012–2018; elegibilidad por VIN. La referencia se usa como contexto técnico, no como confirmación de una campaña vigente.
- [Volkswagen: 2045138/4, 29/06/2017](https://static.nhtsa.gov/odi/tsbs/2017/MC-10158548-9999.pdf). P2014/P2015 y revisión de la admisión en los motores BPY/CCTA/CBFA indicados. No se extiende a Audi, SEAT ni Škoda por pertenecer al mismo grupo.
- [Toyota: T-SB-0074-20, 05/08/2020](https://static.nhtsa.gov/odi/tsbs/2020/MC-10179698-9999.pdf). Batería de tracción y refrigeración en los modelos/versiones/años enumerados. Se descartó T-SB-0013-14 porque Toyota lo declaró obsoleto en 2020. No se afirma que la limpieza resuelva un código de batería.
- [Honda: 18-124, versión 2, 12/01/2019](https://static.nhtsa.gov/odi/tsbs/2019/MC-10152741-0001.pdf). CR-V 2017–2018 EX/EX-L/Touring; aplicabilidad por VIN. Se muestra como referencia de software, sin ordenar reparaciones automáticas.
- [Kia: PI1802, revisión de 2019](https://static.nhtsa.gov/odi/tsbs/2019/MC-10167227-0001.pdf). KSDS/P1326 en determinadas motorizaciones y fechas de Optima, Sorento y Sportage. No se declara que el código pruebe daño interno ni se indica seguir conduciendo.

Los textos de ayuda son resúmenes propios. Los PDF no se redistribuyen en el paquete; la interfaz enlaza a los documentos originales.

## Tiempos

| Grupo de servicios | Antes | Ahora |
| --- | ---: | ---: |
| Mantenimiento y motor | 120 min | 105 min |
| Tecnología y confort / reprogramaciones | 45 min | 30 min |
| Seguridad y rodaje / ITV y otros | 30 min | 15 min |

Los Stage 1/2/3 antiguos también pasan de 45 a 30 minutos. Cada servicio elegido descuenta sus propios 15 minutos; por ejemplo, mantenimiento + frenos + diagnóstico pasa de 195 a 150 minutos. PHP y el formulario usan la misma configuración. Los turnos no cruzan el descanso 14:00–16:00 ni el cierre de las 18:00, y siguen cerrados sábados y domingos. No se cambian las fechas u horas de citas ya guardadas. Son tiempos orientativos del taller, no tiempos oficiales de reparación derivados de los boletines.

## Despliegue en el hosting

1. Hacer una copia privada de la base de datos.
2. Seleccionar la base del alojamiento en phpMyAdmin e importar **13_dtc_por_vehiculo.sql**. Añade una columna nullable y puede repetirse. No lleva CREATE DATABASE ni USE con nombre local.
3. Descomprimir **actualizacion-obd2-tiempos.zip** sobre la web existente, conservando las carpetas y sustituyendo los archivos incluidos. El ZIP incluye el acordeón de correos y la corrección de fotos anteriores; no incluye `.env`, credenciales ni fotos de clientes. Los archivos ocultos `.htaccess` también deben reemplazarse.
4. Recargar con Ctrl + F5 y comprobar una consulta general, otra con vehículo y la duración al seleccionar servicios. No hace falta recrear ni vaciar tablas.

El esquema de instalación nueva ya incluye la columna. La migración se ha aplicado únicamente a la base local; falta importarla en el alojamiento.

## Validación

- Catálogo anterior, 17 definiciones añadidas y separación de fabricantes.
- Controlador con SQLite efímero: propietario, parámetros inválidos y vehículo guardado en el registro.
- Consultas reales MySQL sobre tablas TEMPORARY ficticias: inserción, actualización y lectura por vehículo sin modificar datos reales.
- Duraciones individuales/combinadas, Stage antiguos, límites horarios y fines de semana.
- Navegador con vistas reales, API simulada y sin correos: selección del vehículo, fuentes y límites visibles, y resumen de cita de 150 minutos para la combinación de ejemplo.
