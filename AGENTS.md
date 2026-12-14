# AGENTS.md — Contrato Obligatorio del Agente de Desarrollo (Bienes Patrimoniales)

**Proyecto:** Bienes Patrimoniales — I.E. Politécnico Rafael Santiago Loayza Guevara
Sistema **local de un solo usuario** para el inventario patrimonial del colegio. Nació separado de SIGI (Fase 3 de SIGI, diciembre 2026) y **no tiene ningún vínculo con SIGI**: ni base de datos compartida, ni contratos, ni usuarios, ni talleres, ni años escolares.
Este archivo es el contrato técnico y funcional obligatorio. Si una instrucción futura contradice este documento, avisa al usuario y espera confirmación explícita antes de escribir código.

**Documentos de referencia obligatoria en `docs/`:**
- `docs/ESPECIFICACION_FUNCIONAL.md` — Reglas de negocio del inventario.
- `docs/SISTEMA_DISENO.md` — Paleta, tokens Tailwind v4, tipografía, medidas e iconografía obligatorias.
- `docs/ESQUEMA_BD.md` — Tablas y columnas en PostgreSQL 16+.
- `docs/INSTALACION.md` — Instalación en Windows (única forma de instalarlo).

---

## 0. Cómo trabaja el agente
1. **Una tarea a la vez:** inventario de lo afectado → propuesta de cambios a este archivo y a `docs/` → aprobación del usuario → programar → pruebas → resumen.
2. **Nada se da por terminado** sin `php artisan test` y `npm run verificar` en verde.
3. **Cero invención:** No instalar paquetes fuera de la sección 1 sin preguntar. Ante cualquier duda funcional, pregunta al usuario antes de asumir reglas.

---

