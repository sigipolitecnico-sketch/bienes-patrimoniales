# Especificación Funcional — Bienes Patrimoniales
**Institución:** I.E. Politécnico Rafael Santiago Loayza Guevara
**Origen:** era el Módulo 5 de SIGI; desde diciembre de 2026 es un sistema aparte, local y de un solo usuario.

---

## 1. Reglas generales
- **Una PC, una persona:** se instala solo en la computadora de quien lleva el inventario (Windows). No va al servidor.
- **Sin login:** al abrir muestra una pantalla de carga breve y entra directo a la portada. No hay cuentas, contraseñas, roles ni permisos.
- **Sin vínculo con SIGI:** no usa talleres, años escolares ni usuarios de SIGI.
- **Inventario acumulativo:** nunca se limita por año escolar. Las tomas de inventario se guardan todas juntas, con su nombre y fecha.
- **Cero borrado físico:** nada se elimina; se desactiva (`activo = false`) o se da de baja (`en_baja = true`).
- **Cero trabas:** nunca se exige "motivo obligatorio" para crear, editar, cambiar de ambiente, dar de baja ni reactivar. Todo queda en `bienes_historial` con fecha/hora y valores antes/después.
- **Sin respaldos:** si se daña el disco, se pierden los datos.

## 2. Ambientes y nombres equivalentes (`alias`)
- Cubre todos los ambientes del colegio (aulas, laboratorios, AIP, biblioteca, almacenes, patio, dirección, talleres, etc.). Los talleres son ambientes como cualquier otro: **no hay enlace con el catálogo de talleres de SIGI.**
- No rechaza nombres escritos de distinta forma. Los **alias** sirven al **importar el Excel**: si una fila dice un nombre que está en el alias de un ambiente, el bien se asigna a ese ambiente. Un alias **no mueve** los bienes que ya están en otro ambiente (decisión de la usuaria: no hay botón de unificar; al volver a subir el Excel se actualiza). La columna `unificada_en_id` existe pero no se usa.

## 3. Datos del bien y etiqueta Code 128
- 14 campos SBN / Margesí: `codigo_patrimonial` (8 dígitos) + `correlativo` (4 dígitos) = `codigo_unico` de 12 dígitos (único dato codificado en la etiqueta); `codigo_margesi` opcional único; descripción, marca, modelo, color, serie; estado `N`, `B`, `R`, `M`, `X`, `Y`; `fecha_registro`; ambiente; baja en bloque de 3 campos (`doc_baja`, `fecha_baja`, `motivo_baja` A..P).
- Etiqueta única Code 128C en A4 5×10 (50 por hoja), encabezado `I.E.P.R.S. LOAYZA G.`.

## 4. Operación con escáner HBAPOS U2-B e interfaz móvil
1. **Consulta / edición rápida:** escanear abre la ficha del bien.
2. **Escaneo acumulado:** baja en lote y reporte comparativo contra la BD (general o de un ambiente) en PDF o Excel.
3. **Reactivación directa** de un bien dado de baja por error.
4. **Tomas de inventario:** por ambiente o general, **sin año**. Compara en vivo mientras se escanea y al cerrar congela **Encontrados**, **Faltantes**, **No registrados** y **Desubicados** con el desglose de estado y baja. Reporte en PDF o Excel en cualquier momento.
5. **Impresión, exportación y carga masiva:** etiquetas, exportación del inventario (activos y de baja) en Excel/PDF e importación desde Excel con vista previa.

