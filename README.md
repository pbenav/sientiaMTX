# 🚀 SientiaMTX (v1.1.0)

<p align="center">
  <img src="https://raw.githubusercontent.com/pbenav/cth-mobile/main/assets/icon/icon.png" width="150" alt="SientiaMTX Logo">
</p>

<p align="center">
  <strong>Inteligencia Colectiva y Productividad de Alto Rendimiento</strong><br>
  Una plataforma de gestión de tareas potenciada por IA y basada en la metodología de Eisenhower.
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GNU%20AGPLv3-blue.svg" alt="License"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Framework-Laravel%2011-red.svg" alt="Laravel"></a>
  <img src="https://img.shields.io/badge/status-Stable-emerald.svg" alt="Status">
  <img src="https://img.shields.io/badge/version-1.1.0--GA-violet.svg" alt="Version">
</p>

---

## 💡 El Concepto
SientiaMTX no es solo una herramienta de gestión; es un ecosistema diseñado para maximizar el **Flow** del equipo. Al combinar la **Matriz de Eisenhower** con un asistente de **Inteligencia Artificial (Ax.ia)**, el sistema no solo organiza tareas, sino que ayuda a entender el valor real de cada acción.

## ✨ Características Principales

### 🌟 Novedades Recientes (v1.3.x)
*   **Firma Directa de PDFs Adjuntos y Recibo Oficial**: En Circuitos y Acuerdos permite firmar directamente sobre PDFs locales, documentos de Google Drive o archivos OnlyOffice (convertidos vía LibreOffice y unificados), estampando el sello CSV/QR sobre el propio PDF y generando un Recibo Oficial de Firma con SHA-256.
*   **Selección Granular de Firmantes en Acuerdos**: Permite indicar qué usuarios asignados a un acuerdo deben firmarlo y cuáles quedan solo en seguimiento/información, protegiendo siempre las firmas ya emitidas.
*   **Edición Nativa de PDFs Locales en OnlyOffice**: Soporte para editar archivos `.pdf` locales directamente desde OnlyOffice, con bloqueo automático de PDFs firmados y recibos oficiales.
*   **Micrositios con Carpetas Temáticas, Drag & Drop y Ordenación Personalizada**: Organización en carpetas temáticas (icono y color), **arrastrar y soltar individual o en lote** hacia carpetas (incluyendo barra flotante de acciones masivas), **reordenación libre arrastrando** tanto micrositios como carpetas (`sort_order`), y directorio público (`/directorio`) con tarjetas amplias, **códigos QR grandes escaneables**, mapa lateral compacto (expandible/ocultable) y agrupación por carpeta, equipo o usuario.
*   **Editores a Pantalla Completa y Barra de Búsqueda en Código**: Modo sin distracciones reparado en CodeMirror, Markdown y textareas globales, y barra superior en editores HTML/CSS con búsqueda en vivo (`Ctrl+F`), botones Anterior/Siguiente, contador de coincidencias, auto-indentado y copia rápida.
*   **Persistencia de Borradores en Telegram y WhatsApp**: Los mensajes escritos sin enviar se conservan automáticamente al cerrar el widget o cambiar de página.
*   **Circuitos de Tramitación y Firma Digital**: Flujos colegiados de validación con doble vía: **AutoFirma (PAdES)** y **Conformidad Acreditada (CSV)** según Ley 39/2015 y eIDAS.
*   **Sede de Cotejo y Códigos QR**: Diligencias oficiales con Código Seguro de Verificación (CSV), huellas SHA-256 completas y QR directo para verificación pública ciudadana (`/verificar/{csv}`).
*   **Tablón Edictal Electrónico**: Publicación pública de resoluciones y acuerdos oficiales con control de vigencia y plazos.
*   **Recordatorios Masivos (Bulk Nudge)**: Notificación avanzada y simultánea a múltiples miembros con identificación granular `task_id:user_id`.
*   **Mapeo de Dominios (CNAME)**: Soporte completo para dominios personalizados eliminando problemas de XSRF y sesiones en iframes.
*   **Internacionalización Global**: Compatibilidad nativa con modo RTL (ej. Árabe/Darija) y traducción automática por IA de servicios.
*   **Campos Personalizados (Custom Fields)**: Definición de campos dinámicos multilingües en el flujo de reserva de citas previas.
*   **Gestión Centralizada CTH/MTX**: Gestión segura de secretos (S2S) y sincronización desatendida del historial (`mtx:sync-history --y`).
*   **Estabilidad PHP 8.4 y Livewire 3**: Optimización de carga, solución de relaciones en base de datos y recuperación de contraseña en Kiosk.
*   **Cumplimiento RGPD**: Ciclo de vida automatizado con cron diario para la limpieza de eventos históricos.
*   **Micrositios IA**: Flujo mejorado con renderizado directo de ficheros públicos y vista previa integrada de Google Drive.

