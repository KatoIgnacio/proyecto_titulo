# SIGCEL Luzparral

Sistema de Información Georeferenciado Centralizado Eléctrico.

Aplicación principal del proyecto de título de Kato Bello Martínez y Carlos
Sepúlveda Navarrete. El sistema utiliza Laravel 12, Inertia, React con
TypeScript y MySQL.

El prototipo histórico permanece en `../CIOP_WEB` y los archivos operacionales
en `../CIOP_DATA`. Ninguno de esos archivos se carga automáticamente en esta
aplicación.

## Preparación local

1. Copiar `.env.example` como `.env`.
2. Completar `DB_PASSWORD` con la clave local, sin guardarla en Git.
3. Ejecutar `composer install` y `npm install`.
4. En una base vacía, ejecutar `php artisan migrate` sin seeders.
5. Ejecutar `npm run build` y `composer run dev`.

No ejecute `migrate:fresh` sobre una base con información que deba conservarse.
Los datos de demostración deben ser exclusivamente sintéticos o anonimizados.

### Adoptar la base sintética local existente

Si `luzparral` ya contiene el conjunto generado y aún no posee historial de
migraciones, ejecute:

```powershell
php artisan luzparral:adopt-existing-schema --confirm-synthetic
php artisan migrate
```

El primer comando valida el marcador y las columnas esperadas antes de registrar
la línea base. El segundo crea solamente las tablas internas faltantes de Laravel.

## Usuarios sintéticos

El seeder crea cinco usuarios para desarrollo solamente cuando se proporciona
`LUZPARRAL_DEMO_PASSWORD`; no contiene ni imprime una contraseña conocida y se
niega a ejecutarse en producción. El acceso público permite crear únicamente
cuentas temporales de Consulta, con vigencia de siete días, contraseña robusta
y sujeción al límite institucional de usuarios activos.

## Datos sintéticos completos

Los scripts MySQL de `database/synthetic` generan comunas, alimentadores, 5.000
puntos de suministro, 360 contingencias, impactos, historial y errores de
importación controlados. Las credenciales se entregan mediante variables de
entorno y nunca se versionan.

## Configuración por entorno

La separación entre el entorno local y la configuración institucional se
describe en [`docs/CONFIGURACION_ENTORNOS.md`](docs/CONFIGURACION_ENTORNOS.md).
La plantilla `.env.production.example` no contiene secretos y no debe utilizarse
sin reemplazar sus marcadores.

La imagen compatible con Docker y Podman y su ejecución local están descritas en
[`docs/CONTENEDORES.md`](docs/CONTENEDORES.md).
Esa guía incluye el ensayo integral aislado con Docker, MySQL 8.4.11 y el
conjunto sintético completo. El contenedor de aplicación fija PHP 8.3.36 como
versión mínima del runtime; no se debe volver a una etiqueta 8.3 anterior ni a
una etiqueta flotante sin repetir la comprobación de seguridad y las pruebas.

Los escenarios de migración, generación sintética, respaldo, restauración y
validación están descritos en [`docs/CICLO_BASE_DATOS.md`](docs/CICLO_BASE_DATOS.md).

El aprovisionamiento de las cinco cuentas, la recuperación sin SMTP y las
protecciones de sesión están documentados en
[`docs/SEGURIDAD_OPERATIVA.md`](docs/SEGURIDAD_OPERATIVA.md). Esa guía también
describe el autorregistro de cuentas de Consulta desde el acceso público, su
vencimiento automático y sus permisos de solo lectura. No existe un flujo
administrativo paralelo para generar credenciales temporales.

Los informes permiten filtrar contingencias con o sin clientes críticos y
electrodependientes. Los PDF ejecutivo, de desarrollo e integral incorporan un
mapa esquemático generado localmente a partir de coordenadas sintéticas, sin
consultar teselas ni servicios externos.
Las fórmulas, poblaciones y unidades de los indicadores se documentan en
[`docs/INDICADORES_Y_FORMULAS.md`](docs/INDICADORES_Y_FORMULAS.md).

