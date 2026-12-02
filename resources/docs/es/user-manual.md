# 📖 SientiaMTX — Manual de Usuario (v1.3.1)

SientiaMTX es un **ecosistema de productividad de alto rendimiento** que fusiona la metodología de la Matriz de Eisenhower con Inteligencia Artificial avanzada, gestión documental colaborativa y herramientas operativas de equipo.

---

## 🔐 1. Acceso y Perfil

### Inicio de Sesión
Accede con tu correo electrónico y contraseña. Si tu organización ha habilitado Google Workspace, puedes iniciar sesión o vincular tu cuenta con un solo clic para sincronizar calendarios y tareas.

### Configuración del Perfil
Desde el menú de usuario (esquina superior derecha) ➔ **Perfil**:
- **Datos Personales**: Nombre completo y correo electrónico de trabajo.
- **Zona Horaria e Idioma**: Soporte completo para Español e Inglés con cambio dinámico de interfaz y documentación.
- **Integraciones de IA**: Configura tu clave de API personal de Google Gemini para Ax.ia si tu equipo no utiliza una clave centralizada.

### 🛡️ Autenticación Multifactor (2FA / MFA)
SientiaMTX protege las cuentas de usuario mediante doble factor de autenticación compatible con el Esquema Nacional de Seguridad (ENS):
1. Ve a **Perfil ➔ Configuración de Seguridad**.
2. Activa el doble factor introduciendo tu contraseña actual.
3. Elige entre verificación por **Código de Correo** o **App Autenticadora (TOTP)** (Google Authenticator, Authy, etc.).

> [!NOTE]
> **Privacidad y Generación Local:** La generación del código QR para la activación del TOTP se procesa al 100% en local en tu propio navegador, sin enviar secretos a servidores externos ni APIs de terceros.

---

## 📋 2. La Matriz de Eisenhower

El corazón metodológico de SientiaMTX prioriza el impacto real sobre la urgencia artificial:

| Cuadrante | Clasificación | Acción Recomendada | Enfoque |
|---|---|---|---|
| **Q1 — Haz Ahora** | Urgente e Importante | Resolver inmediatamente | Crisis, fechas límite inminentes |
| **Q2 — Planifica** | No Urgente pero Importante | Asignar tiempo en agenda | Estrategia, innovación, prevención |
| **Q3 — Delega** | Urgente pero No Importante | Delegar o automatizar | Interrupciones, trámites secundarios |
| **Q4 — Elimina** | Ni Urgente ni Importante | Descartar o posponer | Distracciones, tareas de nulo valor |

> [!TIP]
> Los equipos de alto rendimiento concentran más del 65% de su tiempo en **Q2**. Un tablero desbordado de Q1 suele evidenciar falta de planificación anticipada.

---

## ⚡ 3. Actividades y Gestión Operativa

A partir de la versión v1.2.0, el trabajo se estructura a través del modelo unificado de **Actividades (Ítems)**:

1. **Tareas (`task`)**: Tareas ejecutables con subtareas anidadas, fechas límite y registro de finalización (`completed_at`).
2. **Documentos (`document`)**: Archivos ofimáticos editables en vivo mediante **OnlyOffice** e imágenes retocables con el editor gráfico **Filerobot**.
3. **Notas (`note`)**: Apuntes rápidos con formato Markdown y soporte de dictado por voz con transcripción por Ax.ia.
4. **Enlaces (`link`)**: Tarjetas de recursos web con extracción automática de OpenGraph (`og:title`, `og:image`).
5. **Acuerdos (`agreement`)**: Decisiones colegiadas con registro de justificación, alternativas, nivel de impacto, **selección individual de qué miembros asignados deben firmar** (diferenciando firmantes de usuarios solo para seguimiento) y firma digital sobre términos o directamente sobre PDFs adjuntos.
6. **Reuniones (`meeting`)**: Sesiones presenciales, salas instantáneas en **Sientia Meet (Jitsi)** o **Google Meet** con apertura automática de salas, agendas y actas de reunión.
7. **Recordatorios (`reminder`)**: Alarmas con cuenta atrás, interruptor de completado y avisos por Telegram, WhatsApp, Email y Push.

