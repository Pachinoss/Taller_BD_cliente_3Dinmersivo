# Plan y auditoría SEO/GEO — 27/09/2026

## Alcance y método

Se revisaron las rutas y el HTML generado por la aplicación, el contenido de las páginas públicas, los enlaces internos, los metadatos, los recursos principales y las integraciones presentes en el código. Se contrastaron búsquedas locales de intención comercial y la documentación actual de Google Search Central. **No se dispone de Search Console, Perfil de Empresa, analítica consentida ni datos de volumen de búsqueda**; por tanto, las prioridades de palabras clave son hipótesis basadas en intención y relevancia, no cifras de tráfico ni promesas de posicionamiento.

Para visibilidad en respuestas generadas por IA, Google recomienda el mismo fundamento: páginas accesibles, contenido original y útil, información verificable y una estructura técnica clara. No se añadieron textos artificiales ni archivos `llms.txt` sin una necesidad demostrada. Referencia: [guía de Google sobre búsqueda con IA](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide).

## Mapa de búsquedas objetivo

| Intención | Consulta principal | Variantes de cola larga | Página |
| --- | --- | --- | --- |
| Taller local | taller mecánico Moraleja de Enmedio | taller de coches en Moraleja de Enmedio; taller mecánico cerca de Avenida Fuenlabrada 34 | Inicio |
| Servicios | mantenimiento y reparación de coches Moraleja de Enmedio | cambio de aceite y filtros coche Moraleja de Enmedio; revisión de frenos coche Moraleja de Enmedio | Servicios |
| Diagnóstico | diagnóstico electrónico coche Moraleja de Enmedio | diagnóstico OBD coche Moraleja de Enmedio; qué significa un código DTC del coche | Servicios y FAQ |
| Conversión | pedir cita taller mecánico Moraleja de Enmedio | solicitar cita para revisión del coche; pedir cita para diagnóstico electrónico | Solicitar cita |
| Marca y contacto | JADRIAN Motor Performance Moraleja de Enmedio | teléfono JADRIAN Motor Performance; dirección del taller JADRIAN | Contacto |

Las páginas de resultados consultadas muestran competencia local para mantenimiento, diagnóstico y taller mecánico en Moraleja de Enmedio; la selección anterior busca cubrir esas necesidades reales con servicios que el formulario ofrece. No se crean páginas por cada municipio ni se afirma cobertura donde el taller no la ha confirmado.

