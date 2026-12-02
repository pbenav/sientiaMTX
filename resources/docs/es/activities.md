# ⚡ Actividades y Flujo de Trabajo — SientiaMTX (v1.3.1)

En las primeras versiones de SientiaMTX, el trabajo giraba exclusivamente en torno a las "Tareas". A partir de la versión **v1.2.0**, SientiaMTX evoluciona hacia una **arquitectura universal de Actividades (Ítems)**. 

Una actividad no es simplemente un elemento por hacer: es un objeto polimórfico de trabajo colaborativo que modela con precisión cómo operan las organizaciones reales (documentación viva, toma de decisiones formalizada, reuniones integradas, recordatorios multicanal, enlaces compartidos y tareas operativas).

---

## 🧩 1. Los 7 Tipos de Actividades

Cada actividad en SientiaMTX pertenece a un tipo específico con su propia interfaz, ciclo de vida, metadatos y herramientas integradas:

```
                  ┌── Tarea (task)
                  ├── Documento (document)
                  ├── Nota (note)
Actividad (Item) ─┼── Enlace (link)
                  ├── Acuerdo / Decisión (agreement)
                  ├── Reunión (meeting)
                  └── Recordatorio (reminder)
```

---

### 1.1. Tarea (`task`)
El motor operativo clásico potenciado con Eisenhower.
- **Ciclo de vida**: `Pendiente` ➔ `En Progreso` ➔ `Completada` (o `Bloqueada`).
- **Priorización**: Clasificación obligatoria en Urgencia e Importancia para alimentar la Matriz de Eisenhower.
- **Subtareas**: Estructura jerárquica con subtareas anidadas e hilo de discusión dedicado.
- **Fechas**: Fecha de inicio, fecha límite (`due_date`) y registro automático del timestamp exacto de finalización (`completed_at`).
- **Seguimiento temporal**: Integración nativa con el cronómetro de tiempo real y registro de esfuerzo.

---

### 1.2. Documento (`document`)
Gestión documental colaborativa con capacidades ofimáticas completas dentro del navegador:
- **Suite Ofimática OnlyOffice (incl. PDF nativo)**: Edición colaborativa simultánea de archivos `.docx`, `.xlsx`, `.pptx` y **edición directa de archivos `.pdf` locales** alojados de forma segura en la infraestructura propia sin depender de nubes de terceros. Los PDFs ya firmados y los recibos oficiales de firma quedan automáticamente protegidos frente a edición.
- **Editor Gráfico Filerobot**: Editor de imágenes avanzado con herramientas de recorte, rotación, filtros de color, anotaciones y marcas de agua. Integra control de capas con alto `z-index` para evitar solapamientos con modales.
- **Capítulos y Estructura**: Posibilidad de añadir capítulos estructurados de texto con autoría individual y marcas de tiempo, o inyectar secciones completas redactadas por **Ax.ia**.
- **Control de Versiones y Estados**: `draft`, `review`, `approved`, `rejected` y `archived`.

#### 🗂️ Biblioteca de Documentos y Navegador de Archivos (File Browser)
A partir de la versión v1.3.0, la biblioteca del equipo (`/teams/{team}/library`) incorpora un navegador de archivos jerárquico de nivel empresarial:

* **Estructura en Carpetas y Subcarpetas**:
  * Organización multinivel sin límite de profundidad.
  * Paleta de **8 colores temáticos** (violeta, azul, esmeralda, ámbar, rosa, índigo, cian y gris) para diferenciar visualmente proyectos y áreas.
  * Modos de visualización conmutables en tiempo real: **Vista Cuadrícula (*Grid*)** con tarjetas visuales e indicadores de contenido, y **Vista Lista (*Table*)** con columnas de tamaño, creador, fecha de modificación y menú de acciones.
* **Navegación Jerárquica Fluida**:
  * **Migas de Pan (*Breadcrumbs*)**: Barra superior interactiva que muestra la ruta completa con iconos y candados de estado, permitiendo saltar a cualquier nivel superior o a la raíz con un solo clic.
  * **Acceso Directo `.. (Subir un nivel)`**: Permite regresar a la carpeta superior tanto haciendo clic como soltando elementos arrastrados.
