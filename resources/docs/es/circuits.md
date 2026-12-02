# Circuitos de Tramitación, Firma Electrónica y Sede de Cotejo (CSV / QR)

**sientia.MTX** incorpora un motor completo de gobernanza colegiada y tramitación electrónica administrativa, diseñado para dotar a las propuestas, documentos y decisiones de plena validez jurídica e institucional con arreglo a la **Ley 39/2015 del Procedimiento Administrativo Común** y el **Reglamento eIDAS (UE 910/2014)**.

---

## 🏛️ 1. Concepto y Arquitectura de Circuitos

Un **Circuito de Tramitación** es un flujo secuencial o estructurado de validación, informe y resolución oficial aplicable a cualquier elemento del sistema (**Actividades**, documentos, expedientes o propuestas).

```
   [Actividad / Documento / Expediente]
                     │
                     ▼
       Etapa 1: Visto Bueno Inicial ───────► Conformidad CSV / Firma
                     │
                     ▼
       Etapa 2: Justificación Técnica ─────► Memoria y Acreditación
                     │
                     ▼
       Etapa 3: Aprobación Definitiva ─────► Firma AutoFirma (PAdES) / Sello
                     │
                     ▼
       [Diligencia Consolidada PDF] ───────► CSV + QR + Publicación en Tablón
```

### Características Principales
- **Asignación Granular por Roles**: Las etapas pueden encomendarse a usuarios concretos, a coordinadores, al responsable del elemento o a roles institucionales (ej. Asesoría Jurídica, Intervención, Dirección).
- **Control de Decisiones**: Cada participante puede **Aprobar**, **Devolver para subsanación** (indicando a qué etapa regresar y observaciones detalladas) o **Denegar / Rechazar**.
- **Inmutabilidad y Auditoría**: Registro de IP, User-Agent, sello de tiempo ISO 8601, huella SHA-256 de las evidencias y comentarios registrados.
- **Bandeja de Pendientes**: Acceso centralizado desde `/teams/{team}/circuitos/pendientes` para gestionar todas las firmas y revisiones requeridas del usuario.
- **Diseñador de Plantillas**: Configuración de circuitos reutilizables con orden secuencial, títulos, descripciones y tipos de firma requerida por fase (`/teams/{team}/circuitos/plantillas`).
- **Inicio Automático / Manual**: Los circuitos pueden arrancarse manualmente desde la Actividad o Expediente o iniciarse automáticamente al crearse la tarea si se vinculó una plantilla por defecto.

---

## ✍️ 2. Modalidades de Firma y Acreditación

El sistema ofrece una arquitectura dual de firma adaptada a la naturaleza de cada trámite:

| Modalidad | Ámbito de Aplicación | Mecanismo Técnico | Validez |
|---|---|---|---|
| **Firma Electrónica AutoFirma (PAdES)** | Resoluciones, actos administrativos, aprobaciones formales definitivas | Certificado digital X.509 de empleado público o persona física mediante el cliente nativo AutoFirma | Firma electrónica reconocida / cualificada (Art. 10 Ley 39/2015) |
| **Conformidad Acreditada (CSV)** | Vistos buenos técnicos, revisiones internas, memorias justificativas | Sellado determinista con Código Seguro de Verificación (CSV), huella SHA-256 y trazabilidad de sesión segura | Validez interna acreditada y cotejable (Art. 27 Ley 39/2015) |
| **Firma Manual / Externa** | Contingencia si no se dispone de cliente local AutoFirma | Descarga de la diligencia previa, firma externa en visor PDF y subida del documento firmado | Preserva la firma PAdES del archivo aportado |

---

## 🔒 3. Generación y Sincronización de Diligencias Oficiales

Cada tramitación genera de forma dinámica un documento oficial consolidado en PDF con la diligencia de tramitación:

1. **Cabecera Institucional**: Con escudo, identificador del expediente, equipo/organismo emisor, fecha de inicio y **Código Seguro de Verificación (CSV)** en formato canónico (ej. `CSV-TRM-PEKW-000006-TASW`).
2. **Contenido Íntegro**: Memoria o propuesta original formateada en Markdown / HTML.
3. **Tabla de Itinerario**: Resumen tabular de todas las fases, roles intervinientes, estados (`Aprobado`, `En curso`, `Devuelto`) y estado de firma (`✓ Firmado`).
4. **Cajetines Oficiales de Firma con Código QR**:
   - Recuadros dedicados para cada etapa con código de colores verde institucional.
   - Datos del firmante, cargo, correo y sello de tiempo exacto.
   - **Huella Criptográfica SHA-256 completa** de 64 caracteres formateada en tipografía monoespaciada con protección contra desbordamiento.
   - **Código QR dinámico integrado** que enlaza directamente a la URL pública de verificación del documento.
