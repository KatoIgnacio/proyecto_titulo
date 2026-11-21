# Cierre de revisión docente del 19 de noviembre de 2026

## Alcance

Este registro contrasta las observaciones de la revisión docente con la
candidata local de SIGCEL al 21 de noviembre de 2026. No reemplaza la
validación formal con usuarios ni acredita el despliegue de producción.

## Correcciones cerradas en código

| Área | Resultado |
| --- | --- |
| Identidad | Favicon, títulos, pies y significado oficial de SIGCEL corregidos. |
| Acceso | Campos obligatorios, ortografía, confirmación de contraseña y navegación por permisos. |
| Dashboard | Búsqueda explicada, eje rotulado, período descrito, orden reciente declarado y paginación de 10 registros. |
| Indicadores | Poblaciones y unidades identificadas; reposiciones sincronizadas con impactos y duración. |
| Gráficos | Tendencia coherente entre dashboard e informe; comuna y estado separados; orden comunal según contingencias. |
| Mapa | Filtros consistentes, recuperación sin resultados, cifras destacadas y leyenda de agrupación. |
| Búsqueda | Comuna y alimentador acotados; consulta completa sin texto obligatorio. |
| Informes | Ejecutivo vertical, eje rotulado, fichas separadas, imágenes contenidas y límite de 200 contingencias detalladas. |
| Importación | Alcance de eventos sin impactos de clientes informado en interfaz y documentación. |
| Publicación | Generación de rutas, recursos y cookies preparada para el prefijo `/sigcel`. |

## Decisiones de diseño documentadas

- La tabla principal utiliza un orden fijo: contingencias más recientes
  primero. No se incorporó un segundo sistema de ordenamiento para evitar
  controles redundantes en el panel.
- El tamaño del marcador del mapa representa eventos agrupados en la ubicación
  y nivel de acercamiento actual; no representa severidad ni clientes.
- El PDF ejecutivo usa orientación vertical. Los informes de desarrollo e
  integral conservan orientación horizontal para mantener legibles las fichas.
- Los PDF emplean un mapa esquemático local. No descargan teselas remotas durante
  la generación y declaran expresamente esta limitación.

## Pendientes externos al commit

1. Construir y transferir la imagen identificada por el commit final.
2. Desplegar producción en el puerto `8003` con variables privadas.
3. Validar certificado, redirecciones, recursos y descargas en
   `https://parra.chillan.ubiobio.cl/sigcel`.
4. Renderizar y recorrer manualmente los tres PDF con datos representativos en
   la imagen desplegada.
5. Incorporar al informe académico la finalidad, privacidad y degradación
   controlada de Windy, ya documentadas técnicamente en el repositorio.

## Verificación local de la candidata

- Laravel Pint: aprobado.
- Suite PHP: 172 pruebas y 2.013 aserciones aprobadas.
- TypeScript y Vite: 1.057 módulos compilados sin errores.
- `composer validate --strict`, `composer audit --locked` y
  `npm audit --omit=dev`: aprobados, sin vulnerabilidades reportadas.
- Los tres PDF representativos fueron generados y revisados visualmente: 3
  páginas del ejecutivo, 3 del informe de desarrollo y 5 del integral. No se
  observaron páginas vacías, recortes, superposiciones ni problemas de
  legibilidad.
- `git diff --check`: sin errores.

Estos controles validan la candidata local. El resultado de producción debe
registrarse después del despliegue mediante `verify.sh production --database`,
`operational-check.sh production` y el recorrido HTTPS público.
