# Bienes Patrimoniales — Tutorial de uso

**Inventario patrimonial del colegio**
I.E. Politécnico "Rafael Santiago Loayza Guevara" · Versión 1.3 · Diciembre de 2026

---

## 1. Cómo usar este tutorial

Este tutorial está pensado para la persona encargada del inventario. No necesita saber de computación. Explica, paso a paso, qué hace cada parte del sistema, cuándo usarla y qué hacer cuando algo sale distinto de lo esperado.

Los nombres de botones, menús y mensajes aparecen **en negrita** y tal como se ven en la pantalla.

Le recomendamos:

- Leer completo el capítulo 3 (**Lo básico**) antes de empezar.
- Usar los capítulos 4 al 13 como consulta cuando necesite una función.
- Ir directo al capítulo 14 (**Casos frecuentes**) cuando tenga un problema.
- Leer al menos una vez el capítulo 15 (**Advertencias importantes**).

En el texto encontrará dos tipos de avisos:

> **Atención:** algo que puede causar un error o una pérdida de información si no se tiene cuidado.

> **Consejo:** una forma más rápida o más segura de hacer las cosas.

### Índice

1. Cómo usar este tutorial
2. ¿Qué es Bienes Patrimoniales?
3. Lo básico
   - 3.1 Abrir y cerrar el sistema
   - 3.2 La portada y el menú
   - 3.3 El lector de código de barras
   - 3.4 Nada se borra: baja y reactivación
   - 3.5 Los códigos de cada bien
   - 3.6 Estados de conservación
   - 3.7 Los ambientes
   - 3.8 El historial de cada bien
4. Catálogo: buscar y filtrar bienes
5. Registrar y editar un bien
6. Dar de baja y reactivar un bien
7. Ambientes y alias
8. Importar bienes desde Excel
9. Exportar el inventario a Excel o PDF
10. Etiquetas con código de barras (Code 128)
11. Escáner: probar, consultar y lista acumulada
12. Toma de inventario (sesiones)
13. Guía del Escáner
14. Casos frecuentes: ¿Qué hago si...?
15. Advertencias importantes
16. Glosario

---

## 2. ¿Qué es Bienes Patrimoniales?

Es el sistema para llevar el **inventario de los bienes del colegio**: muebles, equipos, herramientas y todo lo que tiene código patrimonial. Con él usted sabe:

- Qué bienes tiene el colegio y en qué **ambiente** está cada uno.
- En qué **estado** se encuentra cada bien (nuevo, bueno, regular, malo, etc.).
- Cuáles se dieron de **baja**, con qué documento, en qué fecha y por qué motivo.
- Qué se **encontró**, qué **faltó** y qué estaba **fuera de lugar** en cada toma de inventario.

Datos importantes sobre cómo funciona:

- Está instalado **solo en una computadora con Windows**: la de la persona encargada del inventario.
- **No pide usuario ni contraseña.** Entra directo.
- **No necesita internet.**
- El inventario es **acumulativo**: no se separa por año escolar. Los bienes se van sumando con los años y todas las tomas de inventario quedan guardadas juntas, con su nombre y fecha.
- **No tiene relación con SIGI.** Son sistemas separados.

---

## 3. Lo básico

### 3.1 Abrir y cerrar el sistema

Al instalarlo, en el escritorio de Windows quedan dos iconos con forma de caja:

| Icono | Para qué sirve |
|---|---|
| **Bienes Patrimoniales** | Abre el sistema en el navegador (Chrome, Edge, etc.). Si estaba apagado, primero lo enciende. |
| **Bienes Patrimoniales - Apagar** | Apaga el sistema. Al terminar muestra el aviso "Bienes Patrimoniales se apagó." |

**Para abrir el sistema:**

1. Haga doble clic en el icono **Bienes Patrimoniales** del escritorio.
2. Se abre el navegador con una pantalla de carga breve (dice "Bienes Patrimoniales" y el nombre del colegio).
3. Luego aparece la portada. Ya puede trabajar.

**Otras formas de entrar:**

- El sistema **se enciende solo al prender la computadora**, sin mostrar ventanas. Por eso también puede abrir el navegador y escribir la dirección `http://127.0.0.1:8100` (o la dirección que indicó el instalador, si ese número estaba ocupado).
- Puede guardar esa dirección en **Favoritos** del navegador.

**Para cerrar:**

- Puede cerrar la pestaña o el navegador cuando quiera. El sistema sigue encendido en segundo plano y no se pierde nada.
- **No es necesario apagarlo antes de apagar la computadora.**
- Use el icono **Bienes Patrimoniales - Apagar** solo si quiere detenerlo por completo (por ejemplo, si se lo pide un técnico).

> **Consejo:** si no desea que el sistema se encienda solo al prender la computadora, un técnico puede quitar el acceso "Bienes Patrimoniales (encendido automatico)" de la carpeta de inicio de Windows. No es necesario hacerlo: no molesta ni consume casi nada.

> **Atención:** el sistema solo funciona en esa computadora. No se puede abrir desde otra computadora ni desde un celular por la red del colegio.

### 3.2 La portada y el menú

La **portada** (pantalla de inicio) muestra el título **Bienes Patrimoniales**, el botón **Nuevo bien** y tarjetas para entrar a cada parte:

| Tarjeta | Qué encontrará |
|---|---|
| **Catálogo** | La lista de todos los bienes. Muestra el número total de bienes. |
| **Escáner** | Probar el lector, consultar un bien leyendo su etiqueta y armar listas de lecturas. |
| **Inventario** | Las tomas de inventario (crear, escanear, cerrar, reportes). |
| **Ambientes** | Los lugares del colegio (aulas, talleres, almacenes, dirección…). Muestra cuántos hay. |
| **Etiquetas** | Imprimir etiquetas con código de barras. |
| **Importar Excel** | Cargar o actualizar bienes desde un archivo Excel. |
| **Guía Escáner** | Manual de configuración del lector de código de barras. |

A la izquierda está el **menú lateral** con las mismas opciones, bajo el título **Navegación**:

**Inicio** · **Catálogo** · **Escáner** · **Inventario** · **Ambientes** · **Etiquetas** · **Importar Excel** · **Guía Escáner**

- El botón **☰** (tres rayas), arriba a la izquierda, achica o agranda el menú. Cuando está achicado solo se ven los dibujitos; al pasar el mouse encima aparece el nombre.
- Al final del menú está el botón **Modo oscuro** (o **Modo claro**), que cambia los colores de la pantalla. Es solo para comodidad de la vista; no cambia ningún dato.
- Arriba de cada pantalla aparece la ruta donde está (por ejemplo, Bienes Patrimoniales y luego Catálogo). Puede hacer clic en ella para volver atrás. Muchas pantallas tienen además un enlace para regresar, junto al título.

Cuando una acción sale bien, aparece arriba un mensaje verde de confirmación (por ejemplo: "Bien '74089950-0001' registrado correctamente."). Si algo falla, aparece un mensaje en rojo explicando qué corregir.

### 3.3 El lector de código de barras

El colegio usa un lector (escáner o "pistola") de código de barras. Puede ir conectado por cable, por un receptor USB inalámbrico o por Bluetooth.

**Cómo funciona, en palabras simples:** el lector se comporta como un **teclado muy rápido**. Cuando usted aprieta el gatillo frente a una etiqueta, el lector "escribe" el código en la computadora y al final "presiona" la tecla **Enter** por usted. El sistema reconoce esa escritura rápida y la procesa.

Lo que esto significa en la práctica:

- **En casi todas las pantallas del sistema no necesita hacer clic en ninguna casilla antes de disparar.** Por ejemplo, en la portada o en el **Catálogo**, si dispara el lector sobre una etiqueta, se abre la ficha de ese bien.
- Si el cursor está dentro de una casilla para escribir (por ejemplo, el buscador), el lector escribirá el código ahí, como si usted lo hubiera tecleado.
- En las pantallas de **Escáner** y de **toma de inventario** hay una casilla especial para el código. Allí puede disparar el lector o **escribir el código a mano** y presionar el botón.
- Debajo de esa casilla aparece la opción **Volver solo a la casilla del código tras cada lectura**. Déjela marcada para disparar una lectura tras otra sin tocar el mouse. Desmárquela si necesita escribir en otro campo de la misma pantalla.
- Junto a la casilla hay un botón **Cámara**. Sirve para leer etiquetas con la cámara de la computadora, si tiene una.

El sistema reconoce el código de la etiqueta escrito de estas formas:

- Los **12 dígitos seguidos**, por ejemplo `740899500001` (es lo que trae la etiqueta).
- Con guion, por ejemplo `74089950-0001`, o incluso `74089950-1`.
- El **código Margesí** del bien, si lo tiene registrado.

