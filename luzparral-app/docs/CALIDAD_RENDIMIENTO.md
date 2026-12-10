# Calidad y rendimiento local

Este documento registra la validación local acumulada hasta el Segmento 19.
Las mediciones usan exclusivamente datos sintéticos y no reemplazan la
verificación posterior en el servidor Parra.

## Alcance validado

- Filtros calendario por día, mes, año, rango personalizado o historial
  completo; el rango personalizado es la selección inicial.
- Aplicación consistente del período en dashboard, mapa, informes, CSV y PDF.
- Dashboard, búsqueda operacional, registro y mantenimiento administrativo de
  antecedentes, mapa, informes, importaciones y pronóstico autenticados.
- Windy aislado como dependencia externa y protegido por CSP.
- Suite automatizada, compilación frontend y ejecución integral en Docker.
- Carga autenticada de 5, 10 y 30 sesiones para operaciones ordinarias.
- Exportaciones intensivas CSV y PDF medidas por separado hasta 10 sesiones.

## Procedimiento reproducible

Desde PowerShell 7, con Docker Desktop iniciado:

```powershell
pwsh -NoProfile -File .\deploy\VALIDAR_INTEGRACION_LOCAL.ps1 -RunPerformance
```

El procedimiento crea una base MySQL aislada, genera solo datos sintéticos,
valida el esquema, prueba los módulos y ejecuta
[`MEDIR_RENDIMIENTO_LOCAL.ps1`](../deploy/MEDIR_RENDIMIENTO_LOCAL.ps1). La
contraseña temporal se transmite por variable de entorno, no se imprime ni se
almacena. Al finalizar correctamente se eliminan contenedores y volumen.

Cada escenario usa dos solicitudes por sesión, después de una solicitud de
calentamiento no contabilizada. El criterio exige cero errores HTTP y que el
percentil 95 no supere el límite del escenario. La cookie CSRF se renueva tras
autenticar para medir correctamente la operación POST de terreno.

## Entorno medido

- Fecha: 17 de septiembre de 2026.
- Equipo: Intel Core i7-10750H, 15,8 GB RAM.
- Sistema anfitrión: Windows 10 Home Single Language.
- Docker Engine 29.7.2 y PowerShell 7.6.5.
- Aplicación Linux/AMD64 con PHP 8.3 y Apache.
- MySQL 8.4.9 aislado.
- Datos: 360 contingencias, 5.000 suministros, 25.283 impactos, 144 reportes de
  terreno y 1.729 eventos de historial, todos sintéticos.

## Resultados

| Sesiones | Operación | Solicitudes | Fallos | Promedio | P95 | Límite P95 |
|---:|---|---:|---:|---:|---:|---:|
| 5 | Dashboard | 10 | 0 | 89,76 ms | 111,52 ms | 3.000 ms |
| 5 | Mapa | 10 | 0 | 77,10 ms | 82,96 ms | 3.000 ms |
| 5 | Búsqueda | 10 | 0 | 37,96 ms | 43,21 ms | 3.000 ms |
| 5 | Registro terreno | 10 | 0 | 98,58 ms | 130,30 ms | 3.000 ms |
| 5 | Pronóstico | 10 | 0 | 27,67 ms | 33,68 ms | 3.000 ms |
| 5 | Informes | 10 | 0 | 66,40 ms | 72,54 ms | 3.000 ms |
| 5 | CSV | 10 | 0 | 119,30 ms | 135,82 ms | 5.000 ms |
| 5 | PDF ejecutivo | 10 | 0 | 4.669,63 ms | 4.914,74 ms | 12.000 ms |
| 10 | Dashboard | 20 | 0 | 79,50 ms | 83,79 ms | 3.000 ms |
| 10 | Mapa | 20 | 0 | 102,59 ms | 118,55 ms | 3.000 ms |
| 10 | Búsqueda | 20 | 0 | 41,08 ms | 52,38 ms | 3.000 ms |
| 10 | Registro terreno | 20 | 0 | 122,48 ms | 143,06 ms | 3.000 ms |
| 10 | Pronóstico | 20 | 0 | 33,66 ms | 46,55 ms | 3.000 ms |
| 10 | Informes | 20 | 0 | 61,87 ms | 66,77 ms | 3.000 ms |
| 10 | CSV | 20 | 0 | 143,20 ms | 161,95 ms | 5.000 ms |
| 10 | PDF ejecutivo | 20 | 0 | 7.070,21 ms | 7.554,37 ms | 12.000 ms |
| 30 | Dashboard | 60 | 0 | 111,57 ms | 156,88 ms | 3.000 ms |
| 30 | Mapa | 60 | 0 | 167,19 ms | 365,47 ms | 3.000 ms |
| 30 | Búsqueda | 60 | 0 | 81,48 ms | 165,43 ms | 3.000 ms |
| 30 | Registro terreno | 60 | 0 | 273,56 ms | 392,45 ms | 3.000 ms |
| 30 | Pronóstico | 60 | 0 | 72,73 ms | 155,48 ms | 3.000 ms |
| 30 | Informes | 60 | 0 | 175,60 ms | 358,78 ms | 3.000 ms |