### 🗂️ 3.1. Biblioteca de Documentos y Gestor de Archivos por Carpetas
La **Biblioteca de Equipo** (`/teams/{team}/library`) ofrece un entorno unificado para clasificar y organizar todos los documentos ofimáticos e imágenes del equipo:
- **Organización Jerárquica**: Crea carpetas y subcarpetas ilimitadas con colores identificativos para estructurar departamentos, clientes o proyectos.
- **Vistas Personalizadas**: Conmuta con un clic entre **Vista Cuadrícula** (tarjetas visuales) y **Vista Lista** (tabla con detalles de autor, tamaño y fechas).
- **Navegación Ágil**: Utiliza las **migas de pan (*breadcrumbs*)** o el botón `.. (Subir un nivel)` para moverte velozmente por el árbol de directorios.
- **Arrastrar y Soltar (*Drag & Drop*)**: Arrastra archivos y carpetas a cualquier directorio visible o al botón de subir nivel para moverlos al instante.
- **Selección Múltiple y Acciones Masivas**: Marca varios elementos para realizar acciones en bloque. Al arrastrar un elemento marcado se desplaza **toda la selección agrupada**, y la barra flotante inferior te permite **mover o eliminar por lotes** en un solo paso.
- **Carpetas Públicas y Privadas (🔒)**: Controla la confidencialidad de tus carpetas. Las privadas solo son visibles para su creador y los coordinadores del equipo.
- **Herencia Automática de Privacidad**: Todo archivo o subcarpeta creado o movido al interior de una carpeta privada adquiere automáticamente visibilidad privada para garantizar la seguridad de la información.

> [!NOTE]
> Para conocer a fondo cada uno de los 7 tipos y sus especificaciones técnicas, consulta la [Guía de Actividades y Flujo de Trabajo](activities.md).

---

## ⏱️ 4. Control de Tiempo y Cronómetro

1. **Cronómetro en Vivo**: Inicia el registro de tiempo en cualquier tarea haciendo clic en el icono del cronómetro. El contador mide horas, minutos y segundos exactos.
2. **Barra Superior Fija**: Un banner persistente te recuerda en todo momento qué actividad tienes activa, permitiéndote pausar o reanudar el cronómetro desde cualquier página.
3. **Widget de Contabilidad de Esfuerzo**: En tu panel de control puedes auditar las horas dedicadas por actividad y miembro, respetando siempre la privacidad de tareas confidenciales.

---

## 📂 5. Expedientes y Privacidad Profunda

Los **Expedientes** agrupan actividades, tareas, documentos y citas bajo un código oficial único `EXP-YYYY-NNNN`.

- **Expedientes Públicos**: Abiertos a todos los integrantes del equipo.
- **Expedientes Privados (*Strict Deep Privacy*)**: Totalmente confidenciales. Solo el creador y los miembros o grupos explícitamente asignados pueden acceder a ellos. Los administradores o coordinadores no pueden verlos a menos que formen parte de la asignación.

> [!NOTE]
> Consulta la [Guía de Gestión de Expedientes](expedientes.md) para más detalles sobre cómo vincular casos y gestionar permisos.

---

## 💬 6. Comunicación: Chat, Videollamadas y Foros

### Sientia Chat y Videollamadas
- **Mensajería Instantánea**: Chat directo entre colaboradores integrado en la barra lateral con diseño *Glassmorphism*.
- **Avisos de Llamada Inmersivos**: Las llamadas entrantes despliegan una ventana interactiva a pantalla completa con aviso acústico y avatar del emisor.
- **Sobres Bouncing (Alpine.store)**: Los mensajes no leídos se señalan mediante iconos dinámicos sobre los avatares de la Red Activa.
- **Borrado Seguro**: Limpieza completa de historial entre dos usuarios con confirmación de seguridad.
- **Videollamada en Un Clic**:
  - **Sientia Meet**: Salas de videoconferencia instantáneas seguras sobre Jitsi sin límites de tiempo.
  - **Google Meet Rápido**: Detección y saneamiento inteligente de códigos y enlaces de reunión.

