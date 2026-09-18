# Compartir la aplicación desde VS Code

La página de bienvenida para la persona que prueba es /Taller_BD_cliente/pruebas.html. Incluye un recorrido y descarga de observaciones. No envía informes automáticamente.

1. Abre la carpeta del proyecto en VS Code. Mantén MySQL y Ollama activos.
2. En su terminal, desde la raíz del proyecto, ejecuta:

   `/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8085 bin/preview-router.php`

3. Abre http://127.0.0.1:8085/Taller_BD_cliente/pruebas.html y comprueba la app.
4. Abre la paleta de comandos de VS Code y busca `Ports: Focus on Ports View`. Selecciona `Forward a Port` e introduce `8085`. Inicia sesión si VS Code lo solicita.
5. El puerto es privado inicialmente. Para que otra persona pueda abrirlo sin tu cuenta, cambia `Port Visibility` a `Public`. Cualquier persona con ese enlace podrá acceder al servicio: antes de hacerlo, cambia la contraseña provisional del administrador y utiliza datos de prueba. El administrador admite ADMIN_PASSWORD_HASH como variable de entorno del proceso PHP.
6. Copia `Forwarded Address` y añade `/Taller_BD_cliente/pruebas.html`. Ese es el enlace que debes compartir, no localhost. La raíz del servidor de pruebas también redirige a esa página.
7. Mantén el ordenador despierto, VS Code, la terminal, MySQL y Ollama en marcha. Al terminar, detén el reenvío del puerto y el servidor con Ctrl+C.

El router de pruebas solo sirve la aplicación y los recursos permitidos; no publica phpMyAdmin ni otras carpetas de XAMPP. Las acciones usan la base de datos configurada actualmente: no es una copia aislada. El correo de contacto puede enviarse realmente.

No usar Live Server para esta aplicación: necesita ejecutar PHP.

Documentación oficial consultada: https://code.visualstudio.com/docs/debugtest/port-forwarding
