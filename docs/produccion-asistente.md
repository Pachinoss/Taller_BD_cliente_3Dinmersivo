# Producción del asistente — decisiones guardadas

Fecha: 17 de septiembre de 2026.

El usuario quiere mantener PHP, MVC, PDO y la IA local gratuita. No migrar a Firebase. Estas indicaciones se guardan para recuperarlas más adelante; no representan un despliegue realizado.

1. Usar un servidor que permita ejecutar PHP, MySQL 8 y Ollama de forma permanente. El alojamiento compartido debe confirmar expresamente que admite Ollama.
2. Dimensionar el servidor mediante pruebas. Los 4 GB de RAM propuestos son un punto de partida para pocas solicitudes, no una garantía de capacidad.
3. Instalar Apache con reescritura de URL, PHP con PDO MySQL y cURL y MySQL 8. Los SQL actuales usan utf8mb4_0900_ai_ci; MariaDB requiere adaptar la intercalación.
4. Subir el proyecto y configurar las credenciales de la base de datos fuera del acceso público. Importar SQL/00_instalacion_completa.sql para una instalación nueva; no ejecutar el script de vaciado.
5. Revisar las rutas absolutas /Taller_BD_cliente/ si se publica directamente en la raíz del dominio.
6. Instalar Ollama en el mismo servidor y descargar qwen3.5:0.8b. La instalación local del Mac no se transfiere al subir los archivos de la web.
7. Configurar Ollama como servicio con inicio automático. PHP debe poder acceder a 127.0.0.1:11434; no publicar ese puerto en Internet.
8. Configurar dominio, HTTPS y credenciales definitivas de administración.
9. Comprobar registro, inicio de sesión, vehículos, citas, DTC y asistente. Medir respuestas simultáneas y verificar el mensaje alternativo de contacto si Ollama falla.
10. Configurar el envío de correo y programar el recordatorio diario de citas siguiendo bin/README.md. Comprobar la entrega real.
11. Mantener copias de seguridad, actualizaciones y supervisión de errores.

La ejecución local del modelo no lleva una tarifa de API por consulta; el servidor, dominio y mantenimiento pueden tener coste.

Referencia del funcionamiento actual: config/ASISTENTE_LOCAL.md.