## 1. Stack (cerrado)
- **Backend:** PHP 8.4+, Laravel 12 (Inertia + React + TypeScript), PostgreSQL 16+.
- **Frontend:** React 19 + TypeScript + Inertia.js v2, Tailwind CSS v4 + shadcn/ui + `lucide-react`, Node 22 LTS o superior + Vite.
- **Paquetes autorizados:** `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `picqer/php-barcode-generator`, `setasign/fpdf` (etiquetas Code 128 y PDF de listas con `Shared/Support/PdfTablaRapida`).
- **Reportes de listas (el inventario es acumulativo y crece cada año):** los PDF usan `Shared/Support/PdfTablaRapida` y los Excel grandes usan `Shared/Support/XlsxRapido` (escriben fila por fila, memoria casi fija). No usar `maatwebsite/excel` ni dompdf para exportar listas de bienes: con 60 000 bienes pasaban de 1 GB de memoria. Las acciones que exportan o importan muchos bienes llaman `@set_time_limit(300)` al inicio. Prueba de referencia: `tests/Feature/BienesPatrimoniales/ExcelInventarioGrandeTest.php`.
- **Testing:** Pest (`RefreshDatabase`), base de pruebas `bienes_testing`.
- **Dónde corre:** **solo en una PC con Windows**, con el instalador portable de `instalador/windows/` (doble clic, sin internet). **Prohibido** agregar Docker, instaladores de Linux o despliegue en servidor.

---

## 2. Sin login, sin roles, sin año escolar
- El sistema **entra directo**: no hay pantalla de inicio de sesión, cuentas, contraseñas, roles, permisos ni Policies. Prohibido agregarlos sin aprobación expresa.
- `/` lleva directo a la portada de Bienes. La **pantalla de carga** (`components/sigi/PantallaCarga.tsx`, montada en `app.tsx`) aparece **cada vez que se abre o se recarga cualquier página** (no al navegar dentro del sistema).
- El inventario es **acumulativo**: nunca se limita ni se filtra por año escolar. Las tomas de inventario no llevan año ni tipo; se identifican por su nombre y fecha.
- Solo escucha en `127.0.0.1` (la misma PC).

---

## 3. Arquitectura: molde interno idéntico
- Módulos en `app/Modules/{BienesPatrimoniales}` más `Shared`. Namespace `App\Modules\...`.
- **Molde interno (`app/Modules/{Modulo}/`):**
  - `Database/Migrations/` y `Database/Seeders/`
  - `Models/` — extienden `Shared\Models\BaseModel`.
  - `Services/` — una clase enfocada por caso de uso. Prohibidas las "clases Dios".
  - `Http/Controllers/` (delgados, máx. ~150–200 líneas) y `Http/Requests/` (un FormRequest por escritura).
  - `Imports/`, `Exports/`, `Reports/` y `Resources/views/pdf/` (namespace `bienes_patrimoniales::pdf.{vista}`).
  - `Console/Commands/` — delgados: solo llaman a sus Services.
  - `Routes/web.php` y `Providers/{Modulo}ServiceProvider.php` (extiende `ModuloServiceProvider`).
- **Frontend:** `resources/js/components/sigi/` (componentes visuales compartidos; el nombre de carpeta se conserva del diseño original), `resources/js/pages/{Modulo}/`, `resources/js/modules/{Modulo}/{components,hooks,types}/`.
- **Pruebas:** `tests/Feature/{Modulo}/`, un archivo Pest por caso de uso. `tests/Feature/Fase0/` prueba las protecciones de Shared.
- **Crecimiento limpio:** una función nueva = clases pequeñas nuevas (Service / Controller / Report / Export) + test, sin reescribir flujos probados.
- **`Shared`:** solo infraestructura transversal (modelo base, auditoría, macros de migración, protecciones de borrado, layout base de PDF). Prohibida lógica de negocio.

---

## 4. Cero borrado físico (4 capas, todas obligatorias)
1. **Base de datos:** Toda FK usa `->restrictOnDelete()`. Prohibido `cascadeOnDelete()`, `nullOnDelete()` y `onDelete('cascade')`.
2. **Modelo:** `delete()`, `forceDelete()` y `destroy()` lanzan `BorradoFisicoProhibido`. Prohibido `SoftDeletes`.
3. **Query Builder:** `Modelo::query()->delete()` lanza `BorradoFisicoProhibido` (`BuilderSinBorrado`).
4. **Triggers PostgreSQL:** toda tabla de dominio usa `ProtegeBorrado::en($tabla)`; las de historial usan `ProtegeBorrado::soloAgregar($tabla)` (bloquea también `UPDATE`).
- **Cómo dar de baja:** `activo = false`, `en_baja = true` o `unificada_en_id`.
- **Tests en PostgreSQL:** usar `RefreshDatabase`. Nunca dos `expect(...)->toThrow(QueryException::class)` en el mismo test (SQLSTATE 25P02).

---

## 5. Auditoría y respaldos
- `RegistroProtegido` escribe en `audit_log` cada creación y edición (sin usuario: el sistema es de una sola persona).
- `bienes_historial` registra todo cambio de un bien en silencio. **Nunca se exige motivo obligatorio.**
- Tablas de solo agregar: `audit_log`, `bienes_historial`.
- **Sin respaldos:** el sistema no hace copias de seguridad. Si se daña el disco, se pierden los datos. Prohibido agregar respaldos sin aprobación.

---

## 6. Reglas críticas del inventario (resumen)
- **14 campos oficiales SBN / Margesí:** `codigo_patrimonial` (8 dígitos) + `correlativo` (4 dígitos, relleno con ceros) forman `codigo_unico` de 12 dígitos; `codigo_margesi` opcional único; estado de 1 letra (`N`, `B`, `R`, `M`, `X`, `Y`); `fecha_registro`; baja opcional en bloque de 3 campos (`doc_baja` + `fecha_baja` + `motivo_baja` de 1 letra `A..P`). Duplicados: ventana emergente en alta manual y separación `Nuevos` / `Existentes` / `Con error` en la vista previa del Excel.
- **Ambientes** de toda la institución con `alias` (`jsonb`), usados al importar el Excel (no hay unificación de ambientes). **Sin vínculo con talleres.**
- **Etiqueta única Code 128C** en A4 5×10 (50 por hoja), encabezado `I.E.P.R.S. LOAYZA G.`, texto `XXXXXXXX-XXXX`. Escáner HBAPOS U2-B (HID teclado + cámara) e interfaz adaptable a móvil.
- **Tomas de inventario** acumulativas (por ambiente o general) con Encontrados, Faltantes, No registrados y Desubicados; reporte PDF y Excel.

---

## 7. Base de datos, código e interfaz
- **BD:** Español sin tildes ni ñ, `snake_case`, tablas en plural, FK `{entidad}_id`, estados `string` con `CHECK`, datos flexibles `jsonb`. Migraciones aplicadas no se reescriben: se crea una nueva.
- **Código:** Dominio en español (`Bien`, `Ubicacion`, `SesionInventario`), sufijos técnicos en inglés. Lógica en `Services`. Importaciones Excel siempre con vista previa.
- **Interfaz:** Cumplir al 100 % `docs/SISTEMA_DISENO.md` (`SigiSidebar` con botón `☰` e íconos puros sin cajas de color, portadas con `SigiHubCard`, `SigiMetricRow`, `SigiStatusText`, cero textos largos). La pantalla de carga es sobria: trazos de línea, sin emojis ni íconos en cajas, respeta `prefers-reduced-motion`.
