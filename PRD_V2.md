# PRD_V2: Motor Performance — Plataforma Web 3D para Taller Mecánico

## 1. Información del Proyecto

**Nombre del proyecto:** Motor Performance
**Tipo:** Plataforma web para taller mecánico
**Versión:** V2
**Arquitectura:** MVC + POO
**Backend:** PHP 8.x
**Frontend:** HTML5 + CSS3 + JavaScript ES6+
**Base de datos:** MySQL
**Experiencia visual:** 3D interactiva e inmersiva

---

# 2. Visión del Proyecto

Motor Performance tendrá una página web que combine:

* Imagen profesional de taller mecánico.
* Gestión digital de clientes y vehículos.
* Sistema de citas.
* Historial de mantenimiento.
* Alertas de mantenimiento preventivo.
* Asistente basado en IA.
* Experiencia visual 3D.
* Navegación mediante transiciones cinematográficas.

El objetivo no es crear simplemente una web corporativa, sino una **experiencia digital que transmita rendimiento, tecnología y automoción desde el primer segundo**.

La página deberá utilizar el vehículo como elemento visual principal y como parte de la navegación.

---

# 3. Concepto UX/UI: "Entrar en el vehículo"

## 3.1 Página de Inicio

La Home será una escena 3D a pantalla completa.

### Escena inicial

El usuario verá:

* Un vehículo 3D como protagonista.
* Entorno oscuro/profesional inspirado en un taller.
* Iluminación dinámica.
* Reflejos sobre la carrocería.
* Partículas o pequeños efectos ambientales.
* Logotipo de Motor Performance.
* Menú de navegación.
* CTA principal: **"Entrar en Motor Performance"**.

El vehículo deberá transmitir:

> Potencia + precisión + tecnología + rendimiento.

---

# 4. Navegación 3D

La navegación no será únicamente un cambio convencional de página.

Cada sección tendrá una transición visual relacionada con el vehículo.

## 4.1 Home → Login

Cuando el usuario pulse:

**"Acceder a mi cuenta"**

se ejecutará una transición:

1. La cámara comienza a acercarse al vehículo.
2. El vehículo puede reaccionar ligeramente.
3. La cámara se desplaza hacia la puerta.
4. La puerta se abre o se simula la entrada mediante movimiento de cámara.
5. La cámara atraviesa el interior.
6. Aparece el salpicadero/interior.
7. La interfaz del Login aparece integrada visualmente en el interior.
8. Se completa la transición hacia `/login`.

### Resultado esperado

El usuario tendrá la sensación de:

**"Estoy entrando dentro del coche."**

---

# 5. Transiciones entre secciones

Las transiciones deberán ser coherentes con el concepto automovilístico.

### Home → Login

**Entrada al vehículo**

Cámara → puerta → interior → dashboard → login.

### Home → Vehículos

**Acercamiento al vehículo**

Cámara → carrocería → detalle → ficha del vehículo.

### Home → Citas

**Entrada al taller**

Cámara → vehículo → elevador/taller → sistema de citas.

### Home → Historial

**Recorrido mecánico**

Cámara → motor → componentes → historial de mantenimiento.

### Home → IA

**HUD / ordenador de a bordo**

La cámara se desplaza hacia el interior del vehículo y aparece una interfaz futurista de asistencia.

---

# 6. Tecnología 3D

Para implementar la experiencia 3D se utilizará:

### Three.js

Three.js será la tecnología principal para renderizar escenas 3D en navegador.

Se utilizarán:

* WebGL.
* Modelos `.glb` / `.gltf`.
* Cámaras 3D.
* Luces.
* Materiales PBR.
* Animaciones.
* Interpolaciones.
* Control de cámara.
* Efectos de postprocesado cuando sean necesarios.

### GSAP

GSAP será utilizado para controlar:

* Transiciones.
* Movimiento de cámara.
* Animaciones.
* Entrada/salida de elementos.
* Secuencias cinematográficas.
* Sincronización entre 3D y UI.

---

# 7. Estrategia de Rendimiento 3D

La experiencia 3D deberá ser espectacular pero no perjudicar la velocidad de carga.

## Requisitos