Resultado: 600 solicitudes medidas, cero fallos y todos los criterios locales
aprobados. En el nivel de 30 sesiones se ejecutaron 360 solicitudes ordinarias;
el peor P95 fue 392,45 ms, por debajo del máximo de 3.000 ms de RNF01.

## Interpretación y límites

RNF01 y RNF03 quedan demostrados para el entorno local: las consultas, filtros
y registros ordinarios mantienen el límite de tres segundos con 30 sesiones.
El resultado debe repetirse en Parra porque el hardware, la red y MySQL serán
distintos.

La generación de PDF es más costosa y se limita a diez usuarios concurrentes
en este ensayo. Permanece dentro de su umbral específico, pero no se usa para
concluir RNF01 o RNF03. Si aumenta la demanda, debe trasladarse a una cola
asíncrona.

La prueba HTTP mide respuestas de SIGCEL. No incorpora la descarga de teselas
de OpenStreetMap ni el contenido embebido de Windy, porque son servicios
externos. La ruta interna del pronóstico sí se incluye.

## Comprobaciones finales

```powershell
php artisan test
npm run build
vendor\bin\pint --test
composer validate --strict
```

El JSON detallado queda en
`storage/app/quality/segment-13-performance.json` y no se versiona.

## QA de navegador del 30 de noviembre de 2026

Playwright con Chromium comprobó el candidato local en una instancia Laravel
con SQLite desechable, cuentas de demostración y el ZIP Power On corregido.
Los recorridos autenticados usaron exclusivamente datos sintéticos.

| Recorrido | Resultado observado |
| --- | --- |
| Acceso | Un visitante fue enviado a login. Una contraseña incorrecta mostró el mensaje esperado. Administración inició y cerró sesión. |
| Permisos | Supervisión pudo acceder a mapa, importaciones e informes. Operación pudo acceder al mapa. Consulta pudo acceder a informes. Las rutas que cada rol tenía restringidas devolvieron 403. |
| Importación | Captura Power On validada e importada por la interfaz. 213 aceptadas y 0 rechazadas. |
| Dashboard | Historial completo de 213 registros, páginas 1–10 y 11–20. Filtro por Asignada con 107 resultados. Gráfico ajustado al ancho en escritorio y con desplazamiento horizontal a 390 px. Icono de electrodependientes visible en pantalla estrecha. |
| Mapa local | Endpoint del área visible con HTTP 200 y marcadores visibles. Una navegación registró dos consultas del área visible y el primer mosaico apareció aproximadamente 303 ms después de que el contenedor era visible. |
| Informes | Descargas CSV y PDF completadas. Se comprobó que el CSV tuviera contenido y que el PDF comenzara con su firma de formato. |
| Acceso HTTPS en Parra | El login público devolvió HTTP 200. Los 28 recursos de compilación observados usaron el prefijo `/sigcel/build/assets/`, sin errores HTTP ni de JavaScript durante esa comprobación. |

La medición de mosaicos corresponde a una sola navegación local. Quedan
pendientes los recorridos autenticados del candidato en staging y HTTPS, la
comparación de rendimiento del mapa bajo condiciones repetibles y la revisión
visual de la impresión PDF. Estas comprobaciones son QA técnico.

## Verificación posterior al despliegue de `6fb38f8cd12c`

Fecha: 30 de noviembre de 2026. La salida operativa compartida reportó la
imagen `luzparral-app:6fb38f8cd12c` en staging y producción. Producción mostró
`running / healthy`, aplicación, esquema y conexión correctos, con el
respaldo `production-20261130T220527Z.sql` verificado. Durante el arranque
apareció un reinicio de conexión; las comprobaciones posteriores pasaron.

