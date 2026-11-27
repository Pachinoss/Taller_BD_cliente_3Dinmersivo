# Asistente local del taller

Ollama ejecuta `qwen3.5:0.8b` (aproximadamente 1,32 GB de descarga) en el Mac. PHP llama únicamente a `127.0.0.1:11434`, sin claves API ni servicios de IA externos. El modelo pequeño tiene limitaciones de comprensión; no sustituye el diagnóstico del taller.

Instalación en otro Mac con Homebrew:

```sh
brew install ollama
brew services start ollama
ollama pull qwen3.5:0.8b
```

Comprobar: `ollama list` y `ollama ps`. Detener: `brew services stop ollama`. Reiniciar: `brew services restart ollama`.

La instalación actual se inicia al acceder a la sesión de macOS. Para responder, el Mac y Ollama deben estar encendidos. En otro alojamiento PHP se necesita un servidor Ollama en ese mismo equipo; subir solamente la web no traslada el modelo ni el servicio.

`LocalAssistant.php` define modelo, instrucciones del taller y enlaces permitidos. No tiene herramientas ni acceso a la base de datos: guía hacia las páginas, no realiza gestiones. `AssistantController.php` valida POST, CSRF (en el router), tamaños, roles y frecuencia. El cliente envía hasta tres intercambios anteriores para mantener el contexto; se conservan solo en memoria de la página, no en la base de datos ni en almacenamiento del navegador. Al recargar la página se reinicia la conversación.

Si Ollama no responde, la interfaz muestra el teléfono 919 515 580. Prueba funcional: `php tests/assistant_http.php` con Apache y Ollama activos. Las preguntas de prueba son ficticias.
