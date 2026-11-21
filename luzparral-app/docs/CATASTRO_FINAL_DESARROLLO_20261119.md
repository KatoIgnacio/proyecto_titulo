# Catastro final de desarrollo de SIGCEL

**Fecha de corte inicial:** 19 de noviembre de 2026  
**Última actualización técnica:** 21 de noviembre de 2026  
**Nombre oficial:** SIGCEL — Sistema de Información Georeferenciado Centralizado Eléctrico  
**Destino institucional:** `https://parra.chillan.ubiobio.cl/sigcel`

## 1. Estado ejecutivo

El núcleo funcional del prototipo está desarrollado y la versión base
`6bde2a4` fue verificada en el staging institucional sobre el puerto `8004`.
La publicación final no debe declararse concluida todavía: al revisar la nueva
URL institucional el 19 de noviembre, `/sigcel` redirigía a `/login` sin
conservar el prefijo y terminaba en `404 Not Found`.

Este segmento corrige la identidad oficial de SIGCEL y prepara la aplicación
para operar bajo `/sigcel`. La promoción a producción queda condicionada a
construir la imagen de esta versión, desplegarla en el contenedor de producción
`8003` y aprobar el recorrido público completo mediante HTTPS.

| Área | Estado al corte | Evidencia o condición |
| --- | --- | --- |
| Funcionalidad principal | Implementada | Panel, mapa, detalle, búsqueda, clima, informes e importaciones |
| Roles y autorización | Implementados | Administración, Supervisión, Operación y Consulta |
| Interfaz institucional | Corregida en código | Nombre oficial y logotipos sin rutas absolutas |
| Staging `8004` | Verificado | Imagen `luzparral-app:6bde2a46baf5`, aplicación y base saludables |
| Producción `/sigcel` | Pendiente de promoción | Requiere nueva imagen, variables privadas, proxy y prueba pública |
| Datos productivos | No incorporados | Deben ser autorizados y cargados mediante el flujo controlado |
| Evaluación formal con usuarios | Pendiente | No confundir QA técnico o demostración con RNF05/OE4 cumplidos |

## 2. Inventario técnico

| Componente | Implementación vigente |
| --- | --- |
| Backend | PHP 8.3.36, Laravel 12, aplicación monolítica modular |
| Frontend | React 18, TypeScript, Inertia 2, Tailwind CSS y Vite 6 |
| Base de datos | MySQL 8.4.11, esquema versionado mediante migraciones |
| Mapas | Leaflet y React Leaflet; capas de OpenStreetMap |
| Pronóstico | Integración visual autorizada con Windy |
| Informes | CSV y PDF; Dompdf para documentos descargables |
| Contenedores | Imagen `linux/amd64`, Apache con `mod_php`, Podman rootless |
| Persistencia | Volúmenes separados para MySQL y `storage` de cada entorno |
| Código versionado | Rama `main` del repositorio GitHub del proyecto |

El inventario del repositorio registra 36 rutas propias, 21 controladores, 12
modelos, 10 migraciones y 37 archivos de pruebas. La aplicación separa
controladores, servicios, adaptadores de importación, políticas de acceso,
vistas Inertia y componentes React; la base de datos no se consulta desde el
frontend.

## 3. Recorrido de una solicitud

1. El navegador solicita una URL bajo `/sigcel` al proxy HTTPS institucional.
2. El proxy retira el prefijo público `/sigcel` y envía la solicitud al
   contenedor `luzparral-production` en el puerto interno `8003`.
3. Apache entrega la solicitud a Laravel.
4. Las rutas aplican autenticación, estado de cuenta y rol.
5. Un controlador valida los parámetros y delega la lectura o modificación a
   Eloquent y a los servicios del dominio.
6. MySQL responde únicamente por la red privada `luzparral-private`; el puerto
   `3306` no se publica.
7. Laravel entrega una respuesta Inertia y React actualiza la interfaz.

