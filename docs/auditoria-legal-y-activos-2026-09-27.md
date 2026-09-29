# Revisión legal y de activos — 27/09/2026

Esta revisión describe el código y los archivos de este proyecto. Antes de publicar hay que contrastar el comportamiento del alojamiento real y completar la identidad fiscal del titular.

## Datos y cookies

- La aplicación crea una cookie propia de sesión PHP para acceso y protección de formularios. Su duración configurada es de 16 horas tras la autenticación; en producción se marca `Secure`, `HttpOnly` y `SameSite=Lax`.
- No se localizaron etiquetas de Google Analytics, Meta Pixel, TikTok Pixel ni otro analizador en el código. No se justifica un banner de consentimiento mientras solo se use esta cookie técnica. Si se añade medición o publicidad, hay que auditar la red real y obtener consentimiento previo cuando proceda.
- El formulario de contacto comunica tratamiento, nombre, apellido, teléfono, correo, asunto y mensaje a Web3Forms cuando el visitante decide enviarlo. El campo de verificación de lectura de privacidad no se transmite al proveedor.
- Three.js se carga desde jsDelivr al abrir páginas con escena; ese proveedor recibe una petición técnica. El catálogo de marcas y modelos se solicita desde el servidor a `fleetcatalog.disturbingbyte.pt`. El asistente usa Ollama en `127.0.0.1` del servidor. La recuperación y avisos de cita usan el SMTP configurado.
- Los enlaces de redes sociales no insertan widgets ni píxeles en la página. El permiso de geolocalización solo se solicita al pulsar el botón correspondiente.

## Procedencia y licencias visuales

Los metadatos incluidos en los archivos GLB indican:

| Archivo | Autor/fuente | Licencia declarada | Estado |
| --- | --- | --- | --- |
| `public/models/audi.glb` (coche activo) | [Ddiaz Design, *2018 Audi e-tron GT Concept*](https://sketchfab.com/3d-models/2018-audi-e-tron-gt-concept-e35726151c9e4a169c005d54509715fa) | CC BY-NC-SA 4.0 | **Uso comercial no autorizado por esta licencia. Sustituir o conseguir permiso específico antes de publicar.** |
| `public/models/car.glb` e `img/cochefuturo.glb` | [3DHaupt, *Future Car*](https://sketchfab.com/3d-models/future-car-hliAt7xc6YU2XjXh5G4lzmQwFmR) | CC BY 4.0 | Puede admitir uso comercial con atribución y demás condiciones. |
| `img/mercedesamg.glb` | [Dave Love SketchFab, *2010 Mercedes SLS AMG*](https://sketchfab.com/3d-models/2010-mercedes-sls-amg-fa3fd5eeea674f37bb03283f2c53d563) | CC BY 4.0 | No es el modelo activo; conservar atribución si se usa. |
| `img/mercedestransparente.glb` | [Dave Love SketchFab, *Transparency Mercedes AMG One*](https://sketchfab.com/3d-models/transparency-mercedes-amg-one-31e09c5fe7a04ef2b47f998485de9cf6) | CC BY 4.0 | No es el modelo activo; conservar atribución si se usa. |

La descarga gratuita no equivale a una licencia para cualquier uso. Además, el modelo Audi muestra marcas de un fabricante; la licencia del archivo no garantiza permiso sobre marcas y diseños. Los GLB son archivos servidos al navegador, por lo que hay que revisar también las restricciones de redistribución del modelo elegido.

- `img/Logo.png`: aportado por el titular del proyecto. Falta confirmar por escrito su autoría o licencia comercial.
- `public/img/engine-bay-v2.png` y `img/admin-taller-persiana.webp`: se generaron para este proyecto; hay archivos de instrucciones junto a ellas. Conviene conservar el registro de generación y revisar posibles similitudes con obras o marcas de terceros.
- `publicidad/*.png`: derivados de capturas aportadas por el usuario, con imagen de producto ajeno. Actualmente no están integrados en la web. Revisar derechos de fotografía/producto y veracidad de la promoción antes de publicar.
- `img/{facebook,instagram,tiktok}.svg`: son marcas identificativas de redes sociales. Revisar sus guías de uso de marca antes del despliegue.

## Pendientes antes de publicación

1. CIF B93828846 y razón social JADRIAN MOTOR PERFORMANCE incorporados al aviso legal el 29/09/2026; verificar que coinciden con la documentación registral y confirmar la dirección comercial completa.
2. Resolver la licencia del coche Audi activo y conservar prueba del permiso o sustituirlo por un modelo compatible, con los créditos exigidos por su licencia.
3. Verificar las condiciones de tratamiento de Web3Forms, SMTP, alojamiento y proveedores externos, incluidas posibles transferencias internacionales, y actualizar la política con la información real.
4. Inspeccionar la red del sitio desplegado por si el proveedor inserta analítica, publicidad o cookies adicionales.
5. Horario facilitado por el titular e incorporado el 29/09/2026: lunes a viernes, 9:30–14:00 y 16:00–18:00. Confirmar precios y condiciones del taller antes de publicarlos. La web no cobra en línea.
6. Revisar con asesoría profesional la documentación específica del taller: cartel de precios, hojas de reclamaciones, presupuestos, resguardos, facturas y garantías.
7. Las opciones «DPF off», «SCR off», «EGR off» y otras reprogramaciones necesitan una evaluación legal y técnica caso por caso. El aviso al cliente no autoriza por sí solo una reforma ni sustituye la homologación, las exigencias de emisiones o la ITV. Antes de ofrecerlas a vehículos de uso en vía pública, revisar el Real Decreto 866/2010 y el Manual de Reformas de Vehículos vigente.