Ejemplos de páginas locales que aparecen en estas búsquedas: [taller de mantenimiento en Moraleja de Enmedio](https://www.gasoleosmoraleja.es/taller), [taller mecánico local](https://mecanicamontoya.com/contacto/) y [servicios de reparación en la zona](https://talleres-fuenlabrada.es/taller-mecanica-rapida-recomendado-fuenlabrada/). Se usan solo para entender la intención de búsqueda, no para copiar su contenido ni estimar volúmenes.

## Fases ejecutadas

1. **Descubrimiento y arquitectura.** Se identificaron las páginas públicas, el FAQ, las páginas privadas y las rutas duplicadas de inicio. Se definió una página `/servicios` enlazada desde la portada y el header para responder a búsquedas de servicios con texto visible en HTML.
2. **Contenido y enlaces.** La página de servicios explica mantenimiento, reparación y diagnóstico con ejemplos de síntomas, límites del código DTC y enlaces a cita y FAQ. La portada enlaza a esa página. El contenido evita precios, horarios, resultados o certificaciones que no constan en el proyecto.
3. **SEO técnico.** Se añadieron títulos y descripciones específicos, canónicas y Open Graph en el dominio HTTPS configurado, `noindex` para paneles, recuperación y entorno local, sitemap XML de las páginas públicas y datos estructurados `AutoRepair` solo con datos conocidos. Las transiciones 3D actualizan también los metadatos del documento.
4. **Rendimiento inicial.** Se generó una versión WebP sin pérdida del logo y se utiliza en la interfaz. El PNG original se conserva como favicon y fuente. La versión servida en la página pasa de ~1,1 MB a ~725 KB, sin alterar su aspecto.
5. **Verificación.** Se comprobó sintaxis PHP y JavaScript, renderizado de las once rutas públicas, sitemap, robots y metadatos en simulación local y de producción. En navegador se revisaron Servicios, FAQ y el regreso a Inicio, sin errores de consola. No se ha medido posicionamiento, indexación real ni Core Web Vitals de un dominio publicado.

## Auditoría final y mejoras pendientes

| Prioridad | Observación | Acción recomendada |
| --- | --- | --- |
| Alta | El coche 3D pesa ~5,1 MB y la imagen del motor ~2,3 MB; el logo WebP servido pesa ~725 KB. La escena puede demorar la carga y afectar LCP/INP en móvil. | Medir en un dominio real con PageSpeed Insights y Search Console; optimizar el modelo y la imagen del motor, evaluar carga diferida y una escena ligera para móviles. Verificar visualmente antes de sustituir recursos. |
| Alta | El modelo 3D activo tiene una licencia CC BY-NC-SA indicada en la revisión de activos. | Resolver permiso comercial o sustituirlo antes de promocionar y publicar la web. Ver [auditoría legal y de activos](auditoria-legal-y-activos-2026-09-27.md). |
| Alta | No se conoce todavía el dominio de producción definitivo. | Configurar `APP_ENV=production` y `APP_PUBLIC_URL=https://dominio-real` sin ruta, comprobar redirección única www/no-www y HTTPS; si la app vive en subcarpeta, exponer `robots.txt` en la raíz del dominio, no solo en la subcarpeta. |
| Alta | No se puede verificar indexación ni consultas reales desde el código. | Verificar el dominio en Search Console, enviar `sitemap.xml`, inspeccionar Inicio, Servicios, Cita, Contacto y FAQ y revisar cobertura y rendimiento tras la publicación. |
| Media | Falta confirmar horario y código postal del negocio en la web; no se han inventado en los datos estructurados. | Confirmar los datos y hacerlos consistentes en web, Perfil de Empresa en Google y directorios relevantes. Añadir horarios al marcado solo cuando sean públicos y estables. |
| Media | El FAQ responde bien a dudas frecuentes, pero aún no recoge preguntas reales de clientes ni ejemplos propios del taller. | Revisar correos y consultas habituales, redactar respuestas basadas en experiencia real y actualizar las páginas cuando cambien procesos o servicios. No añadir marcado FAQ solo para buscar resultados enriquecidos. |
| Media | Las imágenes del taller y del coche se usan sobre todo como fondo/escena. | Añadir fotografías originales del local y del equipo, con permisos y texto alternativo descriptivo, para reforzar confianza y contexto local. |
| Media | No se detectaron etiquetas de analítica en el código, así que no hay medición de conversiones. | Definir métricas (clics a teléfono, solicitudes de cita confirmadas, formularios) y elegir una medición respetuosa con privacidad; revisar consentimiento antes de instalar cookies o píxeles no esenciales. |
| Baja | Los textos legales pueden aparecer en el sitemap, pero no son páginas de adquisición. | Mantenerlos actualizados por transparencia; evaluar su rendimiento por separado de los servicios. |

Las canónicas y el sitemap solo se publican para el host HTTPS de `APP_PUBLIC_URL`; en local o en un host de pruebas el HTML lleva `noindex`. La directiva `robots.txt` solo tiene efecto estándar si el archivo se sirve desde la raíz del dominio. `noindex` no sustituye la protección de los paneles: estos siguen requiriendo autenticación. Referencias técnicas: [títulos y estructura](https://developers.google.com/search/docs/fundamentals/seo-starter-guide), [sitemaps](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap), [canónicas](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls), [datos de negocio local](https://developers.google.com/search/docs/appearance/structured-data/local-business), [robots y noindex](https://developers.google.com/search/docs/crawling-indexing/block-indexing).