### 🧠 IA Ax.ia (Gemini Integration)
*   **Voz a Texto**: Transcripción instantánea de notas de voz en notas de texto.
*   **Análisis Predictivo**: Desglose automático de tareas complejas en planes de acción.
*   **Payloads de IA**: Inyección directa de contenido generado por IA en el flujo de trabajo.

### 📊 Visualización Avanzada
*   **Matriz Eisenhower**: Cuadrantes dinámicos para priorización inmediata.
*   **Kanban Premium**: Gestión visual con animaciones fluidas y estados reactivos.
*   **Gantt Optimizado**: Roadmap temporal con etiquetas legibles sin interacción.
*   **Active Network**: Monitorización en tiempo real de la disponibilidad y carga del equipo.

### 💬 Comunicación Estructurada
*   **Foros Anidados**: Hilos de discusión con soporte para citas, menciones y previsualización Markdown.
*   **Notificaciones Inteligentes**: Integración total con Telegram para alertas Q1 y resúmenes matutinos.

### 📆 Citas Previas y Portales de Servicio
*   **Portales Públicos Integrados**: Páginas de reserva con URLs amigables, conectadas directamente al mapa organizativo.
*   **Gestión de Citas Granular**: Definición de servicios, horarios de trabajo, pausas, duración y bloqueos de agenda.
*   **Avisos y Confirmaciones**: Emisión de localizadores de cita (ej. `25C-B4A1`), notificaciones de estado y cancelación rápida.

### 🎮 Gamificación y Salud Laboral
*   **Skill Tree**: Evolución de habilidades reales (Dev, Ops, Support, etc.) basada en tareas completadas.
*   **Vital Energy**: Monitorización de la carga cognitiva para prevenir el burnout del equipo.
*   **Sentinel**: Sistema colaborativo para detectar y reportar caídas de servicios críticos.

## 🛠️ Instalación Rápida

```bash
# 1. Clonar y entrar
git clone https://github.com/pbenav/sientiaMTX.git && cd sientiaMTX

# 2. Dependencias
composer install --optimize-autoloader --no-dev
npm install && npm run build

# 3. Entorno
cp .env.example .env
php artisan key:generate

# 4. Base de datos
php artisan migrate --force
```

## 📚 Documentación Completa

Hemos preparado manuales detallados para cada perfil:

*   📖 [**Manual de Usuario (ES)**](resources/docs/es/user-manual.md) / [**User Manual (EN)**](resources/docs/en/user-manual.md)
*   🏛️ [**Circuitos y Firma Digital (ES)**](resources/docs/es/circuits.md)
*   🛡️ [**Manual de Administrador (ES)**](resources/docs/es/admin-manual.md) / [**Admin Manual (EN)**](resources/docs/en/admin-manual.md)
*   🚀 [**Guía de Instalación**](resources/docs/es/installation.md)
*   🤖 [**Configuración de Telegram**](resources/docs/es/telegram.md)

## 🛡️ Seguridad y Cumplimiento (ENS)
Este proyecto está alineado con las directrices del **Esquema Nacional de Seguridad (ENS)** de España (Real Decreto 311/2022) para niveles Medio/Alto, implementando:
*   **Autenticación Multifactor (MFA/2FA) Dual**: Soporte nativo para TOTP (Google Authenticator, Authy, etc.) y Correo Electrónico.
*   **Logs de Auditoría de Seguridad**: Registro unificado e inmutable de accesos y eventos críticos en la base de datos (`security_logs`).
*   **Encriptación en Reposo**: Cifrado automático AES-256-CBC de credenciales de integración de IA y tokens mediante el motor nativo de Laravel.
*   **Deep Privacy (Privacidad Profunda)**: Aislamiento jerárquico estricto donde los expedientes y tareas privadas son 100% invisibles para propietarios o administradores, a menos que sean explícitamente asignados, asegurando máxima confidencialidad en ejecución.
*   **Control de Roles y Cuotas**: Jerarquía de roles protegida y gestión estricta de cuotas de disco por equipo.
*   **Validación de Membresía**: Protección de acceso a adjuntos de tareas y endpoints de archivos para evitar fugas de información.

## ⚖️ Licencia
Distribuido bajo la licencia **GNU AGPL v3**. Consulta el archivo [LICENSE](LICENSE) para más detalles.

---
**Desarrollado con ❤️ por pbenav (2022-2026)**