### Foros de Discusión Anidados
- **Hilos Temáticos**: Conversaciones organizadas por temas para evitar la pérdida de contexto.
- **Citas y Menciones**: Responde citando fragmentos y menciona a otros usuarios (`@usuario`) para notificarles al instante.
- **Previsualización en Vivo**: Renderizado en tiempo real de Markdown e imágenes antes de enviar.

---

## 📊 7. Vistas del Espacio de Trabajo

- **Matriz de Eisenhower**: Priorización táctica diaria de Tareas y Acuerdos.
- **Tablero Kanban**: Columnas dinámicas arrastrables (*Drag & Drop*) con cálculo automático de porcentaje de progreso.
- **Diagrama de Gantt (Roadmap)**: Cronograma interactivo. Las actividades sin fecha límite se muestran con un **degradado difuminado y borde discontinuo**; arrastra su extremo derecho para fijar una fecha límite al instante.
- **Red Activa (Active Network)**: Mapa y panel de presencia en tiempo real con estados de los colaboradores: 🟢 Activo, 🔴 En Labor, 🟡 Ausente.

---

## 🤖 8. Ax.ia: Tu Copiloto de IA (Gemini)

Ax.ia (potenciada por los modelos **Gemini 2.0 Flash** y **Gemini 1.5 Pro**) está presente en todo el sistema:

- **Desglose de Objetivos**: Pide a Ax.ia que analice un objetivo complejo y lo transforme en subtareas viables.
- **Voz a Texto**: Dicta notas de audio desde tu móvil u ordenador; Ax.ia las transcribirá con precisión en segundos.
- **Transferencia de Contenidos**: Inyecta los resultados del chat de Ax.ia directamente en la descripción de una tarea, como nota de equipo o como un nuevo capítulo dentro de un documento ofimático.

---

## 📆 9. Cita Previa y Atención al Público

- **Portal Público de Reservas**: Comparte tu enlace de agenda para que los ciudadanos o clientes elijan servicio, modalidad y franja horaria.
- **Localizador Único**: Cada reserva genera un localizador (ej. `25C-B4A1`) con el que el visitante puede consultar o cancelar su cita.
- **Botón "Atender Ahora"**: Desplaza la cita a la hora actual en el momento de la llegada e inicia el cronómetro de consulta.
- **Secretarías y Gestión Delegada**: Nombra a uno o varios miembros del equipo como secretarios para gestionar tu agenda, concertar citas y registrar atenciones en tu nombre, incluso si ellos no tienen citas públicas propias habilitadas.

---

## 📡 10. Sentinel: Monitorización Colaborativa

- **Pulso de Servicios**: Consulta el estado de las herramientas críticas de tu equipo (🟢 Operativo, 🟡 Degradado, 🔴 Caído).
- **Reportar Caídas**: Si una herramienta falla, repórtalo para alertar al resto del equipo.
- **Bono Centinela**: Gana puntos de experiencia (XP) y restaura Energía Vital ayudando a monitorizar el ecosistema técnico.

---

## 🏛️ 11. Circuitos de Tramitación, Firma Digital y Verificación CSV/QR

SientiaMTX incorpora un flujo oficial de gobernanza colegiada conforme a la **Ley 39/2015 del Procedimiento Administrativo Común** y el reglamento europeo **eIDAS**:

- **Iniciar Tramitación**: Desde cualquier Actividad o Expediente aprobado, pulsa en *Tramitar Circuito* para someter el documento a un itinerario formal de firmas y vistos buenos.
- **Doble Modalidad de Firma**:
  - **Firma Electrónica AutoFirma (PAdES)**: Permite firmar digitalmente con certificado de empleado público o persona física mediante la aplicación oficial AutoFirma.
  - **Conformidad Acreditada (CSV)**: Para etapas de revisión técnica o visto bueno, estampa una conformidad interna vinculada a la sesión y sellada con Código Seguro de Verificación y huella SHA-256.