La configuración de producción utiliza el mismo origen para `APP_URL` y
`ASSET_URL`, genera enlaces con `/sigcel`, limita la cookie de sesión a
`SESSION_PATH=/sigcel` y exige `SESSION_SECURE_COOKIE=true`.

## 4. Catastro funcional

### Acceso y cuentas

- Inicio y cierre de sesión, perfil y cambio de contraseña.
- Contraseñas de al menos 12 caracteres, con mayúsculas, minúsculas, números y
  símbolos.
- Autorregistro público limitado a cuentas temporales de Consulta, con siete
  días de vigencia y sin posibilidad de solicitar privilegios superiores.
- Límite institucional de cuentas activas y bloqueo de usuarios desactivados o
  vencidos.
- Recuperación web deshabilitada mientras no exista SMTP institucional.

### Panel operacional

- Indicadores de contingencias activas, clientes afectados activos, suministros
  repuestos, clientes críticos, electrodependientes y duración promedio por
  suministro.
- Filtros comunes por período, fechas, comuna, alimentador, criticidad, estado
  y búsqueda textual.
- Evolución temporal y gráficos independientes por comuna y por estado.
- Listado completo paginado en bloques de 10 registros.

### Mapa, búsqueda y detalle

- Mapa de contingencias con agrupación, actualización por área visible y capas
  agregadas autorizadas.
- Búsqueda por código de contingencia, OSF, alimentador o descripción.
- Detalle con impacto, estado, historial y antecedentes de terreno.
- Cambio de estado y registro de avances; Administración puede corregir o
  eliminar antecedentes con confirmación y trazabilidad.
- Evidencias almacenadas de forma privada y descargadas mediante rutas
  autorizadas.

### Importaciones e informes

- Plantilla CSV, previsualización, validación de filas y explicación de
  rechazos antes de confirmar.
- Importación transaccional, sin duplicar códigos y con registro del lote.
- Informes filtrados en pantalla, CSV y PDF.
- Informes con filtros de clientes críticos y electrodependientes, evolución y
  mapa esquemático generado localmente.

## 5. Matriz resumida de permisos

| Capacidad | Administración | Supervisión | Operación | Consulta |
| --- | :---: | :---: | :---: | :---: |
| Panel, búsqueda y detalle | Sí | Sí | Sí | Sí |
| Mapa y pronóstico | Sí | Sí | Sí | No |
| Cambiar estado y registrar terreno | Sí | Sí | Sí | No |
| Editar o eliminar antecedentes | Sí | No | No | No |
| Importar contingencias | Sí | Sí | No | No |
| Consultar y exportar informes | Sí | Sí | No | Sí |
| Ver identificadores de suministro | Sí | Sí | Sí | No |

La autorización se aplica en backend; ocultar una opción del menú no sustituye
el control de la ruta.

## 6. Seguridad y operación

- `APP_ENV=production`, `APP_DEBUG=false` y logs JSON por `stderr`.
- Sesiones cifradas en base de datos, HTTP-only, `SameSite=lax`, expiración al
  cerrar el navegador y duración máxima de 60 minutos.
- Encabezados CSP, `nosniff`, `DENY`, política de referencia, permisos y
  aislamiento de apertura.
- MySQL sin puerto público, redes separadas de datos y entrada.
- Archivos `.env` privados con modo `600`; secretos excluidos de Git y de las
  imágenes.
- Respaldo SQL previo a cada despliegue, SHA-256, metadatos, prueba de
  restauración y reversión de imagen.
- Contenedores rootless, `Linger=yes`, reinicio `unless-stopped` y volúmenes
  persistentes.
- Endpoint de salud y comprobaciones de aplicación, base y esquema.

## 7. Datos y límites del prototipo

El desarrollo y staging utilizan exclusivamente información sintética o
anonimizada. SIGCEL no ejecuta maniobras sobre la red eléctrica ni se sincroniza
automáticamente con PowerOn, CIOP u otra plataforma. La incorporación de una
fuente real requiere autorización, diccionario de datos, reglas de calidad,
responsable y tratamiento de información acordados.

