# Despliegue de SIGCEL en Parra

Este procedimiento publica primero una versión candidata en el puerto `8004` y
reserva `8003` como origen interno de la publicación HTTPS de producción en
`https://parra.chillan.ubiobio.cl/sigcel`. MySQL 8.4 se ejecuta en la misma cuenta como un
contenedor rootless separado, con volumen persistente y sin publicar `3306`.
Los puertos `8004/8003` corresponden a la asignación confirmada por la
administración de Parra; no deben sustituirse por puertos libres no asignados.

## Estado comprobado del servidor

La inspección realizada con la cuenta institucional confirmó:

- arquitectura `x86_64` y espacio disponible suficiente en `/home`;
- Podman `5.8.2` en modo `Rootless=true`;
- `Linger=yes`, necesario para persistencia de servicios del usuario;
- puertos asignados `8004` para staging y `8003` para producción;
- ausencia inicial de contenedores e imágenes previas en la cuenta.

El 1 de octubre de 2026 staging quedó saludable en `8004` con la imagen
`luzparral-app:ef209b7d3d9e`. MySQL permaneció privado, la restauración
temporal verificó 20 tablas y el reinicio de contenedores conservó aplicación,
base y esquema. Permanecen pendientes la apertura externa, el reinicio completo
del servidor y la promoción a producción.

## Arquitectura resultante

- Una instancia `mysql:8.4.11` llamada `luzparral-mysql`.
- Un volumen `luzparral-mysql-data` que no se elimina al recrear el contenedor.
- Una red `luzparral-private` creada con `--internal`, utilizada por MySQL y
  las aplicaciones.
- Una red `luzparral-edge`, utilizada solo por las aplicaciones para publicar
  `8004` y `8003`.
- Bases y usuarios distintos: `sigcel_staging` y `sigcel_production`.
- Aplicaciones separadas, con sus propios archivos privados y volúmenes de
  `storage`.
- MySQL se conecta solo a la red privada. Solo `8004` y `8003` se publican en
  el host; MySQL no utiliza `--publish`.

Las razones y escenarios de calidad se documentan en
[`DECISIONES_ARQUITECTURA_DESPLIEGUE.md`](DECISIONES_ARQUITECTURA_DESPLIEGUE.md).

## 1. Crear el paquete local después del commit

El repositorio debe estar limpio. Desde PowerShell, en `luzparral-app`:

```powershell
.\deploy\EXPORTAR_IMAGEN.ps1
```

El comando construye la aplicación y exporta dos imágenes Linux `amd64`:

- `luzparral-app-COMMIT-linux-amd64.tar`;
- `mysql-8.4.11-linux-amd64.tar`.

Cada TAR posee un `.sha256` y un `.metadata.json`. No utilizar el paquete
antiguo `luzparral-app-f0a05a164686-linux-amd64.tar`.

## 2. Transferir con FileZilla

Conectar por SFTP a `parra.chillan.ubiobio.cl`, puerto `22`, y organizar:

