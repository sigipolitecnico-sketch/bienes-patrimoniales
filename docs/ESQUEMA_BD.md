# Esquema de Base de Datos — Bienes Patrimoniales (PostgreSQL 16+)

Base propia: `bienes` (pruebas: `bienes_testing`). **No comparte nada con la base de SIGI.**

Leyenda:
- Todas las claves foráneas usan `restrictOnDelete`.
- Todas las tablas de dominio bloquean `DELETE` y `TRUNCATE` por trigger (`ProtegeBorrado::en`).
- **(S)** = Tabla de solo agregar (`ProtegeBorrado::soloAgregar`: bloquea además `UPDATE`).
- No existen tablas de usuarios, roles, permisos, talleres, años escolares ni respaldos.

---

## Shared
- `audit_log` **(S)**: `accion`, `tabla`, `registro_id`, `antes` (`jsonb`), `despues` (`jsonb`), `motivo`, `ip`, `creado_en`.

## Bienes Patrimoniales (`BienesPatrimoniales`)
- `ubicaciones` (ambientes): `nombre` (único), `alias` (`jsonb`), `unificada_en_id` (opcional, apunta al ambiente principal cuando se unifican duplicados), `activo`, timestamps.
- `bienes`: `codigo_patrimonial` (8 dígitos), `correlativo` (4 dígitos; único junto con `codigo_patrimonial`), `codigo_unico` (12 dígitos, único, valor del Code 128), `codigo_margesi` (opcional, único parcial), `descripcion`, `marca`, `modelo`, `color`, `serie`, `estado` (`N` | `B` | `R` | `M` | `X` | `Y`), `fecha_registro`, `ubicacion_id`, `en_baja`, `doc_baja`, `fecha_baja`, `motivo_baja` (`A`..`P`), timestamps. `CHECK`: el bloque de baja va completo o vacío. Índices GIN trigrama (`pg_trgm`).
- `bienes_historial` **(S)**: `bien_id`, `accion` (`creacion` | `edicion` | `cambio_estado` | `cambio_ubicacion` | `baja` | `reactivacion` | `importacion`), `antes` (`jsonb`), `despues` (`jsonb`), `motivo` (100 % opcional), `creado_en`.
- `sesiones_inventario` (tomas de inventario, **acumulativas, sin año ni tipo**): `ubicacion_id` (`null` = general), `nombre`, `estado` (`abierta` | `cerrada`), `iniciada_en`, `cerrada_en`, `observacion`, timestamps.
- `sesion_inventario_items`: `sesion_id`, `bien_id` (`null` solo si `no_registrado`), `codigo_leido` (único por sesión), `resultado` (`encontrado` | `faltante` | `no_registrado` | `desubicado`), `ubicacion_esperada_id`, `estado_bien` (foto), `en_baja` (foto), `escaneado_en`, timestamps.

## Tablas del framework
`cache`, `cache_locks`, `sessions`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

## Lo que existía en SIGI y no pasó
`ubicaciones.taller_id`, `sesiones_inventario.anio_escolar_id`, `sesiones_inventario.tipo`, `bienes_historial.usuario_id`, `sesion_inventario_items.escaneado_por` y la autoría por usuario. Las sesiones de "Supervisión" de SIGI se importan como tomas de inventario normales.