* **Arrastrar y Soltar (*Drag & Drop*) Dinámico**:
  * Mueve cualquier documento o carpeta arrastrándolo y soltándolo sobre otra carpeta o sobre el botón de subir nivel.
  * **Arrastre Multielemento**: Si seleccionas varios documentos y/o carpetas, al arrastrar uno de ellos se transporta **la selección completa en bloque**, mostrando un *ghost* flotante con el número de elementos seleccionados.
* **Selección Múltiple y Barra Flotante de Acciones Masivas**:
  * Casillas de verificación (*checkboxes*) integradas en cada tarjeta y fila para selección individual o combinada.
  * **Barra de Acciones Flotante**: Al marcar uno o más elementos, emerge en la parte inferior una barra interactiva con contador y botones directos para:
    * **Mover en Bloque**: Despliega un modal con el árbol de carpetas del equipo para reubicar todos los elementos seleccionados en una sola transacción segura.
    * **Eliminar en Bloque**: Borrado masivo con confirmación preventiva.
  * **Menús Contextuales Adaptativos**: Los menús contextuales de tarjeta y fila detectan si el elemento forma parte de una selección múltiple para ofrecer la acción sobre todo el grupo.
* **Seguridad, Visibilidad y Herencia de Privacidad**:
  * **Carpetas Públicas**: Visibles y accesibles para todos los integrantes del equipo.
  * **Carpetas Privadas (🔒)**: Confidenciales, restringidas exclusivamente a su autor y a los coordinadores/managers del equipo. Se distinguen visualmente con un candado de seguridad en tarjetas, filas y migas de pan.
  * **Herencia Automática de Privacidad**: Cualquier documento o subcarpeta creado dentro de una carpeta privada, o movido hacia ella, adopta inmediatamente la visibilidad `private` para evitar la exposición involuntaria de información protegida.
  * **Protección contra Fuga de Metadatos (*Zero Leakage*)**: Los contadores de documentos y subcarpetas calculan únicamente los elementos que el usuario autenticado tiene permiso para consultar.

---

### 1.3. Nota (`note`)
Depósito de conocimiento, minutas rápidas e ideas:
- **Formato Rico**: Soporte nativo para Markdown estructurado y HTML seguro.
- **Notas Fijadas (`pinned`)**: Anclaje destacado en la parte superior del tablero o expediente para información crítica de referencia.
- **Notas de Voz con IA**: Grabación directa desde el micrófono con transcripción automática e instantánea al texto de la nota gracias al motor de voz de Ax.ia.

---

### 1.4. Enlace (`link`)
Repositorio inteligente de referencias y recursos web:
- **Metadatos Open Graph Automáticos**: Al introducir una URL externa, SientiaMTX consulta de forma asíncrona la página y extrae el título de la página (`og:title`), la descripción (`og:description`) y la imagen de cabecera (`og:image`), presentando una tarjeta visualmente atractiva.
- **Detección de Enlaces Rotos**: Monitorización de estado (`active`, `broken`, `archived`) para auditar la validez de los recursos compartidos.

---

### 1.5. Acuerdo y Decisión (`agreement`)
Registro formal de consensos, resoluciones de junta y directrices vinculantes para el equipo:
- **Campos Estructurados**:
  - **Motivo (`rationale`)**: Explicación de las razones técnicas o de negocio que motivaron el acuerdo.
  - **Alternativas consideradas**: Registro de opciones descartadas y pros/contras analizados.
  - **Nivel de Impacto**: Calificación de repercusión (`Bajo`, `Medio`, `Alto`).