* Modelos GLTF/GLB optimizados.
* Texturas comprimidas.
* Lazy Loading.
* Carga progresiva.
* Reducción de polígonos cuando sea necesario.
* Uso de LOD cuando resulte conveniente.
* Compresión de modelos.
* Suspensión de animaciones cuando la escena no sea visible.

## Adaptación por dispositivo

### Desktop

Experiencia 3D completa.

### Tablet

Experiencia 3D optimizada.

### Móvil

Experiencia simplificada.

Si el dispositivo no tiene suficiente capacidad gráfica:

**Fallback automático a una versión 2D/2.5D.**

Nunca deberá aparecer una pantalla rota o una escena incompleta.

---

# 8. Arquitectura del Sistema

El backend continuará utilizando arquitectura:

**MVC + POO**

```text
Motor Performance
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── 3d/
│   │       ├── vehicle.glb
│   │       ├── interior.glb
│   │       └── workshop.glb
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   ├── Services/
│   └── Core/
│
├── config/
│
└── routes/
```

---

# 9. Backend

## PHP 8.x

El backend se desarrollará utilizando PHP 8.x.

Se aplicará:

* Programación Orientada a Objetos.
* MVC.
* PDO.
* Prepared Statements.
* Validación de datos.
* Gestión de sesiones.
* Control de permisos.
* Arquitectura modular.

---

# 10. Modelos

## Usuario.php

Responsabilidades:

* Registro.
* Login.
* Logout.
* Recuperación de contraseña.
* Actualización de datos.
* Gestión de sesión.

---

## Vehiculo.php

Responsabilidades:

* Crear vehículo.
* Editar vehículo.
* Eliminar vehículo.
* Obtener vehículos del usuario.
* Obtener información técnica.
* Gestionar kilometraje.
* Gestionar fotografías.

---

## Mantenimiento.php

Responsabilidades:

* Crear mantenimiento.
* Consultar mantenimientos.
* Calcular próximos mantenimientos.
* Detectar mantenimiento vencido.
* Generar alertas.

---

## Cita.php

Responsabilidades:

* Crear cita.
* Modificar cita.
* Cancelar cita.
* Consultar disponibilidad.
* Cambiar estado.

Estados:

```text
pendiente
confirmada
en_proceso
finalizada
cancelada
```

---

## Historial.php

Gestionará:

* Reparaciones.
* Revisiones.
* Cambios de aceite.
* Frenos.
* Neumáticos.
* Distribución.
* Averías.
* Otros trabajos.

---

# 11. Controladores

## HomeController.php

Gestionará:

* Página principal.
* Carga de la experiencia 3D.
* Configuración inicial de la escena.

---

## AuthController.php

Gestionará:

* Login.
* Registro.
* Logout.
* Recuperación de contraseña.

---

## VehiculoController.php

Gestionará:

* CRUD de vehículos.
* Fotografías.
* Datos técnicos.

---

## MantenimientoController.php

Gestionará:

* Alertas.
* Revisiones.
* Próximos mantenimientos.

---

## CitaController.php

Gestionará:

* Solicitud de citas.
* Disponibilidad.
* Estado de las citas.

---

## IAController.php

Será el controlador encargado de comunicarse con el servicio de IA.

---

# 12. Dashboard del Cliente

Después del login, el usuario accederá a su panel.

## Elementos principales

### Cabecera

* Logo Motor Performance.
* Nombre del usuario.
* Notificaciones.
* Menú.

### Resumen

```text
MI VEHÍCULO

BMW Serie 3
125.430 km

Estado:
████████░░ 80%

Próximo mantenimiento:
1.200 km
```

---

# 13. Ficha del Vehículo

La ficha mostrará:

* Marca.
* Modelo.
* Año.
* Matrícula.
* Kilometraje.
* Motor.
* Combustible.
* Potencia.
* Fotografía.
* Historial.
* Próximos mantenimientos.

---

# 14. Sistema de Mantenimiento Preventivo

El sistema calculará automáticamente las próximas revisiones.

Ejemplo:

```text
Cambio de aceite
Último cambio: 120.000 km
Intervalo: 15.000 km

Próximo:
135.000 km
```

Si:

```text
km_actual >= km_limite
```