```text
~/luzparral/
|-- artifacts/
|-- backups/
|-- config/
`-- scripts/
```

Transferir a `artifacts/` los dos TAR y sus archivos adyacentes. Transferir a
`scripts/`:

- `load-image.sh`;
- `database.sh`;
- `backup-database.sh`;
- `restore-database.sh`;
- `test-backup-restore.sh`;
- `deploy.sh`;
- `verify.sh`;
- `operational-check.sh`;
- `test-persistence.sh`;
- `initialize-staging.sh`.

Transferir temporalmente a `config/` las plantillas `mysql.env.example`,
`parra.env.example`, `parra-production.env.example` y
`staging-seed.env.example`. Las plantillas no contienen claves.

## 3. Preparar permisos y cargar las imágenes

En la sesión SSH:

```bash
mkdir -p ~/luzparral/{artifacts,backups,config,scripts}
chmod 700 ~/luzparral/config ~/luzparral/backups
chmod 755 ~/luzparral/scripts/*.sh

~/luzparral/scripts/load-image.sh ~/luzparral/artifacts/mysql-8.4.11-linux-amd64.tar
~/luzparral/scripts/load-image.sh ~/luzparral/artifacts/luzparral-app-COMMIT-linux-amd64.tar
podman images
```

`load-image.sh` detiene la carga si la suma SHA-256 no coincide.

## 4. Crear las configuraciones privadas

```bash
cp ~/luzparral/config/mysql.env.example ~/luzparral/config/mysql.env
cp ~/luzparral/config/parra.env.example ~/luzparral/config/parra-staging.env
cp ~/luzparral/config/parra-production.env.example ~/luzparral/config/parra-production.env
cp ~/luzparral/config/staging-seed.env.example ~/luzparral/config/staging-seed.env
chmod 600 ~/luzparral/config/*.env
```

Editar los cuatro archivos y reemplazar todos los valores `REEMPLAZAR_*`. Las
claves MySQL deben tener al menos 24 caracteres y usar letras, números, punto,
guion, guion bajo o virgulilla. Se recomienda generarlas con un gestor de
contraseñas. No pegarlas en correos, capturas, Git ni comandos de chat.

Las correspondencias deben ser exactas:

| Archivo de aplicación | Base/usuario/clave en `mysql.env` |
| --- | --- |
| `parra-staging.env` | `MYSQL_STAGING_DATABASE`, `MYSQL_STAGING_USER`, `MYSQL_STAGING_PASSWORD` |
| `parra-production.env` | `MYSQL_PRODUCTION_DATABASE`, `MYSQL_PRODUCTION_USER`, `MYSQL_PRODUCTION_PASSWORD` |

`APP_KEY` debe ser distinta en cada entorno. Puede generarse localmente con
`php artisan key:generate --show`. Staging mantiene `SESSION_PATH=/` y
`SESSION_SECURE_COOKIE=false`. Producción exige `APP_URL` y `ASSET_URL` con
`https://parra.chillan.ubiobio.cl/sigcel`, `SESSION_PATH=/sigcel` y
`SESSION_SECURE_COOKIE=true`.

## 5. Iniciar MySQL privado

```bash
~/luzparral/scripts/database.sh start mysql:8.4.11 ~/luzparral/config/mysql.env
~/luzparral/scripts/database.sh status
```

El segundo comando debe mostrar `healthy`, red interna, que MySQL no está unido
a la red de entrada y `Puerto 3306: no publicado`. No se debe agregar
`-p 3306:3306` ni una regla de firewall para MySQL.

## 6. Desplegar staging en 8004

```bash
~/luzparral/scripts/deploy.sh \
  staging \
  luzparral-app:TAG_COMMIT \
  ~/luzparral/config/parra-staging.env \
  ~/luzparral/config/mysql.env
```

El script valida las configuraciones, crea un respaldo, detiene brevemente la
versión anterior si existe, ejecuta `php artisan migrate --force` en un
contenedor efímero y publica la nueva imagen. Si la migración falla, vuelve a
iniciar la aplicación anterior. Si falla `/up`, revierte su imagen; una
reversión de esquema se realiza únicamente mediante un respaldo verificado.

En el primer despliegue, inicializar una sola vez el conjunto de demostración:

```bash
~/luzparral/scripts/initialize-staging.sh \
  ~/luzparral/config/parra-staging.env \
  ~/luzparral/config/staging-seed.env

rm ~/luzparral/config/staging-seed.env
```

El generador se niega a reemplazar información no reconocida. Staging debe
contener exclusivamente datos sintéticos.

## 7. Verificación técnica y funcional

```bash
~/luzparral/scripts/verify.sh staging --database
~/luzparral/scripts/operational-check.sh staging
podman ps
podman port luzparral-mysql
```

La auditoría adicional comprueba Podman rootless, `Linger`, políticas de
reinicio, volúmenes, puertos asignados, espacio disponible y el checksum del
respaldo más reciente. El último comando no debe imprimir nada.
Desde una red autorizada abrir:

`http://parra.chillan.ubiobio.cl:8004`

Si el alcance de red institucional impide el acceso directo, el diagnóstico
puede realizarse por SSH sin cambiar el puerto del contenedor:

```powershell
ssh -N -L 127.0.0.1:28004:127.0.0.1:8004 USUARIO@parra.chillan.ubiobio.cl
```

Mientras el túnel permanezca abierto, usar `http://127.0.0.1:28004`. Este
puerto es local al equipo autorizado; Parra continúa publicando `8004`.

La aceptación manual debe revisar inicio y cierre de sesión, dashboard,
**filtros por dia, mes, año y rango**, mapa, detalle, búsqueda, pronostico
Windy y los tres informes. La importacion controlada debe permitir previsualizar
el lote sintético, confirmar sin duplicar códigos y **explicar las** causas de
rechazo. Administración debe poder **editar y eliminar** antecedentes con
confirmación y bitácora. El **mapa debe actualizar el area visible**, agrupar
marcadores y conservar las capas agregadas autorizadas.

## 8. Probar respaldo y restauración sin alterar staging

Generar un respaldo manual y tomar la ruta informada:

```bash
~/luzparral/scripts/backup-database.sh \
  staging \
  ~/luzparral/config/mysql.env \
  ~/luzparral/backups

~/luzparral/scripts/test-backup-restore.sh \
  staging \
  ~/luzparral/backups/staging-FECHA.sql
```

El ensayo verifica SHA-256, restaura en una base temporal, cuenta sus tablas y
la elimina. No modifica `sigcel_staging`.

`restore-database.sh` queda reservado para una recuperación real: exige la
aplicación detenida, metadatos coincidentes, checksum válido y destino vacío.
Nunca elimina tablas ni ejecuta `migrate:fresh`.

## 9. Probar persistencia

Fuera de una demostración, ejecutar la prueba protegida por confirmación:

```bash
~/luzparral/scripts/test-persistence.sh \
  staging \
  --confirm-restart \
  ~/luzparral/config/mysql.env \
  ~/luzparral/backups
```

El script genera un respaldo antes de reiniciar MySQL y la aplicación, espera
que ambos queden saludables y termina con `operational-check.sh`. No elimina
contenedores, volúmenes ni bases. La comprobación definitiva tras reiniciar el
servidor completo debe coordinarse con la Universidad y registrarse como
evidencia.

La rutina, retención propuesta y respuesta a incidentes se documentan en
[`OPERACION_PARRA.md`](OPERACION_PARRA.md).
## 10. Promover a producción mediante `/sigcel`

Solo después de aprobar staging:

```bash
~/luzparral/scripts/deploy.sh \
  production \
  luzparral-app:TAG_COMMIT \
  ~/luzparral/config/parra-production.env \
  ~/luzparral/config/mysql.env

~/luzparral/scripts/verify.sh production --database
~/luzparral/scripts/operational-check.sh production
```

El contenedor escucha en `8003`, pero la URL destinada a usuarios es
`https://parra.chillan.ubiobio.cl/sigcel`. El proxy institucional debe retirar
el prefijo público `/sigcel` al reenviar la solicitud a `127.0.0.1:8003` y
conservar `Host` y `X-Forwarded-Proto: https`. `APP_URL` y `ASSET_URL` vuelven a
incorporar el prefijo en los enlaces entregados al navegador. Después del
despliegue se debe verificar en la URL pública el acceso, los recursos
estáticos, el inicio y cierre de sesión, las descargas y la navegación sin
perder el prefijo `/sigcel`.

Producción se crea vacía mediante migraciones. No se ejecuta el generador
sintético ni seeders. Las cuentas autorizadas se aprovisionan con el mecanismo
descrito en [`SEGURIDAD_OPERATIVA.md`](SEGURIDAD_OPERATIVA.md).

## Límites antes de uso empresarial

Hasta disponer de HTTPS, política institucional de copias externas y cuentas
reales autorizadas, la instancia debe tratarse como demostración académica. El
despliegue universitario no equivale al despliegue definitivo dentro de la
empresa.