- **Flujo de Decisión**: Estados `Propuesto` ➔ `Aprobado` ➔ `Rechazado` / `Pospuesto` / `Sustituido`.
- **Selección Granular de Firmantes Internos**: Permite especificar qué miembros de los asignados al acuerdo **deben firmarlo** y cuáles quedan asignados únicamente para **seguimiento/información** (sin requisito de firma). Puede configurarse al crear, editar o directamente desde la ficha del acuerdo mediante el panel **«Elegir firmantes»**, protegiendo siempre a quienes ya hayan estampado su firma.
- **Firma Directa de PDFs Adjuntos y Recibo Oficial**: Además de firmar sobre los términos redactados, permite firmar directamente sobre uno o varios archivos adjuntos (PDF local, Google Drive o documentos OnlyOffice convertidos automáticamente a PDF y unificados), estampando el sello CSV/QR sobre el propio documento y generando un **Recibo Oficial de Firma PDF** con huella SHA-256.

---

### 1.6. Reunión (`meeting`)
Convocatoria y seguimiento de sesiones presenciales o telemáticas:
- **Modalidades Flexibles**:
  - **Presencial**: Ubicación física, sala o sede.
  - **Sientia Meet (Jitsi Integrado) 🎥**: Salas de videoconferencia instantáneas seguras sin límite de tiempo, sin instalación previa ni creación de cuentas externas.
  - **Google Meet Inteligente 🌐**: Integración con Google Calendar y asistente de enlace inteligente que detecta URLs completas, enlaces acortados o códigos simples de 10 caracteres (`abc-defg-hij`) y los expande automáticamente.
- **Orden del Día y Actas**: Registro del temario previo (`agenda`), asistentes confirmados y acta de acuerdos (`minutes`).
- **Cierre Automatizado**: SientiaMTX ejecuta de forma programada el comando `php artisan app:autocomplete-meetings`, marcando como completadas las reuniones cuya fecha y duración hayan finalizado con un margen de cortesía.

---

### 1.7. Recordatorio (`reminder`)
Avisos temporales y llamadas a la acción con notificación multicanal:
- **Disparo Multicanal**: Envío a través de Correo Electrónico, Bot de Telegram, WhatsApp o Notificación Web Push.
- **Temporización Inteligente**: Alerta configurada para un número determinado de minutos antes del vencimiento (`notify_before_minutes`) o a una hora fija (`notify_at_hour`).
- **Contador en Vivo y Toggle Switch**: Muestra un reloj visual de cuenta atrás. Incluye un interruptor interactivo (*Toggle Switch*) que permite marcar el recordatorio como atendido en un clic, deteniendo el contador y desactivando los disparos pendientes.
- **Motor de Disparo CLI**: Procesado en segundo plano con `php artisan reminders:trigger`.

---

## 📊 2. Vistas Especializadas del Trabajo

SientiaMTX adapta la información según el objetivo operativo del usuario:

| Vista | ¿Qué muestra? | Propósito | Características Clave |
|---|---|---|---|
| **Matriz Eisenhower** | Tareas y Acuerdos | Priorización ejecutiva diaria | 4 cuadrantes (Q1: Haz ya, Q2: Planifica, Q3: Delega, Q4: Elimina). |
| **Tablero Kanban** | Tareas, Documentos y Acuerdos | Gestión de flujo y avance ágil | Columnas arrastrables (*Drag & Drop*), animaciones FLIP, cálculo automático de progreso (0% a 100%). |
| **Gantt (Roadmap)** | Todos los tipos de actividades | Cronograma y visión estratégica | Actividades con fecha límite fija en barras sólidas; actividades abiertas representadas con **degradado difuminado y borde discontinuo**. Permite arrastrar el extremo derecho para fijar plazos. |
| **Tabla de Actividades** | Todos los tipos | Búsqueda, filtrado y auditoría masiva | Filtros por tipo, estado, responsable, etiqueta o expediente asociado. |
| **Red Activa (Active Network)** | Estado en tiempo real del equipo | Presencia y coordinación | Indicadores de conexión: 🟢 Activo, 🔴 En Labor (trabajando en una tarea), 🟡 Inactivo/Ausente. |

---

## ⏱️ 3. Contabilidad de Esfuerzo y Control Horario

Para asegurar una medición veraz de la carga de trabajo y cumplir con las normativas laborales de registro de jornada, SientiaMTX incorpora un sistema integral de **Time Tracking**:

```
[Iniciar Cronómetro] ──▶ [Banner Flotante Superior] ──▶ [Detener Cronómetro]
         │                                                      │
         ▼                                                      ▼
 Registra TimeLog (tarea/actividad)                     Calcula minutos & segundos
         │                                                      │
         └─────────────────▶ Widget de Esfuerzo ◀───────────────┘
```

### Funcionalidades de Registro:
1. **Cronómetro en Tiempo Real**: Visualización de horas, minutos y segundos transcurridos directamente en la cabecera de la actividad y en la barra superior global.
2. **Banner Global de Actividad**: Mientras un cronómetro está en marcha, se despliega una barra fija que informa de la tarea en curso y permite pausarla o cambiar de actividad sin perder el contexto.
3. **Widget de Contabilidad de Esfuerzo**:
   - Muestra el tiempo invertido desglosado por usuario y por actividad.
   - **Respeto estricto a la privacidad**: Si una actividad es privada, solo los usuarios autorizados pueden ver el título y el desglose en el widget.
   - Ordenación dinámica por el registro de tiempo más reciente del usuario.
4. **Detección de Jornadas Anómalas (`timelogs:mark-anomalous`)**:
   - Algoritmo que detecta automáticamente olvidos de fichaje o cronómetros abiertos más allá del horario laboral previsto o con un límite estricto (*hard-cap*) de **10 horas**.
   - Calcula el parámetro `effectiveMinutes` para evitar sesgos en las métricas de rendimiento y genera alertas para su corrección por parte del coordinador.

---

## 🤖 4. Integración con Ax.ia (IA)

Ax.ia interactúa directamente con el ciclo de vida de las actividades:

1. **Auto-creación Asistida**: A partir de un texto libre o de una conversación con Ax.ia, la IA puede desglosar el objetivo en actividades estructuradas (asignando título, descripción, prioridad y tipo).
2. **Transferencia de Contenido Bidireccional**: Los resultados obtenidos en el chat de Ax.ia pueden ser inyectados con un clic como:
   - Resumen o descripción de la actividad.
   - Nota interna de equipo en el hilo de trabajo.
   - Nuevo capítulo en un documento (`DocumentActivity`).
   - Nueva publicación en el foro del equipo.

---

## 🏛️ 5. Circuitos de Tramitación y Firma Oficial en Actividades

A partir de la versión v1.2.0, cualquier actividad (especialmente **Acuerdos**, **Documentos** y **Tareas**) puede vincularse a un **Circuito de Tramitación Administrativa**:
- **Asociación en Creación y Edición**: Al crear o editar una actividad, es posible seleccionar una plantilla de circuito (`circuit_template_id`) y configurar si debe iniciarse automáticamente al guardarse (`auto_start_circuit`).
- **Banner de Estado del Circuito**: En la ficha detallada de la actividad, se muestra un banner prominente con el porcentaje de avance, la fase actual y un botón de acceso directo al portal de firma con AutoFirma o CSV.
- **Diligencia PDF Oficial con CSV y QR**: Tras completarse el circuito, la actividad incorpora la diligencia consolidada firmada con su Código Seguro de Verificación (CSV) y código QR para cotejo público.

---

## 🔐 6. Modelo de Seguridad, Visibilidad y Permisos

Para garantizar la soberanía de los datos y el orden organizativo, SientiaMTX implementa una política granular de autorización en [`ActivityPolicy`](app/Policies/ActivityPolicy.php).

### 6.1. Principio Fundamental: Lectura ≠ Escritura
* **Hacer una actividad `Pública` NO otorga permisos de edición a cualquiera**.
* La visibilidad pública (`visibility = 'public'`) significa **visibilidad de lectura** para todos los integrantes del equipo.
* Los miembros que solo tienen acceso de lectura pueden consultar el contenido, leer el historial y participar en las notas internas o adjuntos, pero **no pueden cambiar el estado ni alterar la ficha técnica** a menos que estén explícitamente asignados o tengan rol de gestión en el equipo.