se generará:

**⚠️ Mantenimiento recomendado**

También se podrán generar avisos basados en fecha.

---

# 15. Sistema de Citas

El cliente podrá:

1. Seleccionar vehículo.
2. Seleccionar tipo de servicio.
3. Introducir problema.
4. Seleccionar fecha.
5. Seleccionar horario.
6. Confirmar solicitud.

Ejemplo:

```text
¿Qué necesita tu vehículo?

○ Mantenimiento
○ Frenos
○ Neumáticos
○ Diagnóstico
○ Avería
○ Otro
```

---

# 16. Asistente IA

La IA funcionará como asistente del taller.

## Funciones

El usuario podrá explicar:

> "El coche hace un ruido cuando giro a la izquierda."

La IA podrá:

* Identificar información relevante.
* Formular preguntas.
* Clasificar la solicitud.
* Detectar posibles categorías de avería.
* Recomendar solicitar una cita.
* Preparar las notas para el taller.

### Importante

La IA **no realizará diagnósticos mecánicos definitivos**.

Su función será de:

**orientación + recopilación de información + asistencia en la cita.**

---

# 17. Flujo IA → Cita

```text
Usuario
   ↓
Chat IA
   ↓
Recopilación de información
   ↓
Clasificación del problema
   ↓
Resumen
   ↓
Selección del vehículo
   ↓
Fecha
   ↓
Hora
   ↓
Solicitud de cita
   ↓
Base de datos
```

La información recopilada por la IA podrá almacenarse en:

`citas.notas_ia`

---

# 18. Base de Datos

## usuarios

```text
id
nombre
email
password
telefono
created_at
updated_at
```

## vehiculos

```text
id
usuario_id
marca
modelo
año
matricula
km_actual
motor
combustible
potencia
foto_url
created_at
updated_at
```

## historial_trabajos

```text
id
vehiculo_id
fecha
descripcion
tipo_averia
kilometraje
coste
created_at
```

## mantenimientos_programados

```text
id
vehiculo_id
tipo
descripcion
km_limite
fecha_proxima
estado
created_at
```

## citas

```text
id
usuario_id
vehiculo_id
fecha_cita
hora_cita
servicio
descripcion
notas_ia
estado
created_at
updated_at
```

---

# 19. Seguridad

Se implementarán:

* PDO.
* Prepared Statements.
* Password Hashing mediante `password_hash()`.
* Verificación mediante `password_verify()`.
* Protección CSRF.
* Validación de formularios.
* Sanitización de entradas.
* Control de sesiones.
* Protección de rutas privadas.
* Control de autorización.
* Rate limiting para autenticación.
* Gestión segura de subida de imágenes.

Nunca se almacenarán contraseñas en texto plano.

---

# 20. Frontend

## HTML5

Estructura semántica.

## CSS3

Se utilizará:

* Flexbox.
* CSS Grid.
* Variables CSS.
* Animaciones.
* Transiciones.
* Responsive Design.
* Media Queries.
* Diseño modular.

## JavaScript ES6+

Se utilizará para:

* AJAX / Fetch.
* Comunicación con PHP.
* Validaciones.
* UI dinámica.
* Sistema de navegación.
* Integración con Three.js.
* Integración con GSAP.
* Animaciones.

---

# 21. Sistema de navegación

Se recomienda utilizar un sistema de rutas como:

```text
/
 /login
 /registro
 /dashboard
 /vehiculos
 /vehiculos/{id}
 /mantenimiento
 /citas
 /ia
 /perfil
```

Las transiciones 3D deberán producirse antes o durante el cambio de vista.

---

# 22. Experiencia Visual

## Identidad

Motor Performance deberá transmitir:

* Potencia.
* Precisión.
* Tecnología.
* Exclusividad.
* Profesionalidad.
* Rendimiento.

## Estética

Se recomienda una dirección visual:

**Automoción premium + Motorsport + tecnología.**

Elementos:

* Negro.
* Gris metálico.
* Blanco.
* Iluminación de alto contraste.
* Efectos HUD.
* Tipografía moderna.
* Líneas técnicas.
* Microanimaciones.

---

# 23. Microinteracciones

La interfaz deberá reaccionar al usuario.