### Pruebas ejecutadas sobre la versión publicada

| ID | Entorno y procedimiento | Resultado |
| --- | --- | --- |
| REL-01 | Comparar el HEAD local con la etiqueta instalada según la salida operativa. | `6fb38f8cd12c` coincide. El árbol estaba limpio al iniciar el QA. |
| REL-02 | Ejecutar `php artisan test --do-not-cache-result`. | 192 pruebas y 2151 aserciones, sin fallos. Incluye autenticación, sesión caducada, autorización, filtros, agrupación del mapa, importación transaccional, informes y manejo del 503 de base de datos. |
| REL-03 | Ejecutar TypeScript sin emisión y Pint sobre los archivos PHP de la corrección. | Ambos correctos. El build de la imagen también terminó según el registro de despliegue. |
| REL-04 | Abrir la raíz HTTPS en Chromium con un perfil nuevo y viewport de 390 × 844. | Llegó a `/sigcel/login` con HTTP 200. Ancho de documento de 390 px, sin desbordamiento horizontal en el acceso. |
| REL-05 | Registrar los recursos y errores de JavaScript en ese acceso. | 28 recursos de compilación bajo `/sigcel/build/assets/`. Sin errores de red o JavaScript observados. |
| REL-06 | Consultar dashboard, mapa, importaciones e informes como visitante. | Las cuatro rutas devolvieron 302 al login HTTPS y conservaron el prefijo `/sigcel`. |
| REL-07 | Resolver los nombres vigentes desde el módulo principal y consultar con HEAD el JS de dashboard, mapa y pronóstico. | Los tres módulos devolvieron HTTP 200. La disponibilidad del módulo no comprueba el funcionamiento de la pantalla después de iniciar sesión. |
| REL-08 | Inspeccionar cabeceras y atributos de cookies en la respuesta del login. | CSP, `X-Frame-Options: DENY` y `nosniff` presentes. Cookie de sesión con `Secure`, `HttpOnly`, `SameSite=Lax` y `Path=/sigcel/`. No se observó HSTS. |
| REL-09 | Ejecutar `composer audit --locked` y `npm audit --omit=dev`. | Sin avisos publicados reportados para esos conjuntos al consultar. Los siete avisos npm de desarrollo del chequeo anterior se mantienen como pendiente de seguimiento. |

El 404 reportado por el usuario en una pestaña abierta antes de actualizar
correspondía a `WeatherForecast-DcJFKduv.js`. La verificación posterior
encontró HTTP 404 para ese archivo anterior y HTTP 200 para el módulo
referenciado por el despliegue. Un perfil de navegador nuevo cargó los
recursos del acceso correctamente. No se verificó la navegación autenticada
al pronóstico en esta pasada.

### Cierre autenticado pendiente en Parra

| ID | Qué comprobar | Criterio de aprobación |
| --- | --- | --- |
| E2E-01 | Ingresar con cuenta de prueba y recorrer el dashboard. | Se muestra «Corte de datos», los filtros actualizan los resultados, hay 10 filas por página y el icono de electrodependientes conserva su espacio al ampliar el zoom. |
| E2E-02 | Navegar del panel al mapa y al pronóstico con una sesión nueva, observando Red. | Cargan JS y CSS bajo `/sigcel`, el mapa dibuja marcadores y mosaicos, y aparece el pronóstico para el rol autorizado. |
| E2E-03 | Abrir el historial de importación de producción y revisar el mapa. | `IMP-000005` conserva 213 aceptadas. `IMP-000004` dejó de figurar. Los puntos del lote corregido se distribuyen en Parral, Longaví, Retiro y San Carlos. |
| E2E-04 | Exportar CSV y PDF con datos sintéticos y revisar la vista previa de impresión. | Los conteos coinciden con los filtros, las cifras se leen a escala normal y las fichas conservan sus campos sin cortes. |
| E2E-05 | Cerrar sesión y abrir de nuevo una ruta privada. | El navegador vuelve al acceso y el visitante recibe una redirección al login. |

Para cada caso autenticado, registrar fecha, imagen, rol, resultado, evidencia
sin credenciales ni cookies y descripción de cualquier fallo. Para rendimiento,
medir por separado datos del área visible y mosaicos en varias navegaciones con
y sin caché. Los resultados técnicos de este documento no equivalen a
aceptación formal de usuarios. Los controles y las referencias normativas se
describen en [Seguridad operativa](SEGURIDAD_OPERATIVA.md).