---

### 6.2. ¿Quién puede VER una actividad? (`view`)
Un integrante del equipo puede consultar una actividad si:
1. **Es el creador / autor** de la actividad.
2. **Está asignado** directamente a ella (o su grupo de trabajo está asignado).
3. **Es pública (`public`)** dentro del equipo y no tiene asignados excluyentes.
4. **Es Manager del equipo** (Coordinador o Moderador): puede supervisar todas las actividades del equipo salvo las estrictamente privadas de otros usuarios.

> [!NOTE]
> **Privacidad Estricta en Tareas Asignadas**: Si una actividad tiene asignados específicos y no perteneces a ellos ni eres creador ni manager, el sistema protege la intimidad operativa del asignado y oculta la actividad para el resto de miembros.

---

### 6.3. ¿Quién puede MODIFICAR una actividad o CAMBIAR SU ESTADO? (`update` y `changeStatus`)
Pueden modificar los datos y cambiar el estado (ej. pasar de `draft` a `approved`, o de `pending` a `completed`) únicamente:
1. **El Creador** original de la actividad.
2. **Cualquier usuario Asignado directamente** a la actividad.
3. **Cualquier integrante de un Grupo Asignado** a la actividad (asignaciones colectivas).
4. **Los Coordinadores y Moderadores** (*Managers*) del equipo de trabajo.

Si un miembro con acceso de solo lectura intenta alterar el estado o los datos, el sistema bloquea la acción, manteniendo al usuario en la misma pantalla y mostrando un **toast informativo** que le recuerda que carece de permisos de modificación.

---

### 6.4. Matriz Resumen de Autorización

| Acción | Creador | Asignado / Grupo | Coordinador / Moderador | Miembro Lector (Público) |
|---|:---:|:---:|:---:|:---:|
| **Consultar contenido** (`view`) | ✅ | ✅ | ✅ | ✅ |
| **Añadir notas internas / comentarios** (`addNote`) | ✅ | ✅ | ✅ | ✅ |
| **Adjuntar archivos complementarios** (`attach`) | ✅ | ✅ | ✅ | ✅ |
| **Modificar título, descripción y campos** (`update`) | ✅ | ✅ | ✅ | ❌ *(Solo lectura)* |
| **Cambiar estado operativo** (`changeStatus`) | ✅ | ✅ | ✅ | ❌ *(Solo lectura)* |
| **Reasignar responsables** (`assign`) | ✅ | ❌ | ✅ | ❌ |
| **Archivar / Desarchivar** (`archive`) | ✅ | ❌ | ✅ | ❌ |
| **Eliminar / Restaurar** (`delete`, `restore`) | ✅ | ❌ | ✅ | ❌ |

---

### 6.5. Roles del Equipo y Dónde se Configuran

Los permisos se articulan a través de tres niveles configurables desde la interfaz:

1. **Roles del Equipo** (configurados en `/teams/{team}/members`):
   - **Coordinador (`coordinator`)**: Administrador del equipo. Posee control total sobre las actividades, configuración de flujos y miembros.
   - **Moderador (`moderator`)**: Rol de gestión operativa (*Manager*). Puede coordinar, editar y cambiar el estado de las actividades del equipo.
   - **Miembro (`user`)**: Usuario operativo estándar. Trabaja en las actividades creadas por él o asignadas a su persona o grupo. En las demás actividades públicas tiene acceso de consulta.
2. **Grupos de Trabajo** (configurados en `/teams/{team}/groups`):
   - Permiten crear áreas temáticas (ej. *Administración*, *Diseño*, *Asesoría Jurídica*). Asignar una actividad a un grupo habilita inmediatamente la edición y cambio de estado a todos los miembros de dicho grupo.
3. **Ficha de la Actividad** (durante la creación o edición):
   - **Selector de Visibilidad**: Determina si es `Pública` (auditable por todo el equipo) o `Privada` (restringida a creador, asignados y managers).
   - **Selector de Asignación**: Añade usuarios o grupos autorizados para ejecutar y certificar el estado de la actividad.


