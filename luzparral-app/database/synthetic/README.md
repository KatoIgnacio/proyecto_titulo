# Datos sintéticos Luzparral

Este directorio contiene un esquema MySQL inicial y un generador determinístico
para desarrollo, pruebas y demostración académica. No utiliza nombres,
direcciones, teléfonos, identificadores ni coordenadas de clientes reales.

## Contenido generado por defecto

- 5 usuarios de prueba y cuatro perfiles de acceso.
- 5 comunas públicas y 10 alimentadores ficticios.
- 5.000 puntos de suministro completamente sintéticos.
- 18 lotes de importación con errores controlados para probar RF01.
- 360 contingencias distribuidas en doce meses.
- Afectaciones, tiempos de reposición, historial cronológico y 144 reportes de
  terreno sintéticos sin adjuntos físicos.

Los códigos comienzan con `SYN-` y los correos usan el dominio reservado
`example.invalid`, lo que permite reconocer el conjunto como ficticio.

## Ejecución local

Sobre una base vacía, ejecute primero `php artisan migrate` sin seeders. Luego
defina la contraseña fuera del código y ejecute:

```powershell
$env:LUZPARRAL_DB_PASSWORD = '<contraseña-local>'
$env:LUZPARRAL_DEMO_PASSWORD = '<contraseña-demo-temporal>'
php database/synthetic/generate_synthetic.php
Remove-Item Env:LUZPARRAL_DB_PASSWORD
Remove-Item Env:LUZPARRAL_DEMO_PASSWORD
```

Para regenerar exclusivamente un conjunto previamente marcado como sintético:

```powershell
$env:LUZPARRAL_DB_PASSWORD = '<contraseña-local>'
$env:LUZPARRAL_DEMO_PASSWORD = '<contraseña-demo-temporal-distinta>'
php database/synthetic/generate_synthetic.php --reset
Remove-Item Env:LUZPARRAL_DB_PASSWORD
Remove-Item Env:LUZPARRAL_DEMO_PASSWORD
```

El generador se niega a operar sobre una base distinta de la indicada en
`LUZPARRAL_DB_ALLOWED_DATABASE` —cuyo valor seguro por defecto es `luzparral`—
y no elimina datos si encuentra contenido que no tenga su marcador sintético.

El archivo `validate_synthetic.sql` contiene los controles de cantidad,
consistencia y carácter sintético usados después de cada generación.
La validación automatizada que retorna un código de error ante inconsistencias es:

```powershell
php artisan luzparral:validate-synthetic --require-runtime
```

## Paquete Power On sintético para QA

Para probar la importación controlada sin usar archivos institucionales, se
puede generar un ZIP compatible con `Captura Power On`. Por defecto contiene
300 contingencias y no incluye nombres, direcciones ni teléfonos reales:

```powershell
php database/synthetic/generate_poweron_package.php
```

El ZIP, su suma SHA-256 y sus metadatos quedan en `artifacts`. La cantidad se
puede ajustar entre 1 y 1.000 con `--count`, por ejemplo:

```powershell
php database/synthetic/generate_poweron_package.php --count=500
```

Cada ejecución es determinística. Los identificadores comienzan con `SYN-QA2`
y el paquete contiene exactamente los cuatro archivos exigidos por el adaptador.

El ciclo completo de inicialización, adopción, respaldo y restauración está en
[`docs/CICLO_BASE_DATOS.md`](../../docs/CICLO_BASE_DATOS.md).

## Usuarios de demostración

El generador exige `LUZPARRAL_DEMO_PASSWORD` con al menos doce caracteres y no
la muestra en su salida. La variable debe eliminarse al terminar y estas cuentas
no deben permanecer activas al publicar.

## Base institucional

El mismo generador puede apuntar a la cuenta institucional mediante las
variables `LUZPARRAL_DB_HOST`, `LUZPARRAL_DB_PORT`, `LUZPARRAL_DB_DATABASE`,
`LUZPARRAL_DB_ALLOWED_DATABASE`, `LUZPARRAL_DB_USERNAME` y
`LUZPARRAL_DB_PASSWORD`. El nombre permitido debe declararse explícitamente si
la universidad asigna un esquema distinto. Las credenciales nunca deben
guardarse en Git.
