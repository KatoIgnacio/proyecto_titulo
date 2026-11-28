# Importación controlada de contingencias

El módulo implementa el ingreso trazable de contingencias desde dos fuentes:
`CSV SIGCEL v1`, destinado a archivos preparados con la plantilla del sistema,
y `Captura Power On`, destinado al paquete operacional entregado por la
empresa. CIOP no posee un adaptador habilitado.

## Acceso y flujo

Solo los perfiles Administración y Supervisión pueden abrir el módulo o invocar
sus rutas. El procedimiento consta de dos acciones separadas:

1. descargar la plantilla, completar el archivo y validarlo;
2. revisar las filas aceptadas y rechazadas y confirmar la importación.

La validación previa no escribe en la base. Al confirmar, el servidor vuelve a
leer el archivo y compara su SHA-256 con el resultado validado. Si cambió, exige
una nueva validación. El archivo original no se conserva en disco.

## Formato `synthetic_csv_v1`

Se admiten archivos `.csv` o `.txt` de hasta 2 MB y 1.000 filas, codificados en
UTF-8 o Windows-1252. El separador se detecta entre punto y coma, coma y
tabulación. La cabecera obligatoria es:

```text
codigo;osf;comuna;alimentador;estado;prioridad;causa;descripcion;inicio;reposicion_estimada;reposicion_efectiva;latitud;longitud
```

Reglas principales:

- `codigo` y `osf` deben ser únicos, comenzar con `SYN-` y usar letras,
  números o guiones;
- `comuna` y `alimentador` deben existir, estar activos y corresponder entre sí;
- `estado`: `reported`, `assigned`, `in_progress`, `restored` o `closed`;
- `prioridad`: `critical`, `high`, `medium` o `low`;
- `causa`: `weather`, `vegetation`, `equipment_failure`,
  `vehicle_collision`, `third_party` o `unknown`;
- las fechas usan `AAAA-MM-DD HH:MM:SS` o una variante ISO equivalente;
- `restored` y `closed` requieren fecha de reposición efectiva;
- las coordenadas se restringen al área sintética configurada para este
  prototipo y la descripción debe contener entre 10 y 300 caracteres.

La plantilla descargable contiene una fila ficticia de ejemplo. Antes de
importarla se debe usar un código distinto de los ya existentes.

Esta fuente importa antecedentes de la contingencia, no el detalle de clientes
o suministros afectados. Por ese motivo las filas nuevas se incorporan con
`affected_total`, `critical_affected` y `electrodependent_affected` en cero y no
generan registros en `contingency_impacts`. Esas cifras solo deben completarse
mediante una fuente que entregue impactos individualizados y conserve la misma
trazabilidad.

## Formato `power_on_snapshot_v1`

La fuente recibe un ZIP de hasta 20 MB que debe contener exactamente cuatro
archivos TXT de una misma captura:

```text
AAAAMMDDHHMMSS.txt
AAAAMMDDHHMMSS_clientes.txt
AAAAMMDDHHMMSS_ed.txt
AAAAMMDDHHMMSS_criticos.txt
```

Los nombres pueden diferir hasta cinco minutos porque Power On genera cada
reporte de manera consecutiva. El lector comprueba nombres, cabeceras, cantidad
de columnas, codificación UTF-8 o Windows-1252, tamaño descomprimido y el
registro final `BDVR` cuando existe. No se admiten carpetas, rutas relativas ni
archivos adicionales dentro del ZIP.

La normalización aplica las siguientes reglas:

- solo `TIPO_ORDEN=RED` se interpreta como contingencia eléctrica;
- `ORDER_ID` origina las referencias únicas de la contingencia;
- `CUSTOMERS` determina el total de clientes afectados;
- `CUSTOMER_ACCOUNT` se compara en memoria con los NIS de los archivos de
  electrodependientes y clientes críticos para obtener conteos agregados;
- la comuna se obtiene por mayoría de clientes vinculados a la orden; si la
  orden no contiene ese detalle, se asigna el centro territorial más cercano
  calculado desde la misma captura;
- las coordenadas UTM WGS84 zona 19 Sur se convierten a latitud y longitud
  WGS84 antes de persistir;
- `Nuevo`, `Asignado`, `Suspendido`, `En Progreso` y `Llego` se traducen al
  flujo de estados interno; la prioridad numérica 1 a 4 se traduce a crítica,
  alta, media o baja;
- las comunas existentes se reutilizan por código o nombre y los alimentadores
  se registran con una referencia determinista por comuna.

El archivo original y sus filas de clientes se procesan en memoria y no se
conservan. SIGCEL persiste únicamente la orden operacional, comuna,
alimentador, coordenadas y conteos agregados. No guarda NIS, nombres,
direcciones, teléfonos, observaciones personales ni cuentas de clientes. La
comparación de NIS sirve solo para calcular `critical_affected` y
`electrodependent_affected` durante la importación.

Una orden `RED` sin identificador, alimentador, fecha o coordenadas válidas
invalida el paquete completo para evitar cargas parciales silenciosas. La
previsualización muestra duplicados y exige confirmar el mismo SHA-256 que fue
validado.

## Resultado y trazabilidad

Un lote puede quedar `Completada`, si todas las filas se incorporaron; `Con
observaciones`, si se incorporaron las filas válidas y se descartaron otras; o
`Rechazada`, si no se incorporó ninguna fila. Las filas válidas generan la
contingencia y su primer evento de historial; las inválidas se registran en
`import_errors` con fila, campo, código de error y referencia sintética. La
interfaz permite revisar los diez lotes más recientes y hasta las primeras cien
observaciones del lote seleccionado.

Los lotes sintéticos precargados incluyen anomalías deliberadas, como duraciones
negativas, coordenadas ausentes, estados inválidos y problemas de codificación.
Sirven para demostrar la validación y no reproducen errores ni registros reales
de documentos de la empresa.

El lote, sus errores, las contingencias aceptadas y su historial se escriben en
una sola transacción. Un fallo inesperado revierte todo el lote. Los índices
únicos de código y OSF constituyen una segunda barrera contra duplicados; si
otra importación gana una carrera concurrente, se solicita volver a validar.

## Extensión

La lectura está separada mediante `ContingencyImportAdapter`. Power On utiliza
el mismo resultado normalizado, transacción, auditoría y reglas de acceso del
CSV SIGCEL. Una futura fuente CIOP deberá implementar ese contrato y confirmar
previamente el formato, el canal de entrega y las reglas de conciliación con la
empresa.

## Verificación local

```powershell
php artisan test --filter=ContingencyImportTest
php artisan test --filter=PowerOn
npm run build
```

Las pruebas cubren autenticación y roles, previsualización sin escrituras,
archivos válidos y mixtos, duplicados, integridad por checksum, Windows-1252,
cabeceras inválidas, descarga de plantilla y reversión transaccional.
Las pruebas Power On cubren el ZIP de cuatro archivos, codificaciones, tráiler
`BDVR`, campos multilínea, ventana de captura, conversión UTM, selección de
órdenes de red, agregación sin datos personales e importación integral.
