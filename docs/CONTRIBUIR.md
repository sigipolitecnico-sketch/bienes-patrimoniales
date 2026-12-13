# Guía para practicantes: cómo mejorar Bienes Patrimoniales

> **Guía completa:** `docs/manuales/02-GUIA-PARA-PRACTICANTES.md` (tecnologías, reglas, cómo crear o modificar módulos y cómo actualizar el sistema en uso sin dañar los datos). Protección de datos: `docs/manuales/03-PROTECCION-DE-DATOS.md`.

## Versiones

- **`v1.0` es la versión original entregada al colegio. Está protegida: no se borra ni se modifica.**
- Cada mejora se trabaja en una **rama** nueva y entra a `main` con un *Pull Request*
  (GitHub corre las pruebas solo; si salen en rojo, no se une).
- Cuando un conjunto de mejoras está listo y probado, se publica una **versión nueva** en GitHub
  (*Releases → Draft a new release*) con la etiqueta siguiente: `v1.1` (correcciones), `v2.0` (funciones o módulos nuevos).
- Para llevarla a la PC del colegio: `bash scripts/empaquetar.sh` arma el ZIP y allí se usa
  **ACTUALIZAR BIENES.bat** (ver `docs/INSTALACION.md`).

```bash
git clone https://github.com/sigipolitecnico-sketch/bienes-patrimoniales.git
cd bienes-patrimoniales
git checkout -b mejora/nombre-corto      # rama para tu cambio
# ... programar, probar ...
git commit -am "Qué cambiaste, en una línea"
git push -u origin mejora/nombre-corto   # luego abre el Pull Request en GitHub
```

## Preparar tu PC (Windows, primera vez)

Requisito: **Node.js 22 LTS** y **Git**. PHP 8.4 y PostgreSQL 16 se descargan solos (portables, sin administrador):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\windows\instalar-entorno.ps1
```

Deja todo en `..\sigi-runtime`, crea las bases `bienes` y `bienes_testing` (puerto 5433) con el
inventario vacío (no hay datos reales del colegio en GitHub). Luego `php artisan serve` →
http://127.0.0.1:8000 (no tiene login).

## Antes de escribir código: leer las reglas

1. **`AGENTS.md`** — reglas obligatorias de arquitectura (son cortas; léelas completas).
2. `docs/ESPECIFICACION_FUNCIONAL.md` — qué hace el sistema.
3. `docs/ESQUEMA_BD.md` — tablas.

Lo más importante:
- El código vive en `app/Modules/BienesPatrimoniales/` (servicios, modelos, rutas y migraciones).
- Es un sistema **local y sin login**, y el inventario es **acumulativo** (no depende del año).
- **Nunca** se borran datos físicamente ni se editan migraciones ya aplicadas: siempre una migración nueva.
- Controladores y comandos delgados: la lógica va en `Services/`.
- **Cada caso nuevo lleva su prueba** en `tests/Feature/<Modulo>/`.

## Antes de subir (las dos deben salir en verde)

```bash
php artisan test          # todas las pruebas
npm run verificar         # tipos, lint, formato y compilación de la interfaz
vendor/bin/pint           # ordena el estilo del código PHP
```

## Nunca subir a GitHub

`.env`, contraseñas, credenciales de Google Drive, copias de la base (`*.dump`, `*.sql`), Excel o PDF
con datos de alumnos. El `.gitignore` ya bloquea los más comunes; revisa `git status` antes de cada commit.