Ejemplos:

### Hover sobre vehículo

El vehículo puede:

* Girar ligeramente.
* Resaltar zonas.
* Cambiar iluminación.

### Hover sobre botón

* Animación de iluminación.
* Cambio de profundidad.
* Feedback visual.

### Scroll

La cámara podrá desplazarse progresivamente por la escena.

---

# 24. Carga inicial

Para evitar una pantalla vacía mientras se carga el modelo 3D:

```text
MOTOR
PERFORMANCE

INITIALIZING SYSTEM...

████████████░░░ 87%
```

Una vez cargado:

```text
ENTER MOTOR PERFORMANCE
```

La animación deberá ser corta y no bloquear innecesariamente al usuario.

---

# 25. Responsive Design

La plataforma deberá funcionar correctamente en:

* Desktop.
* Mac.
* Windows.
* Tablets.
* Android.
* iPhone.

Breakpoints orientativos:

```text
Mobile: < 768px
Tablet: 768px - 1024px
Desktop: > 1024px
```

---

# 26. Accesibilidad

Aunque la experiencia principal sea 3D, deberá existir una alternativa accesible.

Se deberá permitir:

* Navegación mediante teclado.
* `prefers-reduced-motion`.
* Contraste suficiente.
* Textos legibles.
* Botones accesibles.
* Fallback cuando WebGL no esté disponible.

Si el usuario tiene activada la reducción de movimiento:

**No se ejecutarán transiciones 3D cinematográficas agresivas.**

---

# 27. SEO

La web pública deberá estar optimizada para buscadores.

Implementar:

* HTML semántico.
* Meta title.
* Meta description.
* Open Graph.
* URLs amigables.
* Sitemap.
* Robots.txt.
* Schema.org para negocio local.
* Optimización de imágenes.
* Core Web Vitals.

La experiencia 3D no deberá impedir que Google pueda interpretar el contenido principal de la página.

---

# 28. Panel de Administración

Se recomienda incorporar posteriormente un panel privado para Motor Performance.

## Funciones

### Clientes

* Listar clientes.
* Consultar información.
* Gestionar vehículos.

### Vehículos

* Consultar vehículos.
* Modificar kilometraje.
* Añadir trabajos.

### Mantenimientos

* Crear mantenimiento.
* Marcar como realizado.
* Programar siguiente revisión.

### Citas

* Calendario.
* Confirmar.
* Cancelar.
* Finalizar.

### Historial

* Registrar reparaciones.
* Registrar averías.
* Añadir costes.

---

# 29. Fases de Desarrollo

## FASE 1 — Arquitectura

* Crear estructura MVC.
* Configurar PHP.
* Configurar MySQL.
* Crear conexión PDO.
* Crear sistema de rutas.
* Crear clases base.

### Resultado

Backend MVC funcional.

---

# FASE 2 — Base de Datos

* Crear tablas.
* Relaciones.
* Foreign Keys.
* Índices.
* Integridad referencial.

### Resultado

Base de datos funcional.

---

# FASE 3 — Autenticación

* Registro.
* Login.
* Logout.
* Sesiones.
* Protección de rutas.
* Recuperación de contraseña.

### Resultado

Sistema de usuarios funcional.

---

# FASE 4 — Gestión de Vehículos

* CRUD.
* Fotos.
* Kilometraje.
* Ficha técnica.

### Resultado

Cada cliente podrá gestionar sus vehículos.

---

# FASE 5 — Mantenimiento

* Intervalos.
* Cálculos.
* Alertas.
* Historial.

### Resultado

Sistema preventivo funcional.

---

# FASE 6 — Sistema de Citas

* Calendario.
* Disponibilidad.
* Solicitud.
* Estados.
* Notificaciones.

### Resultado

Reserva de citas funcional.

---

# FASE 7 — IA

* Interfaz de chat.
* API de IA.
* Contexto del vehículo.
* Clasificación de solicitudes.
* Generación de notas.
* Integración con citas.

### Resultado

Asistente IA integrado.

---

# FASE 8 — Motor 3D

* Integración Three.js.
* Importación del vehículo.
* Iluminación.
* Cámara.
* Entorno.
* Animaciones.
* Optimización.