- **Visor Dividido Redimensionable**: El portal de firma con AutoFirma ofrece un divisor ajustable con visor PDF interactivo a pantalla completa o doble columna para revisar el documento antes de firmar.
- **Diligencia Oficial Consolidada (PDF)**: Documento oficial generado automáticamente con el itinerario de fases, cajetines de firma institucionales en verde, huellas SHA-256 completas y **código QR dinámico** de cotejo.
- **Sede Electrónica de Verificación Pública (`/verificar/{csv}`)**: Cualquier ciudadano, auditor o administración puede escanear el código QR con su teléfono o introducir el CSV en el portal público para comprobar la autenticidad e integridad del documento y descargar la copia original custodiada.
- **Tablón Edictal Público (`/tablon/{team}`)**: Permite publicar acuerdos y resoluciones concluidas en el tablón web del organismo con asignación de código edictal oficial, control de plazos de exposición y descarga pública de la diligencia oficial firmada.
- **Bandeja de Firmas Pendientes (`/teams/{team}/circuitos/pendientes`)**: Panel específico para revisar y rubricar al instante todas las etapas asignadas al usuario sin tener que buscar cada actividad o expediente individualmente.
- **Plantillas de Circuito (`/teams/{team}/circuitos/plantillas`)**: Los coordinadores pueden diseñar circuitos predefinidos para estandarizar los trámites habituales de la organización.

---

### Widgets de Telegram y WhatsApp con Persistencia de Borradores
- **Borradores Automáticos**: Los mensajes escritos y aún no enviados (incluyendo citas de respuesta) se guardan automáticamente por usuario y equipo en el navegador. Si cierras la ventana del chat, pulsas `Esc` o navegas a otra pantalla para consultar un dato, tu texto sigue intacto al regresar y se muestra un indicador discreto en el botón flotante.

### Editores de Texto, Markdown y Código a Pantalla Completa
- **Modo Sin Distracciones Universal**: Todos los editores (áreas de texto, Markdown y editores de código HTML/CSS) disponen de un modo a pantalla completa real (`100vw × 100dvh`) con preservación de cursor/scroll y **buscador integrado** (`Ctrl+F`, navegación anterior/siguiente con `Shift+Enter` / `Enter` y contador de coincidencias).

---

## 🌐 12. Micrositios Públicos, Carpetas Temáticas y Directorio

SientiaMTX permite publicar portales web independientes (HTML/CSS + Tailwind) con geolocalización y código QR:
- **Carpetas Temáticas, Drag & Drop y Orden Personalizado**: Organiza tus micrositios por temática (ej. *Turismo*, *Eventos*, *Campañas*) con icono, color y descripción propios. Puedes crear carpetas desde el listado o directamente en línea al crear/editar un micrositio, **arrastrar y soltar micrositios de forma individual o por lotes seleccionados** sobre cualquier carpeta (o «Sin carpeta»), usar la **barra flotante de acciones masivas** (mover o eliminar en bloque), y **reordenar a capricho tanto micrositios como carpetas** arrastrando unos sobre otros (orden reflejado también en el directorio público).
- **Editor de Código CSS/HTML con Barra Superior**: Cada editor incorpora una barra superior integrada (visible tanto en vista normal como a pantalla completa `F11`) con **cuadro de búsqueda (`Ctrl+F`)**, botones **Anterior (`↑`) / Siguiente (`↓`)**, contador de coincidencias, opción **Aa** (mayúsculas/minúsculas), indicador `Ln, Col`, **Auto-indentar** y **Copiar**.
- **Directorio Público (`/directorio`)**:
  - **Tarjetas Amplias y QR Grande Escaneable**: Las tarjetas de micrositios ocupan el protagonismo principal (75 % del ancho) con códigos **QR de gran tamaño (`116×116 px`)** listos para escanear directamente y botón de ampliación/descarga.
  - **Mapa Compacto**: El mapa de geolocalización ocupa un panel lateral compacto (25 %) que puede ampliarse u ocultarse en un clic.
  - **Filtros y Agrupación Flexible**: Permite buscar y filtrar por carpeta temática o equipo, así como agrupar los resultados por **carpeta/temática**, **equipo** o **usuario/autor**.

---

**SientiaMTX: Elevando la productividad y la colaboración mediante la tecnología y el diseño.**