> **Consejo:** si el lector está configurado en inglés y escribe un apóstrofe (') en vez del guion, el sistema lo corrige solo. Aun así, la **Guía Escáner** recomienda configurar el lector en idioma **España**.

> **Consejo:** use siempre el código completo de 12 dígitos. Si escribe solo los 8 dígitos del código patrimonial, el sistema puede abrir otro bien del mismo tipo, porque varios bienes comparten ese número.

### 3.4 Nada se borra: baja y reactivación

En este sistema **ningún bien se elimina**. Esto protege el inventario de errores y deja todo registrado.

- Cuando un bien ya no está en uso (se malogró, se perdió, fue robado, etc.), se le **da de baja**. Para eso se anotan tres datos juntos: el **documento de baja** (DOC baja, por ejemplo una resolución), la **fecha de baja** y el **motivo de baja**.
- El bien dado de baja **sigue en el catálogo**, marcado como baja. Puede verlo, filtrarlo y exportarlo.
- Si la baja fue un error, el bien se puede **reactivar**: vuelve a estar activo y se borran los tres datos de la baja. El historial guarda que estuvo de baja y que luego se reactivó.

Tampoco se borran los ambientes ni las tomas de inventario.

> **Atención:** como nada se borra, registre con cuidado. Si se equivoca, la solución siempre es **corregir** (editar o reactivar), no eliminar.

### 3.5 Los códigos de cada bien

Cada bien tiene varios códigos. Es importante no confundirlos:

| Código | Qué es | Ejemplo |
|---|---|---|
| **Código patrimonial** | 8 dígitos. Identifica el **tipo de bien** según el catálogo oficial. Varios bienes iguales comparten el mismo código patrimonial (por ejemplo, todas las sillas del mismo tipo). | `74089950` |
| **Correlativo** | 4 dígitos. Es el número que distingue a cada bien dentro de su tipo. Si escribe `1`, el sistema lo completa a `0001`. | `0001` |
| **Código de barras de la etiqueta** (código único) | Es el código patrimonial más el correlativo, **12 dígitos seguidos**. Es lo único que va en el código de barras de la etiqueta. Debajo de las barras se imprime con guion para leerlo fácil. | `740899500001` (en la etiqueta se lee `74089950-0001`) |
| **Código Margesí** | Código del inventario de la UGEL. Es **opcional** y no va en la etiqueta. Si lo pone, no puede repetirse en otro bien. | `UGEL-04-001250` |

Reglas que el sistema hace cumplir:

- No pueden existir **dos bienes con el mismo código patrimonial y el mismo correlativo**.
- Sí pueden existir muchos bienes con el mismo código patrimonial, siempre que tengan **distinto correlativo**.
- Un **código Margesí** no puede pertenecer a dos bienes.

### 3.6 Estados de conservación

El **estado** describe cómo está físicamente el bien. Se guarda con una sola letra:

| Letra | Significado | Cuándo usarla |
|---|---|---|
| **N** | Nuevo | El bien está nuevo o casi sin uso. |
| **B** | Bueno | Funciona bien y está en buenas condiciones. |
| **R** | Regular | Funciona, pero tiene desgaste o fallas menores. |
| **M** | Malo | No funciona bien o está muy deteriorado. |
| **X** | RAEE | Residuos de aparatos eléctricos y electrónicos (equipos electrónicos inservibles). |
| **Y** | Chatarra | El bien solo sirve como chatarra. |

> **Atención:** el **estado** y la **baja** son cosas distintas. Un bien puede estar en estado **B - Bueno** y estar dado de baja (por ejemplo, si fue robado o declarado excedente). Y un bien en estado **M - Malo** puede seguir activo si todavía no tiene resolución de baja. El sistema no da de baja nada automáticamente por su estado.

### 3.7 Los ambientes

Un **ambiente** es un lugar físico del colegio: aulas, laboratorios, Aula de Innovación, biblioteca, almacenes, patio, dirección, talleres, etc. **Cada bien está en un ambiente.** Se administran en el menú **Ambientes** (capítulo 7).

Cada ambiente puede tener **alias**: otros nombres con los que aparece escrito en los Excel (por ejemplo, "AIP 1" para "Aula de Innovación Pedagógica 1"). Los alias sirven para que, al importar un Excel, el sistema reconozca el ambiente aunque esté escrito de otra forma.

### 3.8 El historial de cada bien

Cada vez que un bien se crea, se edita, cambia de estado, cambia de ambiente, se da de baja, se reactiva o se actualiza por Excel, el sistema lo anota en su **historial**, con fecha y hora, sin pedirle nada. El historial **no se puede borrar ni modificar**.

Para verlo, en el **Catálogo** presione **Historial** en la fila del bien (capítulo 4). Las acciones aparecen con estos nombres: **Alta inicial**, **Edición de ficha**, **Cambio de estado**, **Traslado de ambiente**, **Dado de baja**, **Reactivación** y **Carga por Excel**.

---

## 4. Catálogo: buscar y filtrar bienes

### ¿Para qué sirve?

Es la lista completa de bienes del colegio, activos y dados de baja. Desde aquí se busca, se revisa la ficha y el historial, se edita, se da de baja, se reactiva, se imprimen etiquetas y se exporta.

### ¿Cuándo usarlo?

- Para encontrar un bien por su código, descripción, marca, serie, etc.
- Para ver cuántos bienes hay en un ambiente.
- Para revisar los bienes dados de baja y su motivo.
- Como punto de partida para editar, dar de baja o imprimir etiquetas.

### Qué hay en la pantalla

- Arriba, los botones **Escáner**, **Excel**, **PDF** y **Nuevo bien**.
- Tres recuadros con números: **Total**, **Activos** (sin resolución de baja) y **Bajas** (con resolución de baja).
- Los filtros:
  - **Buscar bien**: escriba parte del código patrimonial, correlativo, Margesí, descripción, marca, modelo, serie o documento de baja. Mientras escribe aparecen sugerencias.
  - **Ubicación (Ambiente)**: muestra solo los bienes de un ambiente. Se puede buscar el ambiente escribiendo su nombre o un alias.
  - **Estado**: N, B, R, M, X o Y.
  - **Condición**: **Todos**, **Solo activos** o **Dados de baja**.
  - Si elige **Dados de baja**, aparece **Motivo de baja (causal SBN)** para ver solo las bajas de un motivo.
- La tabla con las columnas **Patrimonial · Corr.**, **Margesí**, **Descripción / Detalle**, **Estado**, **F. Registro**, **Ubicación**, **Baja** y **Acciones**.
- Abajo, los botones para pasar de página (se muestran 20 bienes por página).

### Paso a paso: buscar un bien

1. En el menú, haga clic en **Catálogo**.
2. En **Buscar bien**, escriba lo que sepa del bien (por ejemplo "proyector" o "74089950").
3. Espere un momento: la lista se actualiza sola. También puede elegir una de las sugerencias.
4. Si quiere afinar, elija un **Ubicación (Ambiente)**, un **Estado** o una **Condición**.
5. Para quitar todos los filtros, presione **Limpiar filtros**.

### Paso a paso: ver la ficha y el historial

1. En la fila del bien, presione **Historial**.
2. Se abre una ventana con la ficha completa (los 14 datos del bien, cómo se ve su etiqueta) y, debajo, la tabla de historial con **Fecha y hora**, **Acción**, **Qué cambió** y **Observación**.
3. Desde esa ventana puede presionar **Etiqueta** para imprimir la etiqueta del bien, o **Abrir en página** para ver la ficha en pantalla completa.
4. Presione **Cerrar** para volver.

> **Consejo:** también puede abrir la ficha disparando el lector sobre la etiqueta del bien, estando en el **Catálogo** o en la portada, sin hacer clic en nada.

### Paso a paso: trabajar con varios bienes a la vez

1. Marque la casilla a la izquierda de cada bien que necesite. La casilla del encabezado marca toda la página.
2. Aparece una barra que dice cuántos bienes seleccionó, con los botones **Etiquetas (N)**, **Baja en lote** y **Desmarcar**.
3. Elija la acción que necesita (capítulos 6 y 10).

> **Atención:** si un bien no aparece, revise primero los filtros. Es muy común que quede elegido un ambiente, un estado o **Solo activos** de una búsqueda anterior. Presione **Limpiar filtros** y busque de nuevo.

> **Atención:** los bienes dados de baja **sí aparecen** en el catálogo cuando la condición está en **Todos**. Se ven al final de la lista y en la columna **Baja** muestran su documento, fecha y motivo. Si la condición está en **Solo activos**, no los verá.

---

## 5. Registrar y editar un bien

### ¿Para qué sirve?

Para agregar un bien nuevo al inventario o corregir los datos de uno que ya existe.

### ¿Cuándo usarlo?

- Llegó un bien nuevo al colegio y hay que registrarlo uno por uno.
- Al escanear una etiqueta, el sistema dice que el código **no está registrado**.
- Un bien tiene un dato equivocado (descripción, marca, serie, ambiente, estado, fecha, etc.).

> **Consejo:** si va a registrar muchos bienes a la vez, es más rápido usar **Importar Excel** (capítulo 8).

### El formulario del bien

El formulario tiene 14 datos, ordenados en cuatro bloques:

**1. Identificación del bien**

| Campo | Obligatorio | Nota |
|---|---|---|
| **1. Código patrimonial** | Sí | Exactamente 8 dígitos. Solo acepta números. |
| **2. Correlativo** | Sí | Hasta 4 dígitos. Si escribe `1`, se completa a `0001`. |
| **3. Código Margesí** | No | Asignado por la UGEL. Puede quedar vacío. |

Cuando completa los dos primeros, arriba a la derecha se muestra cómo quedará el código de la etiqueta (12 dígitos).

**2. Características físicas**

| Campo | Obligatorio |
|---|---|
| **4. Descripción** | Sí |
| **5. Marca**, **6. Modelo**, **7. Color**, **8. Serie** | No |

**3. Estado, fecha de registro y ubicación**

| Campo | Obligatorio | Nota |
|---|---|---|
| **9. Estado** | Sí | N, B, R, M, X o Y. Por defecto sale **B - Bueno**. |
| **10. Fecha de registro (DD/MM/AAAA)** | No | Fecha de ingreso al colegio. Por defecto sale la fecha de hoy. Se escribe como `15/03/2025`. |
| **11. Ubicación** | Sí | El ambiente donde está el bien. Puede buscarlo escribiendo. |

**4. Control de baja institucional (opcional en bloque)**

| Campo | Nota |
|---|---|
| **12. DOC baja** | Número de resolución u otro documento. |
| **13. Fecha de baja (DD/MM/AAAA)** | |
| **14. Motivo de baja** | Una de las 16 causales oficiales. |

Si el bien está activo, **deje los tres vacíos**. Para registrar una baja hay que completar **los tres juntos**.

### Paso a paso: registrar un bien nuevo

1. En la portada o en el **Catálogo**, presione **Nuevo bien**.
2. Se abre la ventana **Registrar bien patrimonial**.
3. Escriba el **Código patrimonial** y el **Correlativo**.
4. Al salir del campo **Correlativo**, el sistema revisa si ese código ya existe (vea "Si el bien ya existe", más abajo).
5. Complete la **Descripción** y los demás datos que tenga.
6. Revise el **Estado**, la **Fecha de registro** y elija la **Ubicación**. La ubicación viene llena con el primer ambiente de la lista: **cámbiela siempre** por el ambiente real del bien.
7. Deje vacío el bloque de baja (salvo que esté registrando un bien que ya viene dado de baja).
8. Presione **Registrar bien**.
9. Verá el mensaje "Bien '…' registrado correctamente."

**Si el bien ya existe:** aparece la ventana **Este bien ya se encuentra registrado**, que muestra la descripción, el estado y la ubicación del bien que ya tiene ese código. Puede:

- Presionar **Actualizar datos del bien**: el formulario cambia a modo edición con los datos del bien existente, para que corrija lo que haga falta.
- Presionar **Cancelar** y revisar si se equivocó al escribir el código.

### Paso a paso: registrar un bien desde un código escaneado

1. Estando en la portada o en el **Catálogo**, dispare el lector sobre la etiqueta.
2. Si el código no existe, aparece el aviso "Código '…' no registrado".
3. Presione **Registrar bien** (en la portada) o **Registrar con este código** (en el Catálogo).
4. El formulario se abre con el código patrimonial y el correlativo ya escritos a partir de lo leído.
5. Complete el resto y presione **Registrar bien**.

### Paso a paso: editar un bien

1. En el **Catálogo**, busque el bien.
2. En su fila, presione **Editar**.
3. Se abre la ventana **Editar bien · (código)**.
4. Corrija los datos necesarios.
5. Presione **Guardar cambios**.
6. Verá el mensaje "Bien '…' actualizado correctamente." El cambio queda en el historial.

> **Consejo:** para cambiar solo el **estado** o el **ambiente** de un bien que tiene en la mano, es más rápido usar **Escáner → Consulta / Edición Rápida** (capítulo 11).

> **Atención:** si corrige el **código patrimonial** o el **correlativo** de un bien, cambia también su código de barras. **La etiqueta que tenía pegada ya no servirá**: imprima y pegue una etiqueta nueva (botón **Etiqueta** en su fila).

> **Atención:** las fechas se escriben siempre como **DD/MM/AAAA** (día/mes/año), por ejemplo `05/08/2024`. Si escribe otra cosa, el sistema muestra "La fecha de registro no es válida. Use el formato DD/MM/AAAA."

### Mensajes de error frecuentes al guardar

| Mensaje | Qué significa | Qué hacer |
|---|---|---|
| "El código patrimonial debe ser un texto numérico exacto de 8 dígitos." | Le faltan o sobran números. | Revise que sean 8 dígitos. |
| "Ya existe un bien registrado con el código patrimonial … y correlativo …" | Ese par de códigos ya está en uso. | Revise el correlativo o busque el bien existente. |
| "El Código Margesí '…' ya pertenece a otro bien registrado." | Ese Margesí ya está en otro bien. | Busque el Margesí en el **Catálogo** para ver cuál es. |
| "La descripción del bien es obligatoria." | Falta la descripción. | Escriba la descripción. |
| "La ubicación es obligatoria (seleccione un ambiente del catálogo)." | Falta el ambiente. | Elija el ambiente. Si no existe, créelo en **Ambientes**. |
| "Control de bajas: DOC baja, Fecha de baja y Motivo de baja son obligatorios en bloque…" | Llenó solo uno o dos datos de baja. | Llene los tres o deje los tres vacíos. |

---

## 6. Dar de baja y reactivar un bien

### ¿Para qué sirve?

- **Dar de baja**: marcar que un bien ya no forma parte del patrimonio activo, con su documento, fecha y motivo. El bien no se elimina.
- **Reactivar**: deshacer una baja registrada por error.

### ¿Cuándo usarlo?

- Hay una resolución de baja (por obsolescencia, robo, pérdida, RAEE, chatarra, etc.).
- Se dio de baja un bien por equivocación y hay que corregirlo.

### Los 16 motivos de baja (causales SBN)

| Letra | Motivo |
|---|---|
| **E** | Estado de excedencia |
| **O** | Obsolescencia técnica |
| **M** | Mantenimiento o reparación onerosa |
| **R** | Reembolso |
| **C** | Reposición |
| **P** | Pérdida |
| **H** | Hurto |
| **B** | Robo |
| **X** | Residuos de Aparatos Eléctricos y Electrónicos - RAEE |
| **Y** | Estado de chatarra |
| **Z** | Siniestro |
| **D** | Destrucción accidental |
| **V** | Caso de semoviente |
| **F** | Saneamiento de bien faltante |
| **S** | Otra causal |
| **W** | Opinión favorable de baja otorgado por la SBN |

### Paso a paso: dar de baja un bien

1. En el **Catálogo**, busque el bien.
2. En su fila, presione **Baja**.
3. Se abre la ventana **Dar de baja · (código)**. Allí se recuerda que el estado físico del bien se conserva.
4. Complete:
   - **12. DOC baja** (por ejemplo `RD-0145-2026`).
   - **13. Fecha de baja (DD/MM/AAAA)**. Viene con la fecha de hoy; cámbiela si la resolución tiene otra fecha.
   - **14. Motivo de baja**.
5. Presione **Continuar con baja**.
6. Aparece la ventana **¿Confirmar baja patrimonial del bien?** con el resumen. Revíselo.
7. Presione **Sí, confirmar baja** (o **Volver** para corregir).
8. Verá el mensaje "Bien '…' dado de baja correctamente."

> **Atención:** el **Motivo de baja** viene elegido de antemano en **O - Obsolescencia técnica**. **Cámbielo siempre al motivo correcto** de la resolución antes de confirmar.

También puede dar de baja:

- Desde **Escáner → Consulta / Edición Rápida**, con el botón **Dar de baja**, después de leer la etiqueta.
- Desde la ventana **Editar** del bien, llenando los tres campos del bloque 4. En ese caso aparece la confirmación **¿Confirmar registro de baja patrimonial?** con el botón **Sí, registrar baja**.

### Paso a paso: dar de baja varios bienes con la misma resolución (baja en lote)

1. En el **Catálogo**, marque las casillas de los bienes (puede cambiar de página y seguir marcando).
2. En la barra de selección, presione **Baja en lote**.
3. Se abre la ventana **Baja en lote (N bienes)**, que muestra los códigos elegidos.
4. Complete **DOC baja**, **Fecha de baja** y **Motivo de baja**.
5. Presione **Continuar con baja de N bienes**.
6. Confirme con **Sí, confirmar baja**.
7. Verá el mensaje "Baja en lote aplicada a N bien(es) patrimonial(es)."

> **Consejo:** también puede armar la baja en lote **escaneando** los bienes en **Escáner → Lista Acumulada** (capítulo 11).

> **Atención:** antes de confirmar una baja en lote, revise la lista de códigos de la ventana. Todos los bienes de la lista recibirán la misma resolución, fecha y motivo. Si en la lista hay un bien que ya estaba de baja, sus datos de baja se reemplazan por los nuevos.

### Paso a paso: reactivar un bien

1. En el **Catálogo**, cambie **Condición** a **Dados de baja** (o a **Todos**) y busque el bien.
2. En su fila, presione **Reactivar**.
3. Se abre la ventana **Reactivar bien · (código)**.
4. Revise el **Estado del bien** y la **Ubicación** (puede cambiarlos si hace falta).
5. Si quiere, escriba una **Nota opcional** (por ejemplo, "rectificación de baja").
6. Presione **Confirmar reactivación**.
7. Verá el mensaje "Bien '…' reactivado como activo." Los tres datos de baja quedan vacíos y el historial guarda todo lo ocurrido.

> **Atención:** en la ventana **Editar** de un bien dado de baja hay un botón **Limpiar bloque de baja**. Si lo usa y guarda, el bien también vuelve a quedar activo. Para que quede claro en el historial, es mejor usar el botón **Reactivar**.

---

## 7. Ambientes y alias

### ¿Para qué sirve?

Para tener la lista oficial de lugares del colegio, con su nombre completo, y los nombres equivalentes (alias) que aparecen en los Excel.

### ¿Cuándo usarlo?

- Se creó un ambiente nuevo en el colegio.
- Un ambiente cambió de nombre.
- En los Excel un ambiente aparece abreviado o escrito de otra forma (por ejemplo "AIP", "Sala de Cómputo 1").

### Qué hay en la pantalla

- El buscador **Buscar ambiente** (busca por nombre y por alias).
- La tabla con **Ambiente** (y debajo, sus alias), **Bienes asignados** (cuántos activos y cuántos en baja), **Vigencia** (**Activo** o **Inactivo**) y **Acciones**.

### Paso a paso: crear un ambiente

1. En el menú, haga clic en **Ambientes**.
2. Presione **Nuevo ambiente**.
3. En **Nombre completo del ambiente físico (sin abreviaturas)**, escriba el nombre completo (por ejemplo "Taller de Mecánica de Producción").
4. Si quiere agregar alias, haga clic en **Alias equivalentes reconocidos en importación Excel (opcional)** y escríbalos en **Alias separados por coma** (por ejemplo `AIP 1, Sala de Cómputo 1`).
5. Presione **Guardar ambiente**.
6. Verá el mensaje "Ambiente '…' registrado correctamente."

### Paso a paso: cambiar el nombre o los alias de un ambiente

1. En **Ambientes**, busque el ambiente y presione **Editar**.
2. Cambie el nombre o los alias.
3. Presione **Guardar ambiente**.

Al cambiar el nombre:

- **Todos los bienes de ese ambiente muestran el nombre nuevo** automáticamente. No hay que editarlos uno por uno.
- **El nombre anterior queda guardado como alias**, para que los Excel antiguos lo sigan reconociendo.

### Qué hacen los alias y qué no hacen

- **Sí:** al importar un Excel, si una fila dice un nombre que está en los alias de un ambiente, el bien se asigna a ese ambiente.
- **Sí:** al elegir un ambiente en una lista, puede escribir un alias para encontrarlo.
- **No:** agregar un alias **no mueve** bienes que ya están en otro ambiente. No existe un botón para "unir" dos ambientes.

> **Atención:** dos ambientes no pueden tener el mismo nombre. Si el sistema no le deja guardar, es probable que ya exista un ambiente con ese nombre: búsquelo.

> **Atención:** los ambientes **no se pueden eliminar ni desactivar**. Si alguno quedó como **Inactivo** desde una versión anterior, aparece el botón **Activar**; al usarlo, el sistema pregunta **¿Volver a activar «…»?** y, con **Sí, activar**, vuelve a aparecer en las listas.

> **Consejo:** antes de crear un ambiente, búsquelo. Muchas veces ya existe con otro nombre. En ese caso, en vez de crear uno nuevo, agréguele el nombre que usted buscaba como alias.

---

## 8. Importar bienes desde Excel

### ¿Para qué sirve?

Para cargar muchos bienes de una sola vez, o para **actualizar** los datos de bienes que ya existen, a partir de un archivo Excel. Antes de guardar nada, el sistema muestra una **vista previa** para que usted revise.

### ¿Cuándo usarlo?

- La primera vez, para cargar todo el inventario (el sistema empieza vacío).
- Cuando llegan muchos bienes nuevos.
- Cuando corrigió muchos datos en un Excel y quiere pasarlos al sistema.
- Cuando quiere actualizar el inventario con un Excel exportado desde el mismo sistema.

### Cómo debe ser el Excel

- Formato **.xlsx**, **.xls** o **.csv**, de hasta 10 MB.
- Las **14 columnas oficiales**, en este orden:

| N.° | Columna | Obligatoria | Cómo llenarla |
|---|---|---|---|
| 1 | Código patrimonial | Sí | 8 dígitos. |
| 2 | Correlativo | Sí | Hasta 4 dígitos (`1` se convierte en `0001`). |
| 3 | Código Margesí | No | Sin repetir. |
| 4 | Descripción | Sí | |
| 5 | Marca | No | |
| 6 | Modelo | No | |
| 7 | Color | No | |
| 8 | Serie | No | |
| 9 | Estado | Sí | Una letra: N, B, R, M, X o Y. También entiende palabras como "Bueno", "Regular" o "Malo". |
| 10 | Fecha de registro | No | DD/MM/AAAA. |
| 11 | Ubicación | Sí* | El nombre del ambiente. *Puede quedar vacía si elige una "Ubicación por defecto". |
| 12 | DOC baja | Solo si es baja | |
| 13 | Fecha de baja | Solo si es baja | DD/MM/AAAA. No se aceptan textos como "NO" o "REVISAR". |
| 14 | Motivo de baja | Solo si es baja | Una de las 16 letras de la tabla del capítulo 6. |

- El sistema busca solo la fila de títulos dentro de las primeras filas del archivo, así que puede haber un título arriba.

### Paso a paso: descargar la plantilla

1. En el menú, haga clic en **Importar Excel**.
2. Presione **Descargar plantilla 14 columnas .xlsx**.
3. Abra el archivo y llene una fila por cada bien.

> **Atención:** la plantilla trae **tres filas de ejemplo** (una computadora, una sierra circular y una silla). **Bórrelas antes de importar**; si no, se registrarán como bienes reales.

### Paso a paso: importar

1. En **Importar Excel**, en **Archivo Excel**, elija su archivo.
2. Si algunas filas no tienen ambiente, elija un **Ubicación por defecto (solo celdas vacías)**. Si lo deja en **Ninguna (exigir columna Ubicación)**, las filas sin ambiente saldrán con error.
3. Presione **Analizar y previsualizar**. Todavía no se guarda nada.
4. Revise los recuadros de resumen:
   - **Filas analizadas**: cuántas filas leyó.
   - **Nuevos**: bienes que se agregarán.
   - **Existentes a actualizar**: bienes que ya están en el sistema (se reconocen por código patrimonial + correlativo) y cuyos datos se reemplazarán.
   - **Con error / conflicto**: filas que no se pueden cargar.
5. Use los botones **Todos**, **Nuevos**, **Existentes a actualizar** y **Con error / conflicto** para revisar cada grupo. En la columna **Cambios o Errores**:
   - Para los existentes, verá cada cambio como "antes → después" (o "Sin diferencias").
   - Para los errores, verá el motivo exacto.
   - Si hay muchas filas, presione **Mostrar … más** al final de la tabla.
6. Si aparece el aviso de ubicaciones que **no existen todavía en Ambientes**, revíselas (vea "Resolver ubicaciones", más abajo).
7. Si hay filas con error, tiene dos caminos:
   - Corregir el Excel y volver al paso 1 (recomendado).
   - Marcar **Procesar únicamente las N fila(s) válidas y omitir las N con error/conflicto**.
8. Presione **Confirmar carga masiva (N)**.
9. Si hay bienes existentes por actualizar, aparece **¿Confirmar actualización de bienes existentes?**. Presione **Sí, actualizar catálogo** o **Revisar previsualización**.
10. Al terminar, el sistema lo lleva a la portada con el mensaje "Importación patrimonial completada: …" (cuántas altas, actualizaciones, ambientes nuevos y filas omitidas).
11. En la portada aparece además el aviso de bienes **listos para imprimir etiquetas**, con el botón **Imprimir etiquetas (N)** y **Ver en catálogo**.

### Resolver ubicaciones (ambientes que no existen)

Si el Excel trae nombres de ambientes que el sistema no conoce, aparece el aviso "N ubicación(es) del Excel no existen todavía en Ambientes" y el botón **Revisar ubicaciones (N)**. Si algún nombre se parece a un ambiente existente, la ventana se abre sola.

En la ventana **Emparejar ambientes detectados en el Excel**, para cada nombre:

1. Vea cuántos bienes lo usan ("presente en N bien(es)").
2. Elija una opción:
   - **Vincular a existente**: elija el ambiente correcto en **Ambiente oficial existente**. Deje marcada **Recordar este alias** para que la próxima vez se reconozca solo.
   - **Crear ambiente nuevo**: escriba el nombre completo en **Nombre completo del nuevo ambiente (sin abreviaturas)**.
3. Presione **Aplicar a todas las filas**. La vista previa se recalcula.
4. Si prefiere decidir luego, presione **Decidir después**.

> **Atención:** no es obligatorio emparejar. Al confirmar, los nombres que sigan sin vincular **se crean solos como ambientes nuevos**. Revíselos siempre: si "AIP" es en realidad el "Aula de Innovación", vincúlelo, o terminará con dos ambientes para el mismo lugar.

### Actualizar con un Excel exportado del sistema

Puede exportar el inventario a Excel (capítulo 9), corregir datos en ese archivo y volver a importarlo. Los bienes se reconocen por **código patrimonial + correlativo** y se actualizan.

> **Atención: al actualizar, el Excel manda.** Para cada bien existente, el sistema copia **lo que dice el Excel, incluso las celdas vacías**:
> - Si deja vacía la marca, el modelo, el color o la serie, ese dato **se borra** del bien.
> - Si un bien está **dado de baja** en el sistema y en el Excel sus tres columnas de baja están **vacías**, el bien **vuelve a quedar activo**.
> - Si cambia el ambiente en el Excel, el bien **se traslada**.
>
> Por eso, **lea siempre la columna "Cambios o Errores"** del grupo **Existentes a actualizar** antes de confirmar. Si ve cambios que no quería (por ejemplo "Condición de baja: … → Activo"), corrija el Excel.

> **Consejo:** para actualizar, exporte con **Bienes: Activos y de baja**. Así el archivo trae los datos de baja de cada bien y no se reactivará nada por accidente.

### Errores frecuentes en la vista previa

| Error | Qué hacer |
|---|---|
| "Código patrimonial inválido ('…'). Debe tener exactamente 8 dígitos numéricos." | Revise la celda. Si tiene menos de 8 dígitos, el sistema completa con ceros a la izquierda; si tiene más, o letras, corríjala. |
| "Correlativo inválido ('…'). Debe ser numérico de hasta 4 dígitos." | Deje solo números (máximo 4). |
| "Conflicto de duplicado en el Excel: Código patrimonial + Correlativo repetido en las filas …" | Dos filas del Excel tienen el mismo código. Deje solo una. El sistema marca todas las repetidas y no carga ninguna. |
| "Conflicto de duplicado en el Excel: Código Margesí '…' repetido en las filas …" | Corrija el Margesí repetido. |
| "El Código Margesí '…' ya pertenece a otro bien registrado (…)" | Ese Margesí ya está en otro bien del sistema. Revise cuál es el correcto. |
| "La Descripción del bien es obligatoria." | Llene la descripción. |
| "Estado inválido ('…'). Use una letra oficial: N, B, R, M, X o Y." | Corrija el estado. |
| "Fecha de registro inválida ('…'). Use formato DD/MM/AAAA." | Escriba la fecha como `15/03/2025`. |
| "La Ubicación es obligatoria." | Llene la columna Ubicación o elija una **Ubicación por defecto**. |
| "Baja incompleta: DOC baja, Fecha de baja y Motivo de baja deben llenarse los 3 juntos…" | Complete los tres o deje los tres vacíos. |
| "Motivo de baja inválido ('…'). Use una de las 16 letras oficiales SBN." | Use una letra de la tabla del capítulo 6. |
| "La vista previa expiró o no existe. Vuelva a analizar el archivo Excel." | Pasó mucho tiempo sin confirmar (aproximadamente dos horas sin usar el sistema) o analizó otros archivos después. Vuelva a presionar **Analizar y previsualizar**. |

> **Atención:** con archivos muy grandes, analizar y confirmar puede tardar varios minutos. **No cierre la pestaña ni presione el botón dos veces.** Espere a que aparezca el resultado.

---

## 9. Exportar el inventario a Excel o PDF

### ¿Para qué sirve?

Para obtener el inventario en un archivo: Excel para trabajar o guardar una copia, PDF para imprimir o enviar. Se exportan las 14 columnas oficiales.

### ¿Cuándo usarlo?

- Para presentar el inventario a la Dirección o a la UGEL.
- Para tener el inventario de un ambiente impreso.
- Para la lista de bienes dados de baja en un periodo.
- **Para guardar una copia de seguridad periódica** (vea el capítulo 15).

### Paso a paso

1. En el **Catálogo**, presione **Excel** o **PDF**.
2. Se abre la ventana **Exportar catálogo (14 columnas oficiales)**. Viene con la condición y el ambiente que tenía filtrados en la lista.
3. Elija:
   - **Bienes**: **Activos y de baja**, **Solo activos** o **Solo de baja**.
   - **Ambiente**: uno en particular o **Todos los ambientes**.
   - Si eligió **Solo de baja**: **Motivo de baja** (o **Todos los motivos**).
   - **Fecha (opcional)**: **De entrada** (fecha de registro) o **De baja**, con **Desde** y **Hasta**.
4. Presione **Descargar Excel** o **Descargar PDF**.
5. El archivo se descarga en la carpeta de descargas de la computadora, con un nombre que empieza por `inventario_bienes_` y la fecha y hora.

Arriba del archivo se indica el criterio, el ambiente, la fecha de generación y el total de registros.

> **Atención:** la exportación usa solo lo que elige en esa ventana (bienes, ambiente, motivo y fechas). **El texto del buscador y el filtro de estado del catálogo no se aplican** al archivo.

> **Consejo:** con muchos bienes (miles o decenas de miles), el archivo puede tardar en generarse, sobre todo el PDF. Espere sin volver a presionar el botón.

---

## 10. Etiquetas con código de barras (Code 128)

### ¿Para qué sirve?

Para imprimir las etiquetas adhesivas que se pegan en cada bien. Cada etiqueta lleva:

- La **descripción** del bien (en mayúsculas).
- El **código de barras** con los 12 dígitos.
- El código escrito debajo, con guion (por ejemplo `74089950-0001`).
- **Ubicación**, **Estado** y **Fecha Registro**.

El formato es único y fijo: hoja **A4 vertical**, **5 columnas × 10 filas = 50 etiquetas por hoja**, de 38.5 × 25.5 mm cada una. El texto nunca se corta: si la descripción es larga, se reparte en más líneas con letra más pequeña.

### ¿Cuándo usarlo?

- Después de registrar o importar bienes nuevos.
- Cuando una etiqueta se despegó, se borró o se dañó.
- Cuando cambió el código, la descripción o el ambiente de un bien y quiere que la etiqueta lo refleje.

### Formas rápidas de imprimir

- Una sola etiqueta: en el **Catálogo**, botón **Etiqueta** en la fila del bien.
- Varias: márquelas en el **Catálogo** y presione **Etiquetas (N)**.
- Después de importar: botón **Imprimir etiquetas (N)** en la portada.
- Desde el escáner: **Etiqueta** en la ficha leída, o **Etiquetas (N)** en la **Lista Acumulada**.

### Paso a paso: la pantalla de Etiquetas

1. En el menú, haga clic en **Etiquetas**.
2. Use los filtros para encontrar los bienes:
   - **Condición**: **Solo activos (sin baja)** (viene así por defecto), **Dados de baja** o **Todos**.
   - **Ubicación (Ambiente)**.
   - **Búsqueda rápida**: código, correlativo o descripción.
   - **Motivo de baja (causal SBN)**, si eligió **Dados de baja**.
   - **Filtrar por fecha de**: **Entrada (fecha de registro)** o **Baja (fecha de baja)**, con **Desde** y **Hasta**.
   - El botón **Cargados hoy** muestra los bienes que se registraron hoy en el sistema (muy útil después de una importación).
   - **Quitar fechas** y **Limpiar** borran los filtros.
3. Marque los bienes:
   - Uno por uno con su casilla.
   - Toda la página con la casilla del encabezado.
   - Todos los que cumplen los filtros con **Seleccionar todos (N)**. Luego puede desmarcar alguno.
   - **Deseleccionar todos** quita toda la selección.
4. Arriba verá "Resultados filtrados: … · Marcados para imprimir: …".
5. En **Copias por bien**, elija 1, 2, 3, 4 o 6 copias.
6. Presione **Vista previa (N)** para ver las hojas en pantalla, o **Generar PDF A4 (N)** para descargar el PDF directamente.

### Impresiones grandes: los bloques

Si va a imprimir **más de 200 etiquetas**, el sistema divide el trabajo en **bloques de hasta 200 etiquetas (4 hojas A4 por bloque)**. Aparece el aviso "Impresión dividida en N bloques…" y la lista **Bloque a descargar**.

1. Elija **Bloque 1 de N** y presione **Generar PDF A4 (Bloque 1/N)**.
2. Imprima ese PDF.
3. Vuelva, elija el **Bloque 2** y repita, hasta terminar.

> **Consejo:** anote qué bloque ya imprimió. Cada opción de la lista indica qué etiquetas trae (por ejemplo "etiquetas 201–400").

### La vista de impresión

En **Vista de Impresión (Formato fijo A4 · 5 × 10)** puede:

- Cambiar **Copias por bien**.
- Cambiar de bloque con **Cambiar de bloque**.
- Presionar **Descargar PDF A4 (5×10)** para obtener el PDF.
- Presionar **Imprimir navegador** para imprimir directo desde el navegador.

> **Consejo:** para que las etiquetas caigan justo en la hoja adhesiva, **imprima el PDF descargado** y, en la ventana de impresión, elija tamaño de papel **A4** y escala **100 %** o "tamaño real" (no "ajustar a la página"). Haga primero una prueba en una hoja de papel común y compárela con la hoja de etiquetas a contraluz.

> **Atención:** si cambia algún dato del bien (descripción, ambiente, estado), la etiqueta ya pegada **no se actualiza sola**: sigue mostrando los datos de cuando se imprimió. El código de barras sí sigue sirviendo, siempre que no haya cambiado el código patrimonial ni el correlativo.

---

## 11. Escáner: probar, consultar y lista acumulada

Al entrar a **Escáner** verá tres tarjetas: **Verificar Escáner (Probar)**, **Consulta / Edición Rápida** y **Lista Acumulada**. Arriba está el botón **Guía del Escáner**.

En las tres pantallas hay:

- Un recuadro que indica el estado del lector: **Escáner listo para disparo** (aún no ha leído nada) o **Escáner activo** con la **Última lectura** y su hora. Al lado, los botones **Guía QR** y **Probar escáner** / **Diagnóstico**.
- La casilla del código, con el aviso **Captura activa · Funciona con o sin clic en la caja (USB / Bluetooth HID y Cámara)**, el botón principal (**Probar lectura**, **Consultar** o **Acumular**, según la pantalla) y el botón **Cámara**.

### 11.1 Verificar Escáner (Probar)

**¿Para qué sirve?** Para comprobar que el lector está conectado y escribe bien los códigos.

**¿Cuándo usarlo?** Al empezar el día, después de cambiar pilas o cargar el lector, o cuando sospecha que no está leyendo.

**Paso a paso:**

1. Entre a **Escáner → Verificar Escáner (Probar)**.
2. En **Etiquetas Code 128 de prueba inmediata** hay etiquetas para probar: una de **Diagnóstico del escáner** y otras de **Bien del Catálogo**. Puede imprimirlas con **Imprimir prueba**.
3. Dispare el lector sobre una de ellas (en la pantalla o impresa) o sobre la etiqueta de un bien.
4. Si todo está bien, aparece **Escáner conectado y funcionando correctamente**, con el código recibido.
5. En la tabla **Disparos recibidos** verá cada lectura con su **Hora**, **Código leído**, **Velocidad**, **Terminador** y **Resultado** (**Diagnóstico OK**, la descripción del bien, o **Código externo no registrado**).
6. Si en **Terminador** ve **Enter**, el lector está configurado como se recomienda.
7. Presione **Ir a Consulta Rápida** para empezar a trabajar, o **Reiniciar** para limpiar la prueba.

### 11.2 Consulta / Edición Rápida

**¿Para qué sirve?** Para ver al instante la ficha de un bien leyendo su etiqueta, y cambiar su **estado** o su **ambiente** en segundos.

**¿Cuándo usarlo?**

- Está recorriendo un ambiente y quiere saber qué es un bien y dónde debería estar.
- Encontró un bien en mal estado y quiere actualizarlo.
- Trasladó un bien a otro ambiente.

**Paso a paso:**

1. Entre a **Escáner → Consulta / Edición Rápida**.
2. Dispare el lector sobre la etiqueta (o escriba el código y presione **Consultar**).
3. Aparece la ficha: código, Margesí, estado, descripción, marca, modelo, color, serie y fecha de registro. Si está de baja, lo indica.
4. Para cambiar datos, use:
   - **Estado**.
   - **Ubicación**.
   - **Nota opcional** (queda en el historial).
5. Presione **Guardar cambio rápido**. Aparece un mensaje verde confirmando que el bien se actualizó.
6. Desde la misma ficha puede usar **Etiqueta**, **Dar de baja** o, si está de baja, **Reactivar**.

Si el código leído no existe, aparece "Código '…' no registrado" con el botón **Registrar bien con código …**, que abre el formulario de registro con el código ya puesto.

### 11.3 Lista Acumulada y comparativo

**¿Para qué sirve?** Para ir escaneando muchos bienes seguidos y luego, con esa lista:

- Sacar un **comparativo** en Excel o PDF contra lo registrado en un ambiente.
- Imprimir las etiquetas de todos.
- Darles de baja en lote.

**¿Cuándo usarlo?** Para una revisión rápida de un ambiente sin abrir una toma de inventario formal, o para juntar los bienes que se van a dar de baja.

**Paso a paso:**

1. Entre a **Escáner → Lista Acumulada**.
2. En **Ambiente que está revisando**, elija el ambiente donde está (o deje **Ninguno (solo lista lo escaneado)**).
3. Dispare el lector sobre cada bien. Cada lectura se agrega a la tabla con su **Hora**, **Código leído**, **Descripción**, **Ubicación registrada**, **Estado** y **Resultado**.
4. El **Resultado** puede ser:
   - **En su lugar**: el bien está registrado en el ambiente elegido.
   - **Fuera de lugar**: el bien está registrado en otro ambiente.
   - **No registrado**: el código no existe en el catálogo.
   - **De baja, sigue aquí**: el bien está dado de baja pero sigue físicamente en el lugar.
5. Arriba verá los totales: **Escaneados**, **En su lugar**, **Fuera de lugar**, **No registrados** y **Dados de baja**.
6. Si leyó algo por error, presione **Quitar** en esa fila. Si lee dos veces el mismo bien, no se repite.
7. Cuando termine, use:
   - **Comparativo Excel** o **Comparativo PDF**: si eligió ambiente, el reporte agrega también los bienes de ese ambiente que **no** se escanearon (faltantes). Va ordenado así: faltantes, desubicados, no registrados, bienes de baja escaneados y, al final, los encontrados. Cada fila trae una **Observación** en lenguaje sencillo.
   - **Etiquetas (N)**: imprime las etiquetas de los bienes registrados de la lista.
   - **Baja en lote (N)**: da de baja todos los bienes registrados de la lista (capítulo 6).
   - **Vaciar lista**: borra la lista para empezar otra.

> **Atención:** la **Lista Acumulada se guarda solo mientras la pantalla esté abierta.** Si recarga la página, cambia de pantalla, cierra el navegador o se apaga la computadora, **la lista se pierde**. Descargue el comparativo antes de salir. Si necesita un recorrido largo que no se pierda, use una **toma de inventario** (capítulo 12): allí cada lectura se guarda al instante.

> **Atención:** sin ambiente elegido, el comparativo **solo lista lo escaneado**; no puede decir qué falta.

> **Atención:** **Baja en lote (N)** incluye **todos** los bienes registrados de la lista. Antes de usarlo, quite con **Quitar** los que no deban darse de baja.

---

## 12. Toma de inventario (sesiones)

### ¿Para qué sirve?

Es la verificación física formal del inventario. Usted abre una **toma de inventario** (también llamada sesión), recorre el lugar escaneando cada bien, y el sistema compara en vivo lo que encuentra con lo registrado. Al final la **cierra y congela** los resultados, y obtiene el acta en PDF o Excel.

### ¿Cuándo usarlo?

- En el inventario físico anual o semestral.
- Cuando la Dirección o la UGEL pide verificar un ambiente.
- Cuando cambia el responsable de un taller o aula y hay que entregar los bienes.

### Los cuatro resultados

| Resultado | Qué significa |
|---|---|
| **Encontrado** | El bien se escaneó y está registrado en el ambiente que se verifica. |
| **Faltante** | El bien está registrado en ese ambiente (y activo) pero **no se escaneó**. |
| **Desubicado** | El bien se escaneó aquí pero está registrado **en otro ambiente**. |
| **No registrado** | Se escaneó un código que **no existe** en el catálogo. |

Además, si se escanea un bien **dado de baja**, se reconoce (no sale como "no registrado") y se marca como **Dado de baja**, para que revise por qué sigue físicamente ahí.

### Toma por ambiente o toma general

- **Por ambiente**: elige un ambiente. Es la forma recomendada. Detecta encontrados, faltantes, desubicados y no registrados de ese lugar.
- **General**: **Inventario General (Toda la institución)**. Todo bien escaneado cuenta como **encontrado** (no hay desubicados) y los faltantes son **todos los bienes activos del colegio** que no se escanearon.

> **Consejo:** haga una toma **por cada ambiente**. Es más ordenado, detecta los bienes fuera de lugar y los reportes salen más cortos y claros.

### Paso a paso: iniciar una toma

1. En el menú, haga clic en **Inventario**.
2. Presione **Nueva toma de inventario**.
3. En la ventana **Iniciar toma de inventario**:
   - **Nombre descriptivo**: viene con "Verificación patrimonial" y la fecha de hoy. Cámbielo por algo claro, por ejemplo "Toma física anual — Taller de Electricidad".
   - **Alcance / Ambiente a verificar**: elija el ambiente o deje **Inventario General (Toda la institución)**.
   - **Observación inicial (opcional)**: por ejemplo, quién acompaña la verificación.
4. Presione **Iniciar y escanear**.
5. Verá el mensaje "Toma de inventario '…' iniciada. Puede comenzar a escanear etiquetas."

### Paso a paso: escanear

1. En la pantalla de la toma, dispare el lector sobre la etiqueta de cada bien del ambiente. También puede escribir el código en la casilla y presionar **Registrar lectura**.
2. Después de cada lectura aparece un mensaje, por ejemplo:
   - "Código '…': Encontrado en su ubicación."
   - "Código '…': Desubicado (pertenece a otro ambiente)."
   - "Código '…': Código no registrado en el catálogo."
3. Los recuadros **Encontrados**, **Faltantes** (pendientes por escanear), **Desubicados** y **No registrados** se actualizan en vivo.
4. Más abajo verá el **Desglose de estado de conservación en la sesión** (**Bueno**, **Regular**, **En baja**).
5. Use las pestañas **Todos**, **Encontrados**, **Faltantes**, **Desubicados** y **No registrados**, y la lista **Estado de conservación**, para ver solo lo que le interesa. La pestaña **Faltantes** es su lista de "lo que aún no he encontrado".
6. La tabla muestra **Resultado**, **Código leído / único**, **Descripción del bien**, **Ubicación esperada**, **Estado / Baja** y **Escaneado** (hora, o "No escaneado").
7. Si hay muchas filas, se muestran por partes: abajo aparece "Mostrando … de … registros" y el botón **Mostrar más**. Los totales y los reportes siempre incluyen todo.

> **Consejo:** espere a ver el mensaje de cada lectura antes de pasar al siguiente bien. Así está seguro de que cada código quedó registrado.

> **Consejo:** si escanea dos veces el mismo bien, no pasa nada: no se duplica, solo se actualiza la hora.

> **Consejo:** cada lectura **se guarda al momento**. Puede dejar la toma a medias, cerrar el navegador o apagar la computadora, y continuar otro día: en **Inventario**, la toma figura como **Abierta** y tiene el botón **Continuar escaneo**.

### Paso a paso: corregir mientras la toma está abierta

- **Bien desubicado que en realidad sí pertenece aquí**: corrija su ambiente (botón **Editar** en el **Catálogo**, o **Escáner → Consulta / Edición Rápida**) y **vuelva a escanearlo en la toma**. El resultado cambia a **Encontrado**.
- **Bien no registrado**: regístrelo (capítulo 5) y **vuelva a escanearlo en la toma**. La fila se actualiza con el resultado correcto.
- **Bien faltante que aparece después**: escanéelo cuando lo encuentre; deja de ser faltante.

### Paso a paso: cerrar y congelar la toma

1. Cuando haya terminado, presione **Cerrar y congelar sesión**.
2. Se abre **Cerrar sesión y congelar resultados**, que indica cuántos faltantes, encontrados, desubicados y no registrados quedarán registrados definitivamente.
3. Si quiere, escriba una **Observación de cierre (opcional)** (incidencias del recorrido).
4. Presione **Confirmar cierre definitivo** (o **Seguir escaneando** para volver).
5. Verá el mensaje "Sesión '…' cerrada y fotografía de inventario congelada. Los reportes PDF y Excel están listos para descarga."
6. Arriba de la toma aparecerá **Fotografía congelada el …** y ya no se podrá escanear.

> **Atención: cerrar una toma es definitivo.** No hay forma de reabrirla ni de borrarla. Si cerró antes de tiempo, abra una **nueva** toma para el mismo ambiente (capítulo 14).

> **Atención:** al cerrar, los faltantes se guardan con los datos que tenían en ese momento. Los cambios que haga después en los bienes **no modifican** una toma ya cerrada. Por eso se llama "fotografía congelada".

### Paso a paso: descargar los reportes

Puede descargar el reporte en cualquier momento, con la toma abierta o cerrada.

1. Dentro de la toma, presione **Reporte PDF** o **Reporte Excel**. (También desde la lista de **Inventario**, con los botones **PDF** y **Excel** de cada toma.)
2. En la ventana **Exportar reporte · …** (o **Descargar reporte · …**), elija:
   - **Filtrar por resultado**: **Todos**, **Solo Encontrados**, **Solo Faltantes**, **Solo Desubicados** o **Solo No registrados**.
   - **Estado de conservación**: **Todos**, N, B, R, M, X, Y o **Dados de baja**.
3. Presione **Descargar Excel** o **Descargar PDF**.

El reporte trae el ambiente, el filtro usado, un resumen con totales y la lista ordenada por prioridad (primero faltantes, luego desubicados, no registrados, bienes de baja escaneados y al final los encontrados). Cada fila tiene una **Observación**, por ejemplo: "No se escaneó. Debería estar en …" o "Bien DADO DE BAJA que sigue físicamente aquí. Revisar su retiro." En el Excel, las filas van coloreadas según el resultado.

### La lista de tomas

En **Inventario** verá todas las tomas, de todos los años, con:

- **Toma de inventario** (nombre y fecha de inicio).
- **Alcance / Ambiente**.
- **Resumen**: Encontrados, Faltantes, Desubicados y No registrados. En las tomas abiertas, los **Faltantes** aparecen con "—" porque se calculan al cerrar.
- **Estado**: **Abierta** o **Cerrada** (con fecha de cierre).
- Botones **Continuar escaneo** / **Ver detalle**, **PDF** y **Excel**.

Puede buscar con **Buscar toma o ambiente** y filtrar con **Estado** (**Abiertas y cerradas**, **Solo abiertas**, **Solo cerradas**). **Limpiar** quita los filtros.

---

## 13. Guía del Escáner

### ¿Para qué sirve?

Es el manual del lector de código de barras dentro del sistema. Trae los **códigos de configuración** que se escanean para cambiar ajustes del lector (conexión, Enter al final, idioma, sonido, reposo, memoria, restablecer de fábrica).

### ¿Cuándo usarlo?

- Cuando el lector dejó de conectarse.
- Cuando escribe mal los códigos (por ejemplo, símbolos raros en lugar del guion).
- Cuando quiere usar el lector lejos de la computadora.
- Cuando se cambió un ajuste por accidente.

### Qué contiene

Botones de arriba: **Probar escáner**, **Manual PDF A4** (descarga la guía) e **Imprimir guía**. Hay un buscador **Buscar ajuste o comando del escáner**.

Ajustes recomendados (marcados con dos asteriscos \*\* en la guía):

- **Modo USB HID** (o **ID de Bluetooth HID** si usa celular, tablet o laptop por Bluetooth).
- Terminador **Ingresa / Enter**.
- Idioma **España**.
- **Modo normal** (en vivo).

Las secciones son:

1. **Emparejamiento inalámbrico 2.4G y Conexión Bluetooth**: cómo volver a enlazar el lector con su receptor USB (escanear "Emparejamiento 2.4G", esperar el sonido "Di, Di, Di…", conectar el receptor; tarda menos de 30 segundos).
2. **Modo de comunicación y Carácter final (Terminador)**.
3. **Idioma del teclado**.
4. **Modo de lectura y Modos de memoria inalámbrica**: incluye el **Modo inventario** (guarda las lecturas en la memoria del lector sin enviarlas), **Modo sin pérdida de datos**, **Cargar datos guardados**, **Total de lecturas almacenadas** y **Borrar memoria interna**.
5. **Ajustes generales, Sonido, Reposo y Emergencia**: batería, sonido, tiempo de reposo y **Restablecimiento de fábrica**.

> **Consejo:** si escaneó por error un código de configuración y el lector dejó de funcionar como antes, escanee **Restablecimiento de fábrica** (sección 5) y vuelva a probar en **Escáner → Verificar Escáner (Probar)**.

> **Atención:** trabaje con el lector en **Modo normal (en vivo)**, como recomienda la guía. Si usa el **Modo inventario** (lecturas guardadas en el lector), después de **Cargar datos guardados** compare la cantidad que recibió el sistema con **Total de lecturas almacenadas**, y use **Borrar memoria interna** solo cuando esté seguro de que todo llegó.

---

## 14. Casos frecuentes: ¿Qué hago si...?

### 14.1 Un bien no aparece en la búsqueda del Catálogo

**Posibles causas:** quedó un filtro activo; el bien está de baja y el filtro dice **Solo activos**; está en otro ambiente; el código está mal escrito; o realmente no está registrado.

**Qué hacer:**

1. Presione **Limpiar filtros**.
2. Verifique que **Condición** esté en **Todos**.
3. Busque por una parte de la descripción (por ejemplo "silla") en vez del código.
4. Busque por la serie o la marca, si las conoce.
5. Si tiene la etiqueta a mano, dispare el lector sobre ella estando en el Catálogo: si existe, se abre su ficha; si no, el sistema le avisa que no está registrado.
6. Si definitivamente no existe, regístrelo (capítulo 5).

### 14.2 El escáner no lee nada

**Posibles causas:** lector apagado o sin batería, receptor USB desconectado, lector desemparejado o con un ajuste cambiado.

**Qué hacer:**

1. Verifique que el lector esté cargado y encendido, y que el receptor USB esté bien puesto.
2. Entre a **Escáner → Verificar Escáner (Probar)** y dispare sobre la etiqueta de **Diagnóstico del escáner**.
3. Si no aparece nada, abra la **Guía Escáner**, sección 1, y haga el **Emparejamiento 2.4G**.
4. Si sigue sin funcionar, escanee **Restablecimiento de fábrica** (sección 5) y vuelva a probar.
5. Para no detener su trabajo, mientras tanto puede **escribir el código a mano** en la casilla y presionar el botón.

### 14.3 El escáner lee, pero escribe mal el código

**Ejemplos:** aparecen apóstrofes o signos en lugar del guion, o letras cambiadas.

**Qué hacer:**

1. Pruebe en **Verificar Escáner (Probar)** y mire el **Código leído**.
2. El apóstrofe en lugar del guion el sistema lo corrige solo.
3. Si hay otros errores, en la **Guía Escáner**, sección 3 (**Idioma del teclado**), escanee **España**.
4. Si en **Terminador** no aparece **Enter**, configure el terminador en la sección 2.

### 14.4 El escáner lee un código que "no está registrado"

**Posibles causas:** el bien nunca se registró; la etiqueta es de otro sistema o de otra institución; la etiqueta está dañada y se leyó mal; o el bien se registró con otro código.

**Qué hacer:**

1. Mire el código leído y compárelo con el número impreso en la etiqueta.
2. Busque el bien en el **Catálogo** por su descripción o serie: puede que esté registrado con otro código. Si es así, corrija el código del bien o reimprima su etiqueta.
3. Si realmente no está registrado, use **Registrar con este código** (Catálogo), **Registrar bien** (portada) o **Registrar bien con código …** (Escáner).
4. Si está en una toma de inventario abierta, después de registrarlo vuelva a escanearlo en la toma.

### 14.5 Encontré un bien en otro ambiente (desubicado)

**Qué hacer:** primero decida dónde debe estar realmente.

- **Si el bien debe volver a su ambiente:** llévelo físicamente a su lugar. No cambie nada en el sistema.
- **Si el bien se trasladó de forma definitiva:** cambie su ambiente con **Escáner → Consulta / Edición Rápida** (elija la **Ubicación** y presione **Guardar cambio rápido**) o con **Editar** en el Catálogo. El historial registrará el **Traslado de ambiente**. Si está en una toma abierta, vuelva a escanearlo: pasará a **Encontrado**.
- Reimprima la etiqueta si quiere que muestre el ambiente nuevo.

### 14.6 Registré un bien con datos equivocados

**Qué hacer:**

1. Búsquelo en el **Catálogo** y presione **Editar**.
2. Corrija los datos y presione **Guardar cambios**.
3. Si corrigió el código patrimonial o el correlativo, **reimprima la etiqueta** (la anterior ya no sirve).
4. El historial guardará cómo estaba antes y cómo quedó.

Si el error vino de un Excel con muchos bienes, corrija el Excel y vuelva a importarlo: los bienes se actualizarán (revise antes la vista previa).

### 14.7 Registré un bien que no debía existir (por ejemplo, un duplicado con otro correlativo)

**Causa:** el sistema no borra bienes.

**Qué hacer:**

1. Si el registro equivocado se puede aprovechar para otro bien real, edítelo con los datos correctos.
2. Si no, dele de baja con el documento que corresponda según las normas del colegio (por ejemplo, un informe interno) y el motivo **S - Otra causal**, y deje constancia. Consulte con la Dirección cómo documentarlo.

### 14.8 Di de baja un bien por error

**Qué hacer:**

1. En el **Catálogo**, ponga **Condición: Dados de baja** y busque el bien.
2. Presione **Reactivar**.
3. Revise el estado y la ubicación, escriba en **Nota opcional** "Baja registrada por error" y presione **Confirmar reactivación**.

Si fue una baja en lote, repita esto con cada bien afectado (en **Motivo de baja (causal SBN)** puede filtrar por el motivo usado para encontrarlos rápido).

### 14.9 El sistema dice que el código ya existe (dos bienes con el mismo código)

**Causa:** no pueden existir dos bienes con el mismo código patrimonial y correlativo.

**Qué hacer:**

1. Lea la ventana **Este bien ya se encuentra registrado**: muestra el bien que ya tiene ese código.
2. Si es el mismo bien, presione **Actualizar datos del bien** y corrija lo que haga falta.
3. Si son dos bienes distintos, uno de los dos tiene el correlativo equivocado. Revise la documentación y registre el nuevo con su correlativo correcto.
4. Si las dos etiquetas físicas tienen el mismo código, reimprima la etiqueta del bien que corresponda después de corregir su correlativo.

### 14.10 El Excel de importación da errores

**Qué hacer:**

1. Presione el botón **Con error / conflicto** de la vista previa.
2. Lea el mensaje de cada fila en **Cambios o Errores** (la columna **Fila** indica el número de fila del Excel).
3. Corrija esas filas en el Excel (vea la tabla de errores del capítulo 8).
4. Vuelva a elegir el archivo y presione **Analizar y previsualizar**.
5. Solo si está seguro, puede marcar **Procesar únicamente las N fila(s) válidas…** y cargar las demás después.

### 14.11 Al importar, se crearon ambientes repetidos o con abreviaturas

**Causa:** los nombres del Excel no coincidían con ningún ambiente ni alias, y no se emparejaron antes de confirmar.

**Qué hacer:**

1. En **Ambientes**, identifique el ambiente correcto y agregue como alias la abreviatura (por ejemplo "AIP").
2. Los bienes que quedaron en el ambiente equivocado hay que pasarlos al correcto: edítelos, o corrija la columna Ubicación en un Excel exportado de esos bienes y vuelva a importarlo.
3. La próxima vez, use **Revisar ubicaciones** antes de confirmar.

### 14.12 Importé un Excel y se borraron datos o se reactivaron bienes de baja

**Causa:** al actualizar, el sistema copia lo que dice el Excel, incluidas las celdas vacías.

**Qué hacer:**

1. Abra el **Historial** de un bien afectado: verá cómo estaba antes del cambio (**Carga por Excel**).
2. Corrija los bienes: vuelva a darles de baja con sus datos, o complete los datos borrados.
3. Si son muchos, prepare un Excel con los datos correctos (incluidas las tres columnas de baja) y vuelva a importarlo, revisando la vista previa.

### 14.13 La etiqueta no se imprime bien (sale corrida, más grande o más chica)

**Causa habitual:** la impresora ajustó el tamaño de la página.

**Qué hacer:**

1. Descargue el PDF con **Generar PDF A4** o **Descargar PDF A4 (5×10)**.
2. Ábralo e imprímalo con papel **A4**, escala **100 %** o "tamaño real", sin "ajustar a la página".
3. Pruebe primero en papel común y compárelo con la hoja adhesiva.
4. Si una etiqueta salió mal, reimprima solo ese bien con el botón **Etiqueta** de su fila.

### 14.14 Necesito reimprimir la etiqueta de un solo bien

1. En el **Catálogo**, busque el bien y presione **Etiqueta**.
2. Presione **Descargar PDF A4 (5×10)** o **Imprimir navegador**.

> **Consejo:** la etiqueta saldrá en la primera posición de la hoja. Si usa hojas adhesivas ya empezadas, coloque la hoja de modo que esa posición esté libre, o guarde varias etiquetas pendientes para imprimirlas juntas.

### 14.15 Cerré una toma de inventario por error

**Causa:** el cierre es definitivo; no se puede reabrir ni borrar.

**Qué hacer:**

1. Descargue el reporte de la toma cerrada, por si le sirve.
2. Cree una **Nueva toma de inventario** para el mismo ambiente, con un nombre claro (por ejemplo "Taller de Electricidad — continuación").
3. Vuelva a escanear los bienes del ambiente (los ya escaneados también, para que la nueva toma quede completa).
4. Al cerrar la nueva, use la **Observación de cierre** para indicar que reemplaza a la anterior.

### 14.16 Creé una toma con el ambiente o nombre equivocado

**Qué hacer:** las tomas no se pueden borrar ni cambiar de ambiente. Deje esa toma como está o ciérrela escribiendo en la **Observación de cierre** "Creada por error, no considerar". Luego cree una nueva con el ambiente correcto.

### 14.17 La computadora se apagó (o se cerró el navegador) a mitad de una toma

**Qué pasa:** cada lectura de una toma de inventario **se guarda en el momento**. No se pierde lo escaneado.

**Qué hacer:**

1. Prenda la computadora y abra el sistema.
2. Entre a **Inventario**. La toma figura como **Abierta**.
3. Presione **Continuar escaneo** y siga desde donde se quedó.
4. Revise la pestaña **Faltantes** para ver lo que aún no escaneó.

> **Atención:** esto **no** aplica a la **Lista Acumulada** del Escáner, que se pierde al recargar o cerrar la página.

### 14.18 Un bien aparece como faltante pero sé que está

**Qué hacer:**

1. Si la toma sigue abierta, búsquelo y escanéelo. Si la etiqueta no se lee, escriba el código a mano y presione **Registrar lectura**.
2. Si al escanearlo sale como **No registrado**, quizá su etiqueta tiene un código distinto al registrado: revise el bien en el Catálogo.
3. Si la toma ya está cerrada, el resultado no se puede cambiar. Anótelo y, si hace falta, haga una nueva toma del ambiente.

### 14.19 Un bien faltante realmente no aparece

**Qué hacer:**

1. Revise la columna **Ubicación esperada** y búsquelo en ambientes cercanos (puede estar desubicado).
2. Pregunte a los responsables del ambiente.
3. Si se confirma la pérdida, siga el procedimiento administrativo del colegio. Cuando tenga la resolución, dé de baja el bien con el motivo que indique (por ejemplo **P - Pérdida**, **H - Hurto**, **B - Robo** o **F - Saneamiento de bien faltante**).

> **Atención:** no dé de baja un bien solo porque salió como faltante. La baja necesita un documento.

### 14.20 Escaneé un bien que está dado de baja y sigue en el ambiente

**Qué hacer:** el sistema lo marca como **Dado de baja** (en la Lista Acumulada: **De baja, sigue aquí**). Coordine su retiro físico. Si la baja fue un error, reactívelo (caso 14.8).

### 14.21 El reporte o la exportación con muchos bienes demora

**Causa:** con miles de bienes el archivo tarda en armarse, sobre todo el PDF.

**Qué hacer:**

1. Presione el botón **una sola vez** y espere. Puede tardar algunos minutos.
2. No cierre la pestaña mientras tanto.
3. Si solo necesita una parte, filtre por ambiente, por condición o por fechas: el archivo saldrá más rápido.
4. En la pantalla de una toma grande, use **Mostrar más** para ver más filas; los totales ya incluyen todo.

### 14.22 El sistema no abre

**Qué hacer, en orden:**

1. Espere un minuto después de prender la computadora y vuelva a hacer doble clic en **Bienes Patrimoniales**.
2. Haga doble clic en **Bienes Patrimoniales - Apagar**, espere el aviso "Bienes Patrimoniales se apagó." y vuelva a abrir con **Bienes Patrimoniales**.
3. Reinicie la computadora y pruebe de nuevo.
4. Si aparece un mensaje, anótelo tal cual. Los más comunes:
   - "Bienes Patrimoniales aun no esta instalado. Ejecute primero 'INSTALAR BIENES'." — el sistema no está instalado en esa carpeta.
   - "La base de datos no pudo encender. Detalle en runtime\pg.log" — la parte que guarda los datos no arrancó.
   - "El sistema no pudo encender (puerto …)." — otro programa está ocupando su lugar.
   - "No se pudieron aplicar los cambios de la base de datos…" — falló una actualización.
5. Llame al soporte técnico con el mensaje anotado. **No borre ni mueva la carpeta C:\BienesPatrimoniales**, ni vuelva a instalar encima.

### 14.23 Quiero cambiar de computadora o mudar los datos

**Lo que hay que saber:** todos los datos (bienes, ambientes, tomas e historial) están dentro de la carpeta `C:\BienesPatrimoniales` de la computadora actual. El sistema no tiene un botón para "mudar" los datos.

**Qué hacer:**

1. **Pida ayuda al soporte técnico** para trasladar la instalación completa. Así se conservan el historial y las tomas de inventario.
2. Antes de cualquier cambio, exporte el inventario completo a Excel desde el **Catálogo** (**Excel** → **Bienes: Activos y de baja** → **Descargar Excel**) y descargue los reportes de las tomas que necesite. Guárdelos en una USB o en Drive.
3. Como alternativa mínima: en la computadora nueva, instale el sistema y use **Importar Excel** con el archivo exportado. Se recuperan los bienes y los ambientes, pero **no** el historial ni las tomas de inventario.

> **Atención:** no desinstale ni borre nada de la computadora antigua hasta comprobar que en la nueva está todo.

### 14.24 Llegó una versión nueva del sistema: ¿cómo actualizo?

**Qué hacer:**

1. Descomprima el archivo nuevo `BienesPatrimoniales-Windows.zip` en **otra carpeta** (por ejemplo, en *Descargas*). **No** lo descomprima encima de `C:\BienesPatrimoniales`.
2. En esa carpeta nueva, haga doble clic en **ACTUALIZAR BIENES.bat**.
3. Se abre una ventana que pregunta "Carpeta donde esta instalado (Enter = C:\BienesPatrimoniales)". Presione **Enter** (si está instalado en otro lugar, escriba esa ruta).
4. El actualizador apaga el sistema y **guarda una copia de los datos tal como estaban** (en `runtime\pgdata-antes-de-actualizar`). Si no puede hacer la copia, se detiene y no cambia nada.
5. Reemplaza solo el programa. El inventario, la configuración y los archivos se conservan. La versión anterior queda en la carpeta `app-anterior`. También renueva los iconos del escritorio.
6. Al final pregunta "Abrir ahora? (S/N)". Escriba **S** y presione **Enter**.
7. Revise que sus bienes estén y que todo funcione.

> **Atención:** el actualizador guarda **una sola copia**, y la reemplaza en cada actualización. Si después de actualizar nota algún problema con los datos, **no actualice de nuevo**: llame al soporte técnico para volver a esa copia.

### 14.25 Escaneo en la portada o el Catálogo y no pasa nada

**Posibles causas:** hay una ventana abierta (por ejemplo, el formulario de un bien o la ventana de exportar), o el cursor está dentro de una casilla de texto.

**Qué hacer:** cierre la ventana abierta o haga clic en una zona vacía de la pantalla, y vuelva a disparar. Si el cursor estaba en el buscador, el código se escribió ahí y sirve como búsqueda.

### 14.26 Perdí la Lista Acumulada del Escáner

**Causa:** la lista vive solo en la pantalla abierta.

**Qué hacer:** no se puede recuperar. Vuelva a escanear. Para recorridos largos, use una **toma de inventario**, que guarda cada lectura.

---

## 15. Advertencias importantes

> **Atención: el sistema NO hace copias de seguridad.** Todos los datos están **solo en esta computadora**, dentro de `C:\BienesPatrimoniales`. **Si el disco se daña, se roban la computadora o se formatea, se pierden todos los datos** y no se pueden recuperar.

> **Atención: la única copia automática** es la que se hace **al actualizar** a una versión nueva con **ACTUALIZAR BIENES.bat**. Es una sola, está en la misma computadora y se reemplaza en cada actualización. **No es una copia de seguridad.**

> **Consejo: haga su propia copia con regularidad.** Por ejemplo, una vez al mes y siempre después de una importación grande o de cerrar tomas de inventario:
> 1. **Catálogo** → **Excel** → **Bienes: Activos y de baja** → **Todos los ambientes** → **Descargar Excel**.
> 2. Descargue los reportes (PDF o Excel) de las tomas de inventario cerradas.
> 3. Guarde los archivos en una USB o en el Drive del colegio, con la fecha en el nombre.
>
> Esa copia permite recuperar los bienes y ambientes, aunque no el historial.

> **Atención: no desinstale, no borre y no mueva la carpeta C:\BienesPatrimoniales.** Ahí están el programa **y todos los datos**. Tampoco borre las carpetas `runtime`, `app` ni `app-anterior` sin indicación de un técnico.

> **Atención: no vuelva a ejecutar "INSTALAR BIENES"** para "arreglar" algo. Para actualizar se usa **ACTUALIZAR BIENES.bat** desde la carpeta de la versión nueva.

> **Atención: cerrar una toma de inventario es definitivo.** No se puede reabrir ni borrar. Cierre solo cuando haya terminado de escanear.

> **Atención: nada se elimina.** Bienes, ambientes y tomas quedan para siempre. Los errores se corrigen editando, dando de baja o reactivando.

> **Atención: al importar un Excel que actualiza bienes existentes, las celdas vacías también se copian.** Revise siempre la vista previa y la columna **Cambios o Errores** antes de confirmar.

> **Atención: la Lista Acumulada del Escáner se pierde** al recargar, cambiar de pantalla o cerrar el navegador. Descargue el comparativo antes de salir.

> **Atención: si cambia el código de un bien, su etiqueta anterior deja de servir.** Reimprima la etiqueta.

> **Atención: el sistema es de una sola persona y una sola computadora.** No tiene usuarios ni contraseñas: cualquiera que use esa computadora puede modificar el inventario. Cuide quién tiene acceso a ella.

> **Atención: dar de baja requiere documento.** No dé de baja bienes solo porque salieron como faltantes en una toma.

---

## 16. Glosario

| Término | Significado |
|---|---|
| **Activo** | Bien que no tiene registrada una baja. |
| **Alias** | Otro nombre con el que se conoce un ambiente (por ejemplo "AIP"). Sirve para reconocerlo al importar un Excel. |
| **Ambiente** | Lugar físico del colegio donde está un bien: aula, taller, laboratorio, almacén, dirección, etc. |
| **Baja** | Registro de que un bien sale del patrimonio activo. Lleva tres datos juntos: DOC baja, fecha de baja y motivo de baja. El bien no se elimina. |
| **Baja en lote** | Dar de baja varios bienes a la vez con el mismo documento, fecha y motivo. |
| **Bien** | Cada objeto del inventario: mueble, equipo, herramienta, etc. |
| **Bloque (de etiquetas)** | Parte de una impresión grande, de hasta 200 etiquetas (4 hojas A4). |
| **Catálogo** | Lista completa de bienes del sistema. |
| **Causal SBN** | Motivo oficial de baja (16 letras). Ver la tabla del capítulo 6. |
| **Code 128** | Tipo de código de barras que usan las etiquetas. |
| **Código Margesí** | Código del inventario de la UGEL. Opcional, no se repite y no va en la etiqueta. |
| **Código patrimonial** | Número de 8 dígitos que identifica el tipo de bien. |
| **Código único / código de barras** | Código patrimonial + correlativo: 12 dígitos. Es lo que lleva el código de barras de la etiqueta. |
| **Comparativo** | Reporte en Excel o PDF que compara la Lista Acumulada del Escáner con lo registrado en un ambiente. |
| **Congelar (una toma)** | Cerrar una toma de inventario. Sus resultados quedan fijos para siempre. |
| **Correlativo** | Número de 4 dígitos que distingue a cada bien dentro de su código patrimonial. |
| **Desubicado** | Bien escaneado en un ambiente distinto al que tiene registrado. |
| **DOC baja** | Número del documento (por ejemplo, resolución) que autoriza la baja. |
| **Encontrado** | Bien escaneado en el ambiente donde está registrado. |
| **Estado (de conservación)** | Condición física del bien: N Nuevo, B Bueno, R Regular, M Malo, X RAEE, Y Chatarra. |
| **Etiqueta** | Adhesivo con el código de barras y los datos del bien. Se imprimen 50 por hoja A4. |
| **Faltante** | Bien activo registrado en el ambiente verificado que no se escaneó. |
| **Fecha de registro** | Fecha de ingreso del bien al colegio. |
| **Historial** | Registro automático de todos los cambios de un bien, con fecha y hora. No se puede borrar. |
| **Lector / escáner** | Aparato que lee el código de barras y lo "escribe" en la computadora, terminando con Enter. |
| **Lista Acumulada** | Lista de lecturas del Escáner para sacar un comparativo, etiquetas o una baja en lote. Se pierde al cerrar la pantalla. |
| **No registrado** | Código escaneado que no existe en el catálogo. |
| **Plantilla** | Archivo Excel con las 14 columnas oficiales, para preparar una importación. |
| **RAEE** | Residuos de aparatos eléctricos y electrónicos. |
| **Reactivar** | Deshacer una baja: el bien vuelve a estar activo. |
| **Toma de inventario (sesión)** | Verificación física de un ambiente o de todo el colegio, escaneando los bienes. Puede estar abierta o cerrada. |
| **Vista previa** | Revisión del Excel antes de importarlo. No guarda nada hasta que usted confirma. |
