# Bienes Patrimoniales — Descripción del sistema

**Inventario patrimonial del colegio**
I.E. Politécnico "Rafael Santiago Loayza Guevara" · Versión 1.1 · Diciembre de 2026

## 1. Qué es

Bienes Patrimoniales es el sistema para llevar el **inventario de los bienes del colegio** (muebles, equipos, herramientas, etc.): dónde está cada bien, en qué estado se encuentra, cuáles se dieron de baja y qué se encontró o faltó en cada toma de inventario.

Se instala en **una sola computadora con Windows**, la de la persona encargada del inventario. Funciona sin internet y entra directo, sin usuario ni contraseña. No tiene ninguna relación con SIGI.

## 2. Qué se puede hacer

| Función | Descripción |
|---|---|
| **Catálogo** | Lista de todos los bienes con sus datos oficiales (formato SBN / Margesí): código patrimonial, descripción, marca, modelo, color, serie, estado y ambiente |
| **Ambientes** | Los lugares del colegio (aulas, laboratorios, talleres, almacenes, dirección…). Cada bien está en un ambiente |
| **Importar Excel** | Carga o actualiza el inventario desde Excel, con vista previa antes de confirmar |
| **Etiquetas** | Imprime etiquetas con código de barras (50 por hoja A4), por ambiente o seleccionadas |
| **Escáner** | Con un lector de código de barras: abrir la ficha de un bien, dar de baja varios bienes o comparar lo escaneado contra el inventario |
| **Tomas de inventario** | Por ambiente o general. Al escanear muestra en vivo los bienes **encontrados**, **faltantes**, **no registrados** y **en otro ambiente**. Se guardan todas con su nombre y fecha |
| **Reportes** | Inventario, bajas y tomas de inventario en Excel o PDF |
| **Historial** | Cada bien guarda todos sus cambios con fecha y hora |

## 3. Reglas del sistema

- **Nada se borra.** Un bien que ya no está se da de baja (con documento, fecha y motivo) y se puede reactivar si fue un error.
- **El inventario es acumulativo:** no depende del año escolar.
- **Los alias de ambientes** sirven al importar el Excel: si el Excel escribe un ambiente con otro nombre, se reconoce.

## 4. Dónde están los datos

| Qué | Dónde |
|---|---|
| Inventario, ambientes, tomas e historial | Base de datos PostgreSQL dentro de `C:\BienesPatrimoniales\runtime\pgdata` |
| Programa (código, sin datos) | GitHub: https://github.com/sigipolitecnico-sketch/bienes-patrimoniales |

> **Importante:** el sistema no hace copias de seguridad automáticas. Solo guarda una copia de la base cada vez que se instala una versión nueva. Se recomienda exportar el inventario a Excel cada cierto tiempo y guardarlo en una USB o en Drive.

## 5. Tecnología (resumen)

| Parte | Tecnología |
|---|---|
| Dónde corre | Windows 10/11, programa portable (PHP y PostgreSQL vienen incluidos) |
| Lógica del sistema | PHP 8.4 con Laravel 12 |
| Pantallas | React 19 con TypeScript, Inertia.js y Tailwind CSS |
| Base de datos | PostgreSQL 16 |
| Etiquetas | Código de barras Code 128 |
| Pruebas automáticas | Pest |

## 6. Documentos relacionados

- **Manual de instalación de Bienes Patrimoniales** — requisitos e instalación paso a paso.
- **Guía para practicantes** — cómo modificar o ampliar el sistema sin dañar los datos.
- **Protección de datos** — reglas para cuidar la información.
