# Instalación de Bienes Patrimoniales

Se instala **solo en una PC con Windows** (no va al servidor). Entra directo, sin usuario ni contraseña.

> ⚠️ **Importante: el sistema no hace copias de seguridad.** Si se daña el disco de la computadora, **se pierden todos los datos** y no se pueden recuperar.

## Pasos (sin internet, sin administrador)

1. Descomprimir `BienesPatrimoniales-Windows.zip` en `C:\` (queda `C:\BienesPatrimoniales`).
2. Doble clic en **INSTALAR BIENES**. Sale una ventanita con barra de avance (sin ventanas negras).
   Crea la base de datos (el inventario empieza vacío; los bienes se cargan desde Excel en
   *Catálogo → Importar*). Si falla, el detalle queda en `runtime\instalacion.log`.
3. En el escritorio quedan dos iconos (una caja): **Bienes Patrimoniales** (abre) y
   **Bienes Patrimoniales - Apagar**.

## Uso diario

- El sistema **se enciende solo al prender la PC**, en segundo plano (acceso en la carpeta de inicio
  de Windows: `Win + R` → `shell:startup`, “Bienes Patrimoniales (encendido automatico)”; bórrelo si
  no lo quiere). Por eso la dirección (`http://127.0.0.1:8100` o la que indicó el instalador) funciona
  siempre desde el navegador, el historial o los favoritos.
- El icono **Bienes Patrimoniales** lo enciende si estaba apagado y abre el navegador.
- Los scripts están en `sistema\` (`iniciar.ps1`, `detener.ps1`, `comun.ps1`); `oculto.vbs` los
  ejecuta sin mostrar ventanas.

Todo vive dentro de `C:\BienesPatrimoniales` (PHP 8.4 y PostgreSQL 16 portables). No instala nada
en Windows. Usa los puertos 5434 (base de datos) y 8100 (web), distintos a los de SIGI, así que
ambos sistemas pueden estar en la misma PC; si están ocupados elige otros libres.

## Actualizar a una versión nueva (sin perder el inventario)

1. Descomprimir la versión nueva (`BienesPatrimoniales-Windows.zip`) en **otra** carpeta, por ejemplo
   en *Descargas*.
2. Doble clic en **ACTUALIZAR BIENES.bat** de esa carpeta nueva e indicar dónde está instalado
   (Enter = `C:\BienesPatrimoniales`).
3. Antes de cambiar nada guarda una copia de la base en `runtime\pgdata-antes-de-actualizar`. Reemplaza
   solo el programa: el inventario (`runtime\pgdata`), la configuración y los archivos se
   conservan. Al iniciar se aplican los cambios de la base (nunca borran datos). La versión anterior
   queda en `app-anterior` por si hay que volver atrás. También renueva los iconos del escritorio.

## Armar el paquete

`bash scripts/empaquetar.sh` (en Git Bash) deja `BienesPatrimoniales-Windows.zip`.
