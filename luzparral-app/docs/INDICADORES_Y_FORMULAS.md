# Indicadores y fórmulas de SIGCEL

Este documento fija la interpretación de las cifras mostradas por el panel,
el mapa y los informes. Todos los cálculos respetan el período y los filtros
seleccionados.

## Panel operacional

| Indicador | Fórmula | Población |
| --- | --- | --- |
| Contingencias activas | Conteo de estados `reported`, `assigned` e `in_progress` | Contingencias filtradas |
| Clientes afectados activos | Suma de `affected_total` | Solo contingencias activas |
| Clientes repuestos | Conteo de impactos con `restored_at` registrado | Todos los impactos del período filtrado |
| Clientes críticos | Suma de `critical_affected` | Solo contingencias activas |
| Electrodependientes | Suma de `electrodependent_affected` | Solo contingencias activas |
| Duración promedio | Promedio de `contingency_impacts.outage_minutes` | Suministros con duración registrada |

Al registrar la reposición de una contingencia, sus impactos pendientes se
marcan como repuestos en la misma transacción. La duración de cada suministro
se calcula entre `affected_at` y la hora efectiva de reposición.

## Gráficos

- La evolución agrupa por fecha de inicio de la contingencia y conserva como
  máximo las últimas 12 fechas con actividad.
- `Afectados` suma `affected_total` de la cohorte iniciada en cada fecha.
- `Repuestos` suma los clientes de esa misma cohorte cuya contingencia posee
  reposición efectiva.
- El gráfico por comuna representa cantidad de contingencias y se ordena por
  esa misma cantidad.
- El gráfico por estado representa cantidad de contingencias.
- En el mapa, el tamaño del marcador representa eventos agrupados en la misma
  zona al nivel de acercamiento actual; no representa clientes afectados.

## Informes

Los indicadores `Afectados acumulados`, `Críticos acumulados` y
`Electrodependientes acumulados` suman todas las contingencias filtradas,
incluidas las repuestas y cerradas. Esta población es distinta de los
indicadores activos del panel y se identifica expresamente en la interfaz.

El porcentaje de reposición divide los clientes asociados a contingencias con
reposición efectiva por el total de clientes afectados en la selección. El
promedio de duración se calcula por suministro, no por contingencia.

## Importaciones

La fuente `CSV SIGCEL v1` incorpora eventos, pero no clientes ni suministros
afectados; por ello sus indicadores de clientes comienzan en cero. La fuente
`Captura Power On` utiliza `CUSTOMERS` como total afectado y calcula los
conteos críticos y electrodependientes mediante la intersección temporal de
`CUSTOMER_ACCOUNT` con los NIS de los archivos de clasificación. Los
identificadores usados en esa comparación no se almacenan.

Power On no entrega en este paquete una relación individual completa para todas
las órdenes. Por ello SIGCEL conserva los conteos agregados de la captura, pero
no inventa filas en `contingency_impacts`. En consecuencia, esos eventos
participan en afectados, críticos y electrodependientes, mientras que clientes
repuestos y duración promedio requieren impactos individualizados o una fecha
de reposición posterior.