5. **Sincronización Anticipada (`for_step`)**: Cuando un usuario accede al portal de AutoFirma, la diligencia se pre-sincroniza reflejando la etapa actual como aprobada, de manera que el PDF que viaja y sella AutoFirma coincide al 100% con el estado final del trámite.

### 📄 Firma Directa de Documentos Adjuntos (PDF, Google Drive y OnlyOffice)
Tanto en **Circuitos de Tramitación** como en **Acuerdos**, es posible elegir firmar directamente sobre uno o varios documentos adjuntos en lugar de generar un documento de texto:
- **Orígenes Soportados**: PDFs locales, documentos de **Google Drive** y archivos ofimáticos de **OnlyOffice** (`.docx`, `.xlsx`, `.pptx`, `.odt`, etc.), que se convierten automáticamente a PDF vía LibreOffice y se unifican ordenadamente cuando se seleccionan varios archivos.
- **Estampación CSV/QR sobre el PDF Original**: El sello de conformidad/CSV y el código QR de cotejo se estampan directamente sobre el PDF adjunto (mediante FPDI + Ghostscript para máxima compatibilidad con versiones PDF 1.5+), preservando el formato original.
- **Recibo Oficial de Firma (PDF)**: Cada firma genera o actualiza automáticamente un **Recibo Oficial de Firma** independiente con el historial de firmantes, marcas de tiempo, código CSV, QR y huella criptográfica SHA-256.
- **Protección de Documentos Firmados**: Los PDFs firmados y los recibos oficiales quedan bloqueados frente a edición posterior en OnlyOffice para garantizar su integridad jurídica.

---

## 🌐 4. Sede Electrónica de Verificación y Cotejo (Pública)

Cualquier ciudadano, organismo o auditor que reciba una diligencia impresa o electrónica de **sientia.MTX** puede verificar su autenticidad sin necesidad de disponer de cuenta en el sistema:

- **Ruta Pública**: `/verificar/{csv?}`
- **Lectura por QR**: Al escanear el código QR del cajetín desde cualquier smartphone o tableta, se abre inmediatamente el certificado de cotejo con los datos de la tramitación, los firmantes y los hashes.
- **Búsqueda Manual**: Permite introducir el código CSV para contrastar los datos.
- **Descarga de Copia Auténtica**: Acceso directo (`/verificar/{csv}/descargar`) a la copia electrónica auténtica custodiada en el repositorio oficial.

---

## 📢 5. Tablón Edictal Electrónico

Las tramitaciones concluidas pueden ser publicadas en el **Tablón Edictal Público** institucional:
- **Gestión Interna de Publicaciones**: Desde `/teams/{team}/circuitos/tablon`, los coordinadores pueden publicar o retirar edictos, configurar plazos y consultar métricas de visualización.
- **Asignación de Código Edictal Oficial**: Numeración correlativa oficial (ej. `EDICTO-2026-0001`).
- **Plazo de Exposición Pública**: Configuración de fecha de inicio de exposición y fecha de expiración automática.
- **Portal Público de Acceso Ciudadano (`/tablon/{team}`)**:
  - Consulta ciudadana sin necesidad de autenticación.
  - Buscador de edictos y filtros por año y estado de vigencia.
  - Ficha detallada del edicto (`/tablon/doc/{slug}`) con metadatos de tramitación.
  - Descarga pública de la diligencia oficial firmada con CSV (`/tablon/doc/{slug}/descargar` y `/tablon/doc/{slug}/pdf`) para plena transparencia ciudadana.

---

## 🧭 6. Gestión Operativa y Navegación

El módulo de circuitos se integra transversalmente en el entorno de trabajo:
- **Acceso desde el Menú de Equipo**: Pestaña *Circuitos* en la navegación principal con acceso a la lista general, pendientes, plantillas y tablón edictal.
- **Banner de Circuito Activo**: En la cabecera de las Actividades y Expedientes que cuenten con un circuito en curso, indicando el porcentaje de progreso, la etapa actual y acceso directo al portal de firma.
- **Widget Lateral y Stepper Visual**: Visualizador de etapas con código de colores (verde completado, violeta en curso, gris pendiente, rojo devuelto) y acceso a las evidencias y documentos adjuntos de cada fase.
