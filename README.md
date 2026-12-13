# Bienes Patrimoniales

I.E. Politécnico Rafael Santiago Loayza Guevara · Laravel 12 + PostgreSQL 16 + React 19 / Inertia v2.

Inventario patrimonial **local y de un solo usuario** (sin login), separado de SIGI. Registro de
bienes con los 14 campos SBN, ambientes, etiquetas Code 128, escáner HBAPOS U2-B, tomas de
inventario acumulativas y reportes PDF/Excel.

## Instalar

Ver **`docs/INSTALACION.md`**: instalador de Windows de doble clic (sin internet) y cómo
actualizar a una versión nueva sin perder el inventario.

¿Quieres mejorar el sistema? Lee **`docs/manuales/02-GUIA-PARA-PRACTICANTES.md`**.

## Desarrollo

Primera vez en Windows (requiere Node.js 22 y Git; PHP y PostgreSQL se descargan solos, portables):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\windows\instalar-entorno.ps1
```

Deja PHP y PostgreSQL en `../sigi-runtime` (compartido con SIGI si está al lado), puerto 5433, bases
`bienes` y `bienes_testing`.

| Comando | Para qué |
|---|---|
| `php artisan serve` | Abre el sistema en http://127.0.0.1:8000 |
| `composer verificar` / `php artisan test` | Estilo PHP y pruebas |
| `npm run verificar` | Tipos, ESLint, Prettier y compilación de la interfaz |

**No hace respaldos:** si falla el disco, se pierden los datos.

## Documentación

- `AGENTS.md` — reglas obligatorias para quien desarrolle.
- `docs/manuales/` — descripción del sistema, guía para practicantes y protección de datos (también en Word/PDF en la entrega).
- `docs/CONTRIBUIR.md` — resumen rápido para practicantes.
- `docs/ESPECIFICACION_FUNCIONAL.md`, `docs/ESQUEMA_BD.md`, `docs/SISTEMA_DISENO.md`, `docs/INSTALACION.md`.
