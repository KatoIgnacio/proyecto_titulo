
# SIGCEL — Sistema de Información Georeferenciado Centralizado Eléctrico

Proyecto de título desarrollado para optar al título profesional de Ingeniero Civil en Informática. SIGCEL tiene como objetivo apoyar la gestión y el seguimiento de contingencias eléctricas en Luzparral S.A., mediante la centralización y consulta de información operacional.

## Tecnologías utilizadas

- **Backend:** Laravel 12 y PHP.
- **Frontend:** React, TypeScript e Inertia.js.
- **Base de datos:** MySQL.
- **Mapas:** Leaflet y React Leaflet.
- **Despliegue:** Docker y Podman.

## Funcionalidades principales

- Dashboard con indicadores y filtros de contingencias.
- Mapa georreferenciado con capas de red eléctrica por sector.
- Buscador operacional y consulta del historial de contingencias.
- Actualización de estados y registro de antecedentes de terreno.
- Importación controlada de archivos Power On.
- Generación y exportación de informes CSV y PDF.
- Visualización de información meteorológica.
- Gestión de permisos según el rol de usuario.

## Ejecución local

La aplicación principal se encuentra en la carpeta `luzparral-app`. El prototipo previo CIOP_WEB se conserva en el historial de Git (commit `1f22822`). CIOP_DATA corresponde a archivos de referencia mantenidos fuera del repositorio. Ninguno es una dependencia de ejecución.

Para ejecutarla se requiere PHP, Composer, Node.js, npm y una base de datos MySQL configurada.

1. Ingresar a `luzparral-app`.
2. Copiar `.env.example` como `.env` y configurar la conexión a MySQL.
3. Instalar dependencias con `composer install` y `npm install`.
4. Generar la clave con `php artisan key:generate`.
5. En una base de datos vacía, ejecutar `php artisan migrate`.
6. Compilar el frontend con `npm run build`.
7. Iniciar la aplicación con `composer run dev`.

Para cargar información de demostración, consultar [la guía de datos sintéticos](luzparral-app/database/synthetic/README.md).

## Recorrido sugerido

Para revisar el funcionamiento del sistema se recomienda:

1. Iniciar sesión con una cuenta de demostración.
2. Consultar el Dashboard y aplicar filtros.
3. Abrir el mapa y activar las capas de red eléctrica.
4. Revisar una contingencia, su historial y los antecedentes de terreno.
5. Generar un informe y revisar el módulo de importaciones.

Las demostraciones deben realizarse con datos sintéticos o anonimizados.