### Resultado

Home 3D funcional.

---

# FASE 9 — Transiciones Cinematográficas

Implementar:

```text
HOME
 ↓
VEHÍCULO
 ↓
CÁMARA
 ↓
INTERIOR
 ↓
LOGIN
```

Posteriormente:

```text
VEHÍCULO
 ↓
TALLER
 ↓
CITAS
```

y:

```text
VEHÍCULO
 ↓
MOTOR
 ↓
HISTORIAL
```

### Resultado

Sistema de navegación inmersivo.

---

# FASE 10 — Responsive + Fallback

* Optimización móvil.
* Detección de capacidades.
* Fallback 2D.
* Reducción de animaciones.
* Optimización WebGL.

---

# FASE 11 — Seguridad

Auditoría de:

* Autenticación.
* Sesiones.
* SQL Injection.
* XSS.
* CSRF.
* Uploads.
* Permisos.

---

# FASE 12 — Testing

### Backend

* Modelos.
* Controladores.
* Autenticación.
* Base de datos.

### Frontend

* Navegación.
* Formularios.
* Responsive.

### 3D

* FPS.
* Tiempo de carga.
* WebGL.
* Diferentes dispositivos.

---

# FASE 13 — Deploy

Servidor:

```text
PHP 8.x
MySQL
HTTPS
Apache/Nginx
```

Configurar:

* Dominio.
* SSL.
* Base de datos.
* Variables de entorno.
* Backups.
* Logs.
* Caché.

---

# 30. KPIs del Proyecto

El proyecto se considerará satisfactorio cuando:

* El usuario pueda registrarse.
* Pueda iniciar sesión.
* Pueda añadir vehículos.
* Pueda consultar sus vehículos.
* Pueda consultar su historial.
* Reciba alertas de mantenimiento.
* Pueda solicitar citas.
* Pueda utilizar el asistente IA.
* El administrador pueda gestionar clientes y citas.
* La Home tenga experiencia 3D.
* Las transiciones entre secciones sean fluidas.
* La experiencia funcione correctamente en desktop y móvil.
* La versión 3D no comprometa significativamente el rendimiento.

---

# 31. Requisito diferencial del proyecto

El elemento diferencial de Motor Performance será:

> **La web no se limitará a mostrar un vehículo: el vehículo será el punto de entrada a toda la experiencia digital.**

La navegación deberá hacer sentir al usuario que está pasando:

**de la carretera → al vehículo → al taller → al sistema digital de Motor Performance.**

Esto convertirá la web en una pieza de branding interactivo y no únicamente en un panel de gestión.

---

# 32. Stack Tecnológico Final

| Capa          | Tecnología            |
| ------------- | --------------------- |
| Backend       | PHP 8.x               |
| Arquitectura  | MVC                   |
| Paradigma     | POO                   |
| Base de datos | MySQL                 |
| Modelado BD   | MySQL Workbench       |
| Acceso BD     | PDO                   |
| Frontend      | HTML5                 |
| Estilos       | CSS3                  |
| JavaScript    | ES6+                  |
| 3D            | Three.js              |
| Animaciones   | GSAP                  |
| Modelos 3D    | GLTF / GLB            |
| Comunicación  | Fetch / AJAX          |
| IA            | API de IA             |
| Seguridad     | PDO + Sessions + CSRF |
| Servidor      | Apache/Nginx          |
| Protocolo     | HTTPS                 |

---

# 33. Resultado Final Esperado

Motor Performance deberá presentar una experiencia web donde el usuario pueda:

**1. Llegar a la Home**

↓

**2. Ver el vehículo 3D**

↓

**3. Interactuar con él**

↓

**4. Entrar virtualmente en el vehículo**

↓

**5. Acceder al Login**

↓

**6. Entrar en su Dashboard**

↓

**7. Consultar sus vehículos**

↓

**8. Consultar mantenimiento e historial**

↓

**9. Hablar con la IA**

↓

**10. Solicitar una cita**

Todo el ecosistema deberá compartir una misma identidad visual y tecnológica.

## Concepto de producto

**Motor Performance**

> **Tu coche. Tu historial. Tu taller. Todo en un solo lugar.**