Las teselas de OpenStreetMap y el marco de Windy son dependencias externas y
pueden degradarse sin comprometer la base de datos. La generación síncrona de
PDF debe reevaluarse si el volumen o la concurrencia de producción superan el
ensayo académico.

## 8. Evidencia de calidad acumulada

- La candidata con la adaptación `/sigcel` y la sincronización de reposiciones
  aprobó el 21 de noviembre de 2026 **172 pruebas automatizadas y 2.013
  aserciones**, sin fallos.
- Laravel Pint terminó correctamente y la construcción de producción de Vite
  compiló 1.057 módulos sin errores.
- Composer validó el manifiesto y, después de actualizar las dependencias PHP
  afectadas, `composer audit --locked` y `npm audit --omit=dev` informaron cero
  vulnerabilidades conocidas.
- Con la configuración de producción, Laravel generó correctamente
  `https://parra.chillan.ubiobio.cl/sigcel/login` y el logotipo bajo
  `https://parra.chillan.ubiobio.cl/sigcel/images/`, sin perder el prefijo.
- Pruebas automatizadas de autenticación, roles, filtros, estados, archivos,
  informes, importación, seguridad, configuración del contenedor y scripts de
  operación.
- Construcción TypeScript/Vite y formato PHP verificados antes de cada imagen
  candidata.
- Revisión visual local de los tres PDF representativos completada: 11 páginas
  renderizadas, sin páginas vacías, recortes, superposiciones ni problemas de
  legibilidad.
- QA técnico informal y revisión docente documentados, con sus correcciones y
  límites de evidencia.
- Staging verificado con aplicación, contenedor, MySQL, esquema, encabezados,
  respaldo, volúmenes y puertos saludables.
- Restauración temporal y persistencia tras reiniciar contenedores comprobadas;
  el reinicio completo del servidor sigue dependiendo de una ventana
  institucional.

Estas comprobaciones validan el código local. La imagen de contenedor y el
recorrido HTTPS público deben repetirse después del commit y del despliegue.

## 9. Lista de salida a producción

No se debe promover hasta completar todos los puntos:

- [ ] Confirmar árbol Git limpio, commit de release y tag de imagen coincidente.
- [x] Aprobar pruebas PHP, Pint y compilación Vite de la candidata.
- [ ] Exportar TAR `linux/amd64`, verificar SHA-256 y cargarlo en Parra.
- [ ] Crear o revisar `parra-production.env` con claves distintas de staging.
- [ ] Confirmar `APP_URL=ASSET_URL=https://parra.chillan.ubiobio.cl/sigcel`.
- [ ] Confirmar `SESSION_PATH=/sigcel` y cookie segura.
- [ ] Crear y verificar respaldo previo de producción.
- [ ] Desplegar en `8003` sin seeders ni generador sintético.
- [ ] Ejecutar `verify.sh production --database` y
  `operational-check.sh production`.
- [ ] Probar desde la URL pública: acceso, registro, cierre de sesión,
  navegación, logotipos, mapa, clima, CSV, PDF y evidencias.
- [ ] Confirmar que ningún enlace o redirección abandone `/sigcel`.
- [ ] Aprovisionar únicamente cuentas y datos expresamente autorizados.
- [ ] Registrar commit, imagen, checksum, respaldo, responsable y reversión.

## 10. Veredicto del catastro

SIGCEL está funcionalmente desarrollado y dispone de controles técnicos para
una promoción reproducible. La versión final de producción todavía no está
desplegada: la nueva ruta institucional reveló una incompatibilidad de prefijo
que este segmento corrige en código y configuración. El cierre técnico procede
cuando la candidata actualizada supere la validación local y el recorrido HTTPS
en `/sigcel`; la aceptación con usuarios y la autorización de datos continúan
siendo hitos independientes.