La exportación verificable de la imagen y el procedimiento para los puertos
institucionales `8003` y `8004` están documentados en
[`docs/DESPLIEGUE_PARRA.md`](docs/DESPLIEGUE_PARRA.md).
El inventario vigente de módulos, arquitectura, seguridad, evidencia y
pendientes de producción se encuentra en
[`docs/CATASTRO_FINAL_DESARROLLO_20261119.md`](docs/CATASTRO_FINAL_DESARROLLO_20261119.md).
El cierre de las observaciones docentes más recientes se registra en
[`docs/REVISION_DOCENTE_20261119.md`](docs/REVISION_DOCENTE_20261119.md).
La instancia MySQL 8.4 de Parra permanece en una red interna sin publicar
`3306`; sus decisiones y escenarios de calidad se justifican en
[`docs/DECISIONES_ARQUITECTURA_DESPLIEGUE.md`](docs/DECISIONES_ARQUITECTURA_DESPLIEGUE.md).
El cierre local y los controles que solo pueden resolverse dentro del servidor
se separan en
[`docs/INFORME_PREMIGRACION_PARRA.md`](docs/INFORME_PREMIGRACION_PARRA.md).
La auditoría rutinaria, la prueba protegida de persistencia, los respaldos y la
respuesta a incidentes se reúnen en
[`docs/OPERACION_PARRA.md`](docs/OPERACION_PARRA.md).

La comprobación de salud, los errores controlados de base de datos y la lectura
de logs están documentados en
[`docs/DIAGNOSTICO_OPERATIVO.md`](docs/DIAGNOSTICO_OPERATIVO.md). Las
dependencias de ejecución, construcción y datos se detallan en
[`docs/DEPENDENCIAS_EXTERNAS.md`](docs/DEPENDENCIAS_EXTERNAS.md).

La validación de calidad, los períodos calendario por día, mes, año o rango,
la recuperación del pronóstico Windy y la prueba de 5/10/30 sesiones concurrentes
están documentados en
[`docs/CALIDAD_RENDIMIENTO.md`](docs/CALIDAD_RENDIMIENTO.md).

La secuencia de estados, el registro atómico de cambios y las autorizaciones de
la bitácora se describen en
[`docs/TRAZABILIDAD_CONTINGENCIAS.md`](docs/TRAZABILIDAD_CONTINGENCIAS.md).

El registro de avances en terreno, la carga privada de evidencias y sus
permisos se describen en
[`docs/ANTECEDENTES_TERRENO.md`](docs/ANTECEDENTES_TERRENO.md).

La validación previa, el formato sintético, la prevención de duplicados y la
trazabilidad de lotes se describen en
[`docs/IMPORTACION_CONTROLADA.md`](docs/IMPORTACION_CONTROLADA.md).

La búsqueda paginada, la protección de identificadores, las consultas por área
visible y las capas geográficas agregadas se describen en
[`docs/BUSQUEDA_MAPA_ESCALABLE.md`](docs/BUSQUEDA_MAPA_ESCALABLE.md).

La cobertura de objetivos, RF, RNF e historias de usuario se consolida en
[`docs/MATRIZ_TRAZABILIDAD_ACADEMICA.md`](docs/MATRIZ_TRAZABILIDAD_ACADEMICA.md).
La evaluación requerida para OE4 y RNF05 se prepara, sin resultados inventados,
en [`docs/VALIDACION_USUARIOS.md`](docs/VALIDACION_USUARIOS.md).

La aceptación técnica previa en staging, separada de la evaluación con usuarios,
se ejecuta por cuenta y rol según
[`docs/ACEPTACION_FUNCIONAL_STAGING.md`](docs/ACEPTACION_FUNCIONAL_STAGING.md).

El resultado aprobado del 5 de octubre de 2026 se registra en
[docs/RESULTADO_ACEPTACION_FUNCIONAL_STAGING_20261005.md](docs/RESULTADO_ACEPTACION_FUNCIONAL_STAGING_20261005.md).
La arquitectura y el modelo de información implementados se describen en
[`docs/ARQUITECTURA_MODELO_ACTUAL.md`](docs/ARQUITECTURA_MODELO_ACTUAL.md), y el
balance final de logros, límites y trabajo futuro se mantiene en
[`docs/CATASTRO_CUMPLIMIENTO_ANTEPROYECTO.md`](docs/CATASTRO_CUMPLIMIENTO_ANTEPROYECTO.md).
