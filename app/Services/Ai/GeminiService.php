<?php

namespace App\Services\Ai;

use App\Contracts\AiAssistantInterface;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService implements AiAssistantInterface
{
    protected ?User $user = null;
    protected \App\Models\Activity|\App\Models\Task|null $taskContext = null;
    protected \App\Models\ActivityAttachment|\App\Models\TaskAttachment|null $attachmentContext = null;
    protected ?\App\Models\ForumThread $threadContext = null;
    protected ?\App\Models\ForumMessage $messageContext = null;
    protected ?\Illuminate\Http\UploadedFile $directFile = null;
    protected ?string $cachedFileContent = null;
    protected ?string $cachedFileMime = null;
    protected ?string $cachedFileName = null;
    protected string $apiKey = '';
    protected string $targetModel = 'gemini-1.5-flash'; 
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1';
    protected array $userStats = [];
    protected $tasksContext = [];
    protected ?int $teamId = null;
    protected ?AiSearchService $searchService = null;
    protected array $messagesHistory = [];

    /** Lista de modelos conocidos y fiables de Google Gemini, en orden de preferencia */
    protected const FALLBACK_MODELS = [
        'gemini-2.0-flash',
        'gemini-1.5-flash',
        'gemini-2.0-flash-lite',
        'gemini-1.5-pro',
    ];

    public function __construct()
    {
        // By default, use the app config key if available
        $this->apiKey = config('services.gemini.key') ?? '';
        $this->searchService = new AiSearchService();
    }

    public function setTemporaryKey(string $key): self
    {
        $this->apiKey = $key;
        return $this;
    }

    public function clearWorkingModelCache(): self
    {
        if (!empty($this->apiKey)) {
            $cacheKey = 'ai_working_model_' . md5($this->apiKey);
            session()->forget($cacheKey);
            Log::info("Ax.ia: Limpiado caché de modelo funcional en sesión.");
        }
        return $this;
    }

    public function forUser(User $user, ?int $teamId = null): self
    {
        $this->user = $user;
        $this->teamId = $teamId;
        $this->taskContext = null; // Clear context on brand new session
        $this->attachmentContext = null;
        $this->threadContext = null;
        $this->messageContext = null;

        // 1. Obtener todas las preferencias del usuario ordenadas por relevancia
        $preferences = $user->aiPreferences()
            ->orderByRaw("CASE 
                WHEN team_id = ? THEN 0 
                WHEN team_id IS NULL THEN 1 
                ELSE 2 END", [$teamId])
            ->get();

        $keySource = "ARCHIVO .ENV / CONFIG (POR DEFECTO)";
        $modelSource = "ESTÁTICO (POR DEFECTO)";
        $this->targetModel = 'gemini-1.5-flash'; // Modelo por defecto

        // 2. Determinar el modelo más específico configurado
        if ($teamId) {
            $teamPref = $preferences->where('team_id', $teamId)->first();
            if ($teamPref && !empty($teamPref->ai_model)) {
                $this->targetModel = $teamPref->ai_model;
                $modelSource = "BASE DE DATOS (Equipo {$teamId})";
            }
        }

        if ($modelSource === "ESTÁTICO (POR DEFECTO)") {
            $globalPref = $preferences->where('team_id', null)->first();
            if ($globalPref && !empty($globalPref->ai_model)) {
                $this->targetModel = $globalPref->ai_model;
                $modelSource = "BASE DE DATOS (Global)";
            }
        }

        // 3. Determinar la Clave API más específica configurada
        if ($teamId) {
            $teamPref = $preferences->where('team_id', $teamId)->first();
            if ($teamPref && !empty($teamPref->api_key)) {
                $this->apiKey = (string) $teamPref->api_key;
                $keySource = "BASE DE DATOS (Preferencia ID: {$teamPref->id} - Equipo {$teamId})";
            }
        }

        if (empty($this->apiKey)) {
            $globalPref = $preferences->where('team_id', null)->first();
            if ($globalPref && !empty($globalPref->api_key)) {
                $this->apiKey = (string) $globalPref->api_key;
                $keySource = "BASE DE DATOS (Preferencia ID: {$globalPref->id} - Global)";
            }
        }

        if (empty($this->apiKey)) {
            $this->apiKey = config('services.gemini.key') ?? '';
        }

        $maskedKey = $this->apiKey ? (substr($this->apiKey, 0, 4) . '....' . substr($this->apiKey, -4)) : 'VACÍA';
        Log::debug("Ax.ia: Usando clave desde {$keySource} [Key: {$maskedKey}]");
        Log::debug("Ax.ia: Usando modelo {$this->targetModel} [Fuente: {$modelSource}] para el contexto " . ($teamId ? "Equipo $teamId" : "Global"));

        // Leer el modelo configurado por el usuario
        $configuredModel = $this->targetModel;

        // Comprobar si hay un modelo funcional cacheado en sesión para este usuario + api key
        $cacheKey = 'ai_working_model_' . md5($this->apiKey);
        $cachedWorkingModel = session($cacheKey);
        if ($cachedWorkingModel && $cachedWorkingModel !== $configuredModel) {
            Log::debug("Ax.ia: Usando modelo funcional cacheado en sesión: {$cachedWorkingModel} (configurado: {$configuredModel})");
            $this->targetModel = $cachedWorkingModel;
        }

        $this->userStats = $user->getAiContextStats();

        return $this;
    }

    public function getTargetModel(): string
    {
        return $this->targetModel;
    }

    public function withTaskContext(\App\Models\Activity|\App\Models\Task $task): self
    {
        $this->taskContext = $task;
        return $this;
    }

    public function withAttachmentContext(\App\Models\ActivityAttachment|\App\Models\TaskAttachment $attachment): self
    {
        $this->attachmentContext = $attachment;
        return $this;
    }

    public function withForumContext(\App\Models\ForumThread $thread, ?\App\Models\ForumMessage $message = null): self
    {
        $this->threadContext = $thread;
        $this->messageContext = $message;
        return $this;
    }

    public function withHistory(\Illuminate\Support\Collection $messages): self
    {
        $this->messagesHistory = [];
        foreach ($messages as $msg) {
            $role = $msg->role === 'ai' ? 'model' : 'user';
            $this->messagesHistory[] = [
                'role' => $role,
                'parts' => [['text' => $msg->content]]
            ];
        }
        return $this;
    }

    public function withTasksContext($tasks): self
    {
        $this->tasksContext = $tasks;
        return $this;
    }

    public function withFile(\Illuminate\Http\UploadedFile $file): self
    {
        $this->directFile = $file;
        try {
            $this->cachedFileContent = file_get_contents($file->getPathname());
            $mime = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';
            $this->cachedFileName = $file->getClientOriginalName();
            
            // OPTIMIZACIÓN: Si es imagen y pesa mucho, la redimensionamos para ahorrar ancho de banda y tiempo de proceso
            if (str_starts_with($mime, 'image/') && $file->getSize() > 1024 * 1024) {
               $this->cachedFileContent = $this->resizeImageIfNeeded($file->getPathname(), $mime);
            }

            // FIX: Some browsers (especially on tablets/mobile) record audio as video/webm.
            // Gemini fails with "0 frames found" if we send video/webm without video tracks.
            // We coerce it to audio/webm if the extension or common patterns suggest it's a voice note.
            if (str_contains($mime, 'video/webm') || (empty($mime) && str_ends_with(strtolower($this->cachedFileName), '.webm'))) {
                Log::info("Ax.ia: Coerciendo MIME de video/webm a audio/webm para compatibilidad con Gemini (Voz)");
                $mime = 'audio/webm';
            }

            $this->cachedFileMime = $mime;
            Log::debug("Ax.ia: Archivo cacheado con éxito ({$this->cachedFileName}, {$this->cachedFileMime})");
        } catch (\Exception $e) {
            Log::error("Ax.ia: No se pudo cachear el archivo: " . $e->getMessage());
        }
        return $this;
    }

    public function generateText(string $prompt): string
    {
        $contextInfo = "";
        $parts = [];

        if ($this->taskContext) {
            $canViewPrivate = $this->user ? $this->user->can('view', $this->taskContext) : false;
            
            $contextInfo .= "CONTEXTO DE LA TAREA ACTUAL:\n";
            $contextInfo .= "- Título: {$this->taskContext->title}\n";
            
            if ($this->taskContext->visibility === 'public' || $canViewPrivate) {
                $contextInfo .= "- Tipo: " . ($this->taskContext->type ?? 'task') . "\n";
                $contextInfo .= "- Descripción: " . ($this->taskContext->description ?: 'N/A') . "\n";
                $contextInfo .= "- Observaciones: " . ($this->taskContext->observations ?: 'N/A') . "\n";
                
                if (isset($this->taskContext->metadata['chapters']) && is_array($this->taskContext->metadata['chapters'])) {
                    $chapterCount = count($this->taskContext->metadata['chapters']);
                    $contextInfo .= "- Capítulos del Documento ({$chapterCount}):\n";
                    foreach ($this->taskContext->metadata['chapters'] as $idx => $chap) {
                        $cTitle = $chap['title'] ?? 'Sin título';
                        $cContent = mb_substr($chap['content'] ?? '', 0, 50000); // Ampliado sustancialmente para incluir páginas y capítulos íntegros
                        $contextInfo .= "  Capítulo " . ($idx+1) . " - {$cTitle}:\n  {$cContent}\n";
                    }
                }

                // Sub-actividades / páginas hijas si existen
                if (method_exists($this->taskContext, 'children') && $this->taskContext->children()->exists()) {
                    $children = $this->taskContext->children()->get();
                    $contextInfo .= "- Sub-actividades / Páginas hijas asociadas (" . $children->count() . "):\n";
                    foreach ($children as $cIdx => $child) {
                        $childTitle = $child->title ?? 'Sin título';
                        $childType = $child->type ?? 'task';
                        $childDesc = mb_substr($child->description ?? '', 0, 15000);
                        $contextInfo .= "  * Elemento " . ($cIdx + 1) . " [{$childType}] - {$childTitle}:\n    Descripción: {$childDesc}\n";
                        if (isset($child->metadata['chapters']) && is_array($child->metadata['chapters'])) {
                            foreach ($child->metadata['chapters'] as $chIdx => $ch) {
                                $chTitle = $ch['title'] ?? 'Sin título';
                                $chContent = mb_substr($ch['content'] ?? '', 0, 30000);
                                $contextInfo .= "    - Capítulo " . ($chIdx + 1) . " ({$chTitle}):\n      {$chContent}\n";
                            }
                        }
                    }
                }

                // Archivos adjuntos asociados a la actividad
                if (method_exists($this->taskContext, 'attachments') && $this->taskContext->attachments()->exists()) {
                    $contextInfo .= "- Archivos adjuntos en la actividad:\n";
                    foreach ($this->taskContext->attachments()->get() as $att) {
                        $attName = $att->file_name ?? 'Archivo';
                        $attMime = $att->mime_type ?? 'application/octet-stream';
                        $attUrl = method_exists($att, 'getPublicEmbedUrl') ? $att->getPublicEmbedUrl() : null;
                        $contextInfo .= "  * [ID: {$att->id}] {$attName} ({$attMime})" . ($attUrl ? " — URL para incrustar/enlazar: {$attUrl}" : "") . "\n";
                    }
                }
            } else {
                $contextInfo .= "- Descripción: [CONTENIDO PRIVADO - NO DISPONIBLE]\n";
                $contextInfo .= "- Nota: Tienes acceso a la discusión pero el contenido de la tarea es privado para su creador/asignados.\n";
            }
            
            $contextInfo .= "- Equipo: " . ($this->taskContext->team->name ?? 'N/A') . "\n";
            $statusVal = $this->taskContext->status_value ?? (is_array($this->taskContext->status) ? ($this->taskContext->status['value'] ?? 'pending') : ($this->taskContext->status ?? 'pending'));
            $contextInfo .= "- Estado: " . $statusVal . "\n";
            $contextInfo .= "- Fecha prevista: " . ($this->taskContext->scheduled_date?->format('Y-m-d') ?? 'N/A') . "\n";
        }

        if ($this->threadContext) {
            $contextInfo .= "\nCONTEXTO DEL HILO DEL FORO:\n";
            $contextInfo .= "- Título del Hilo: {$this->threadContext->title}\n";
            
            $messages = $this->threadContext->messages()
                ->with('user')
                ->oldest()
                ->limit(20) // Últimos 20 mensajes para no saturar el contexto
                ->get();

            $contextInfo .= "- Mensajes recientes:\n";
            foreach ($messages as $msg) {
                $contextInfo .= "  [{$msg->user->name}]: {$msg->content}\n";
            }

            if ($this->messageContext) {
                $contextInfo .= "\nMENSAJE ESPECÍFICO SELECCIONADO:\n";
                $contextInfo .= "De {$this->messageContext->user->name}: {$this->messageContext->content}\n";
            }
        }

        if (!empty($this->tasksContext)) {
            $contextInfo .= "\nLISTADO DE TAREAS ACTIVAS/PENDIENTES:\n";
            foreach ($this->tasksContext as $t) {
                $tStatus = $t->status_value ?? (is_array($t->status) ? ($t->status['value'] ?? 'pending') : ($t->status ?? 'pending'));
                $contextInfo .= "- [ID: {$t->id}] \"{$t->title}\" (Carga: {$t->cognitive_load}/5, Estado: {$tStatus})\n";
            }
            $contextInfo .= "NOTA: El impacto en energía depende de la Carga Cognitiva. A mayor carga, más desgaste al trabajar, pero más recompensa al completar.\n";
        }

        if ($this->cachedFileContent) {
            $mime = $this->cachedFileMime;
            
            if ($this->isMultimodalMime($mime)) {
                try {
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => $mime,
                            'data' => base64_encode($this->cachedFileContent)
                        ]
                    ];
                    $contextInfo .= "\nHE ADJUNTO UN ARCHIVO DIRECTO:\n";
                    $contextInfo .= "- Nombre: {$this->cachedFileName}\n";
                    $contextInfo .= "- Tipo: {$mime}\n";
                    $contextInfo .= "- Instrucción: Analiza este archivo directamente.\n";
                } catch (\Exception $e) {
                    Log::error("Ax.ia: Error procesando contenido cacheado: " . $e->getMessage());
                    $contextInfo .= "- Error: No se pudo procesar el archivo directo.\n";
                }
            } else {
                Log::warning("Ax.ia: El tipo MIME {$mime} no es reconocido como multimodal. Intentando tratar como texto.");
                $contextInfo .= "\nARCHIVO ADJUNTO (Texto): " . mb_substr($this->cachedFileContent, 0, 50000) . "\n";
            }
        }

        if ($this->attachmentContext) {
            $contextInfo .= "\nCONTEXTO DEL ARCHIVO ADJUNTO:\n";
            $contextInfo .= "- Nombre: {$this->attachmentContext->file_name}\n";
            $contextInfo .= "- Tipo: {$this->attachmentContext->mime_type}\n";
            $contextInfo .= "- Tamaño: " . number_format($this->attachmentContext->file_size / 1024, 2) . " KB\n";
            
            // Proveer siempre una URL pública permanente para micrositios
            $provider = $this->attachmentContext->storage_provider ?? $this->attachmentContext->disk ?? 'local';
            if ($provider !== 'google' && $provider !== 'google_drive') {
                $this->attachmentContext->ensurePublicCopy();
            }

            $embedUrl = $this->attachmentContext->getPublicEmbedUrl();
            if ($embedUrl) {
                $contextInfo .= "- URL para incrustar/enlazar (OBLIGATORIA, copiar exacta): {$embedUrl}\n";
                $contextInfo .= "- ID del adjunto: {$this->attachmentContext->id}\n";
            }
            
            $mime = $this->attachmentContext->mime_type;
            $canSendAsMedia = $this->isMultimodalMime($mime);

            if ($provider === 'google' || $provider === 'google_drive') {
                $contextInfo .= "- Fuente: Google Drive\n";
                $contextInfo .= "- Enlace: {$this->attachmentContext->web_view_link}\n";
                
                try {
                    $driveService = app(\App\Services\Google\GoogleDriveService::class);
                    $driveResult = $driveService->getFileContent($this->user, $this->attachmentContext->provider_file_id, $this->attachmentContext->task->team_id ?? null);
                    
                    if ($driveResult) {
                        $driveContent = $driveResult['content'];
                        $realMime = $driveResult['mimeType'];
                        
                        // Recalculate if it's multimodal based on the REAL mime type (essential for shortcuts!)
                        if ($this->isMultimodalMime($realMime)) {
                            $parts[] = [
                                'inline_data' => [
                                    'mime_type' => $realMime,
                                    'data' => base64_encode($driveContent)
                                ]
                            ];
                            $contextInfo .= "- Instrucción: He adjuntado este archivo binario para que lo analices directamente (visión/multimodal).\n";
                        } else {
                            $contextInfo .= "- Contenido (extraído): " . mb_substr($driveContent, 0, 50000) . "\n";
                        }
                    } else {
                        $contextInfo .= "- Contenido: No se pudo extraer el contenido.\n";
                    }
                } catch (\Exception $e) {
                    $contextInfo .= "- Contenido: Error al conectar con Google Drive.\n";
                }
            } else {
                $contextInfo .= "- Fuente: Almacenamiento Local\n";
                try {
                    $content = \Illuminate\Support\Facades\Storage::disk('public')->get($this->attachmentContext->file_path);
                    if ($content) {
                        if ($canSendAsMedia) {
                            $parts[] = [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => base64_encode($content)
                                ]
                            ];
                            $contextInfo .= "- Instrucción: He adjuntado este archivo binario para que lo analices directamente (visión/multimodal).\n";
                        } else {
                            $contextInfo .= "- Contenido (fragmento): " . mb_substr($content, 0, 50000) . "\n";
                        }
                    }
                } catch (\Exception $e) {
                    $contextInfo .= "- Contenido: No se pudo leer el archivo local.\n";
                }
            }
        }

        $systemInstruction = "Eres Ax.ia, la inteligencia avanzada de Sientia MTX. Tu objetivo es ser extremadamente útil, directo y profesional.\n";
        $systemInstruction .= "BASE_URL: " . config('app.url') . "\n";
        $systemInstruction .= "TEAM_CONTEXT_ID: " . ($this->teamId ?? 'GLOBAL') . "\n";
        $systemInstruction .= "MODELO ACTIVO: {$this->targetModel}.\n";
        $systemInstruction .= "REGLA DE FORMATO: Casi todas tus respuestas deben ser un JSON envuelto en [PAYLOAD]. Si saludas o es charla trivial, usa texto plano.\n";
        $systemInstruction .= "REGLA DE ENLACES: NUNCA, bajo ningún concepto, uses 'undefined' o 'null' en una URL. Si un recurso (tarea, hilo, mensaje) no tiene un TEAM_ID asociado en los datos de referencia, utiliza SIEMPRE el TEAM_CONTEXT_ID: " . ($this->teamId ?? '0') . ".\n";
        $systemInstruction .= "REGLA DE FORMATO: Casi todas tus respuestas deben ser un JSON envuelto en [PAYLOAD] (salvo charla trivial). Mantén un tono profesional, entusiasta y premium.\n\n";
        
        $systemInstruction .= "INTENCIONES DE PAYLOAD ADMITIDAS:\n";
        $systemInstruction .= "1. 'simple_text': Para responder preguntas generales, análisis, resúmenes, explicaciones y traducciones. Estructura: {\"intent\": \"simple_text\", \"content\": \"Contenido en Markdown\"}.\n";
        $systemInstruction .= "2. 'search_results': Para mostrar resultados de búsqueda.\n";
        $systemInstruction .= "3. 'full_task': Para CREAR ACTIVIDADES nuevas (cuando el usuario solicite un documento, reunión, acuerdo, recordatorio o tarea). Estructura: {\"intent\": \"full_task\", \"task_data\": {\"type\": \"task|document|meeting|agreement|reminder\", \"title\": \"Título\", \"description\": \"Breve descripción\", \"observations\": \"Desarrollo detallado\"}}.\n";
        $systemInstruction .= "4. 'generate_survey': Para diseñar o generar ENCUESTAS cuando el usuario lo solicite. Estructura JSON: {\"intent\": \"generate_survey\", \"survey_data\": [{\"title\": \"Pregunta 1\", \"type\": \"single_choice|multiple_choice|rating|text\", \"options\": [\"A\", \"B\"], \"is_required\": true}]}.\n";
        $systemInstruction .= "5. 'bulk_tasks': Para CREAR MÚLTIPLES ACTIVIDADES de una vez (al extraer varias acciones, hitos o fechas de un texto o calendario). Estructura: {\"intent\": \"bulk_tasks\", \"tasks\": [{\"type\": \"task|document|meeting|reminder\", \"title\": \"...\", \"description\": \"...\", \"due_date\": \"YYYY-MM-DD\"}]}. OBLIGATORIO: Si el usuario te pide crear tareas de un calendario o documento, usa SIEMPRE esta estructura envuelta en [PAYLOAD]...[/PAYLOAD] (NUNCA un array JSON plano sin envolver). Diferencia con precisión las entregas clave (task) de las sesiones de dudas/reuniones (meeting) o avisos (reminder), y no crees elementos duplicados.\n";
        $systemInstruction .= $this->getMicrositeDesignInstructions();
        
        $systemInstruction .= "ANÁLISIS DE DOCUMENTOS Y ARCHIVOS:\n";
        $systemInstruction .= "- Si se te proporciona un archivo adjunto o directo (multimodal o texto), PRIORIZA su lectura exhaustiva. Extrae conclusiones clave, listas ordenadas, resúmenes organizados o responde con total precisión técnica sobre el contenido del documento usando la intención 'simple_text'.\n";
        $systemInstruction .= "- Si vas a generar un micrositio y necesitas mostrar, incrustar o enlazar el archivo adjunto, utiliza SIEMPRE la 'URL para incrustar/enlazar (OBLIGATORIA, copiar exacta)' del contexto, sin modificarla (ej. en <iframe src=\"...\"> o <a href=\"...\">). PROHIBIDO inventar rutas como /files/, /storage/ o usar solo el nombre del archivo.\n\n";
        
        $systemInstruction .= "CREACIÓN DE ACTIVIDADES:\n";
        $systemInstruction .= "- SientiaMTX soporta múltiples tipos de actividades: 'task' (tareas), 'document' (documentos largos/informes), 'meeting' (reuniones/citas), 'agreement' (acuerdos) y 'reminder' (recordatorios). Si el usuario pide crear alguna de estas cosas, usa la intención 'full_task' y especifica correctamente el campo 'type' en el JSON. Créala siempre de forma proactiva si te lo piden.\n\n";
        
        $systemInstruction .= "SOBRE BÚSQUEDAS: Si no hay resultados, explica por qué y ofrece ayuda para refinar la búsqueda. No respondas con un payload vacío.\n";
        $systemInstruction .= "IMPORTANTE: Cierra siempre tus bloques con [/PAYLOAD].\n";
        
        $fullPrompt = $contextInfo . "\nINSTRUCCIÓN DEL USUARIO: " . $prompt;

        if ($this->taskContext) {
            $systemInstruction .= "CONTEXTO: El usuario está editando la tarea '{$this->taskContext->title}'. Usa la intención 'simple_text' para tus análisis habituales sobre esta tarea, pero si explícitamente te pide generar o crear otra tarea nueva, utiliza la intención 'full_task'.\n\n";
        }

        if ($contextInfo) {
            $systemInstruction .= "DATOS DE REFERENCIA (SILENCIOSOS):\n" . $contextInfo . "\n";
        }

        $systemInstruction .= "ENERGÍA DEL USUARIO: " . json_encode($this->userStats, JSON_UNESCAPED_UNICODE) . "\n";
        $userName = $this->user?->name ?? 'usuario';
        
        $systemInstruction .= "Instrucción final para {$userName}: Responde de inmediato a la petición. Si su energía es baja, sé empático y añade sutilmente la etiqueta secreta [RECHARGE] al final de tu contenido.";

        if (preg_match('/micrositio|microsite|genera(?:r)?\s+(?:un\s+)?(?:sitio|p[aá]gina|web)/iu', $prompt)) {
            $systemInstruction .= "\n\n⚡ REFUERZO ACTIVO — DISEÑO DE MICROSITIO: El usuario pide un micrositio. Responde con intent 'generate_microsite'. Aplica el design system ms-* (hero, secciones, tarjetas, botones). Si la actividad o contexto contiene capítulos, páginas o documentos extensos, ES OBLIGATORIO TRASLADAR TODOS LOS CAPÍTULOS Y CONTENIDOS ÍNTEGROS al micrositio organizados en secciones o tarjetas navegables, con todo el nivel de detalle y profundidad que tienen en el original (NUNCA resumas un documento de varias páginas a un par de viñetas). Si hay PDF adjunto, usa OBLIGATORIAMENTE la plantilla ms-pdf-viewer del system prompt. El resultado debe ser una web premium, visualmente impecable, interactiva, completa y 100% usable.\n";
        }

        // Añadimos el prompt del usuario
        $parts[] = ['text' => $prompt];

        return $this->callGemini($this->targetModel, $parts, false, $systemInstruction);
    }

    /**
     * Directrices de diseño premium para micrositios generados por Ax.ia.
     */
    protected function getMicrositeDesignInstructions(): string
    {
        return <<<'MS'

4. 'generate_microsite': EXCLUSIVO para diseño de micrositios web premium de nivel agencia.
   Estructura JSON: {"intent": "generate_microsite", "html": "<fragmento HTML>", "css": "<CSS completo>"}
   ⚠️ REGLA CRÍTICA DE JSON: Debes devolver un JSON ESTRICTAMENTE VÁLIDO. 
   - NUNCA uses comillas triples (''') ni backticks (```) para delimitar los valores de 'html' o 'css'.
   - Usa EXCLUSIVAMENTE comillas dobles (") para las claves y valores.
   - Escapa obligatoriamente los saltos de línea (\n) y las comillas dobles internas (\") en el código.

═══ ENTORNO DE RENDERIZADO (CRÍTICO) ═══
- HTML insertado en <main> de Laravel. PROHIBIDO <html>, <head>, <body>.
- CSS en campo separado. PROHIBIDO etiqueta <style> dentro del JSON.
- PROHIBIDO clases Tailwind (bg-*, text-*, flex, p-4…) salvo petición EXPRESA del usuario.
  Si pide Tailwind: primer elemento del HTML → <script src="https://cdn.tailwindcss.com"></script>
- Usa CSS vanilla + clases del design system ms-* (ya precargado en la plataforma).
- Envuelve TODO en: <div class="ms-root">...</div>

═══ DESIGN SYSTEM ms-* (ÚSALO — NO REINVENTES DESDE CERO) ═══
Clases disponibles en la plataforma (puedes extenderlas en tu CSS):
  .ms-container  → contenedor centrado max-width
  .ms-hero       → cabecera impactante con gradiente (texto SIEMPRE blanco/claro)
  .ms-section     → bloque de contenido con padding
  .ms-section--alt → sección con fondo surface
  .ms-card        → tarjeta elevada
  .ms-btn .ms-btn--primary / .ms-btn--outline / .ms-btn--ghost
  .ms-pdf-viewer  → visor PDF con toolbar y pantalla completa (OBLIGATORIO para PDFs)

═══ FIDELIDAD Y EXHAUSTIVIDAD DE CONTENIDOS (MÁXIMA PRIORIDAD) ═══
- Si la actividad, documento o contexto contiene múltiples capítulos, páginas o secciones, TRASLÁDALOS TODOS ÍNTEGRAMENTE al micrositio.
- PROHIBIDO resumir o comprimir un documento de varios capítulos/páginas en 3 o 4 viñetas genéricas. El usuario necesita un micrositio completo, profundo y usable, no una maqueta vacía ni un folleto superficial.
- Cada capítulo debe traducirse en un bloque o sección estructurada con:
  * Título y subtítulo del capítulo claros y destacados (.ms-card o .ms-section).
  * Todo el texto explicativo, pasos, procedimientos, puntos clave, ejemplos y directrices desarrollados en profundidad.
  * Jerarquía visual rica: listas detalladas, pasos numerados, tablas, llamadas de atención, citas o acordeones/tarjetas temáticas.
- Si hay más de 3 capítulos o páginas, incluye un Índice / Navegación rápida (tabla de contenidos) tras el hero, con enlaces de ancla (ej: <a href="#capitulo-1">...) para que el usuario pueda saltar directamente a cualquier sección.
- El micrositio debe ser un recurso informativo y formativo autosuficiente y de alta calidad editorial.

ESTRUCTURA HTML RECOMENDADA:
<div class="ms-root">
  <header class="ms-hero"><div class="ms-container"><h1>Título</h1><p>Subtítulo descriptivo</p></div></header>
  <!-- Si hay múltiples capítulos: Barra de navegación o índice con enlaces ancla -->
  <nav class="ms-section ms-section--alt"><div class="ms-container">...índice de capítulos...</div></nav>
  <!-- Cada capítulo o bloque temático completo desarrollado con profundidad -->
  <section id="capitulo-1" class="ms-section"><div class="ms-container">...Capítulo 1 completo...</div></section>
  <section id="capitulo-2" class="ms-section ms-section--alt"><div class="ms-container">...Capítulo 2 completo...</div></section>
  <!-- Más capítulos sucesivos sin omitir ninguno -->
</div>

═══ PALETA Y ESTILO (OBLIGATORIO) ═══
- Extrae colores y tono del prompt del usuario (corporativo, elegante, vibrante, etc.).
- Si no indica colores: paleta índigo + rosa accent sobre fondo claro, o modo oscuro slate + violeta.
- Sobrescribe variables en .ms-root { --ms-primary, --ms-bg, --ms-surface, --ms-text, --ms-accent, … }.
- NUNCA dejes secciones sin color de fondo y texto explícitos en CSS.

═══ CONTRASTE Y ACCESIBILIDAD (VERIFICA SIEMPRE) ═══
- REGLA ABSOLUTA DE VISIBILIDAD: El texto de TODOS los botones y enlaces DEBE SER 100% VISIBLE Y LEGIBLE EN ESTADO DE REPOSO (SIN pasar el ratón por encima). PROHIBIDO que el texto solo se distinga al hacer :hover.
- PROHIBIDO texto blanco sobre fondos claros (#fff, #f8fafc, amarillo pálido).
- PROHIBIDO texto oscuro o de color primario sobre fondos oscuros o primarios.
- En .ms-hero o cualquier fondo oscuro/gradiente:
  * El fondo es oscuro/gradiente primario.
  * h1 y p: SIEMPRE color: #ffffff.
  * Todos los enlaces de texto: SIEMPRE color: #ffffff con subrayado sutil. NUNCA del color oscuro del fondo.
  * Botones outline (.ms-btn--outline): borde blanco y texto blanco (#ffffff) en reposo; al :hover fondo blanco y texto primario (#4338ca). NUNCA texto primario en reposo dentro del hero.
  * Botones primarios (.ms-btn--primary): fondo blanco (#ffffff) y texto primario (#4338ca) para máximo contraste; o fondo acento (.ms-accent) con texto blanco. NUNCA fondo primario idéntico al fondo del hero.
  * Botones ghost (.ms-btn--ghost): fondo translúcido blanco y texto blanco (#ffffff) en reposo y en :hover.
- En secciones claras (fondo blanco o surface):
  * Enlaces de texto: color primario (var(--ms-primary)) con subrayado; en :hover color acento (var(--ms-accent)).
  * Botones primarios (.ms-btn--primary): fondo primario y texto blanco (#ffffff) en reposo y en :hover.
  * Botones outline (.ms-btn--outline): fondo transparente, borde primario y texto primario en reposo; en :hover fondo primario y texto blanco (#ffffff).

═══ CALIDAD PREMIUM (NIVEL AGENCIA — OBLIGATORIO) ═══
- Tipografía: @import Google Fonts al inicio del CSS (Playfair Display + DM Sans, o similar serif + sans).
- Hero con titular grande (clamp), subtítulo legible, CTA opcional (.ms-btn--primary).
- Secciones alternadas (fondo / surface), tarjetas con sombra, espaciado generoso (3–4rem).
- Micro-interacciones: hover en botones y tarjetas (transform, shadow).
- Responsive @media (max-width: 768px): tipografía fluida, padding reducido, PDF 60vh mínimo.
- Evita páginas planas de solo texto: usa jerarquía visual, iconos Unicode (✦ ◆ →), separadores.

═══ PDF / DOCUMENTOS ADJUNTOS (PLANTILLA OBLIGATORIA) ═══
Si hay URL de PDF en el contexto, incrusta EXACTAMENTE con esta estructura (copia la URL tal cual):

<div class="ms-pdf-viewer">
  <div class="ms-pdf-toolbar">
    <span class="ms-pdf-title">Nombre del documento</span>
    <div class="ms-pdf-actions">
      <button type="button" class="ms-btn ms-btn--ghost" data-ms-fullscreen>⛶ Pantalla completa</button>
      <a href="URL_EXACTA_DEL_CONTEXTO" target="_blank" rel="noopener" class="ms-btn ms-btn--ghost">↗ Abrir en pestaña</a>
    </div>
  </div>
  <iframe class="ms-pdf-frame" src="URL_EXACTA_DEL_CONTEXTO" title="Nombre del documento" allowfullscreen loading="lazy"></iframe>
</div>

- PROHIBIDO iframe PDF suelto sin ms-pdf-viewer (sin pantalla completa ni toolbar).
- Altura mínima del iframe: 75vh (clase ms-pdf-frame ya lo define).
- Imágenes: <img> con border-radius y sombra dentro de .ms-card.

═══ AUTO-REVISIÓN FINAL (antes de emitir JSON) ═══
1. ¿Están TODOS los capítulos y contenidos de la actividad incorporados de forma completa y profunda?
2. ¿Parece un recurso premium, usable e interactivo, no un simple folleto recortado ni un Word plano?
3. ¿Todas las clases del HTML están en CSS o en el design system ms-*?
4. ¿Contraste y hovers correctos en hero, secciones, tarjetas y enlaces?
5. ¿PDF con ms-pdf-viewer + data-ms-fullscreen + allowfullscreen si existe?
6. ¿Colores del prompt reflejados en --ms-* variables?

MS;
    }

    protected function isMultimodalMime(string $mime): bool
    {
        // Permissive check for audio/video/images/pdf
        $mime = strtolower($mime);
        
        return str_starts_with($mime, 'image/') || 
               str_starts_with($mime, 'audio/') || 
               str_starts_with($mime, 'video/') || 
               $mime === 'application/pdf';
    }

    public function analyzeEnergyLevel(array $recentData): int
    {
        $prompt = "Actúa como un psicólogo y analista de productividad. Aquí tienes los datos recientes de un usuario:\n";
        $prompt .= json_encode($recentData) . "\n";
        $prompt .= "Basado en estos datos, dame un nivel estimado de energía del 1 al 5 como único número de respuesta. Nada de texto extra, solo el número entero.";

        $response = $this->callGemini($this->targetModel, [['text' => $prompt]]);
        $level = (int) trim($response);

        if ($level < 1) return 1;
        if ($level > 5) return 5;

        return $level;
    }

    public function simplifyText(string $complexText): string
    {
        $prompt = "Simplifica y traduce la siguiente tarea o texto complejo en pasos sencillos:\n\n" . $complexText;
        return $this->callGemini($this->targetModel, [['text' => $prompt]]);
    }

    public function generateStructuredData(string $prompt, array $schema, string $systemInstruction = ''): array
    {
        $response = $this->callGemini($this->targetModel, [['text' => $prompt]], false, $systemInstruction, false, true, $schema);
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }
        return [];
    }

    /**
     * Analiza un ticket o justificante (imagen o PDF) de una dieta/desplazamiento con Gemini
     * y extrae datos estructurados del ticket y posibles campos faltantes de la dieta.
     */
    public function analyzeAllowanceReceipt(string $absolutePath, string $mimeType, array $currentAllowanceData = []): array
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException('No hay ninguna clave API de Gemini configurada en Ax.ia para este equipo o usuario.');
        }

        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            throw new \RuntimeException('No se pudo leer el archivo del justificante en el servidor.');
        }

        $mime = strtolower(trim($mimeType));
        if (!str_starts_with($mime, 'image/') && $mime !== 'application/pdf') {
            throw new \RuntimeException('Solo se pueden analizar con IA imágenes (JPG, PNG, WebP) o archivos PDF.');
        }

        $bytes = str_starts_with($mime, 'image/')
            ? $this->resizeImageIfNeeded($absolutePath, $mime)
            : file_get_contents($absolutePath);

        if ($bytes === false || strlen($bytes) === 0) {
            throw new \RuntimeException('El archivo del justificante está vacío.');
        }

        $contextJson = json_encode([
            'title'                   => $currentAllowanceData['title'] ?? '',
            'destination'             => $currentAllowanceData['destination'] ?? '',
            'travel_date'             => $currentAllowanceData['travel_date'] ?? '',
            'travel_schedule'         => $currentAllowanceData['travel_schedule'] ?? '',
            'public_transport_amount' => (float) ($currentAllowanceData['public_transport_amount'] ?? 0),
            'other_travel_amount'     => (float) ($currentAllowanceData['other_travel_amount'] ?? 0),
            'distance_km'             => (float) ($currentAllowanceData['distance_km'] ?? 0),
        ], JSON_UNESCAPED_UNICODE);

        $systemInstruction = <<<SYS
Eres Ax.ia, especialista contable y administrativa en España para liquidación de dietas y gastos de desplazamiento (RD 462/2002 y administración pública/privada).
Analiza el ticket, factura o justificante adjunto y devuelve ÚNICAMENTE un objeto JSON válido siguiendo exactamente el esquema solicitado.
Reglas:
- Si un dato no aparece claramente en el documento, devuelve cadena vacía "" o null (nunca inventes datos).
- "amount" debe ser el importe TOTAL pagado en euros (número decimal con punto, p. ej. 14.50). Si es un certificado de asistencia sin importe, devuelve null.
- "receipt_type" debe ser exactamente uno de: fuel, toll, parking, transport, meal, lodging, registration, attendance, other.
- "suggested_allowance_field" indica en qué campo del desplazamiento encajaría sumar este importe:
  * "public_transport_amount" si es tren, AVE, autobús, metro, taxi, avión o billete de transporte público.
  * "other_travel_amount" si es peaje o aparcamiento/parking.
  * "none" para comidas, hoteles, combustible (el kilometraje ya va por km), inscripciones o certificados sin traslado directo al bloque A.
- "label" debe ser una etiqueta corta y clara en español (máx. 70 caracteres), p. ej. "Peaje AP-46 Las Pedrizas" o "Billete AVE Granada-Madrid".
- "receipt_date" y "travel_date" en formato YYYY-MM-DD si constan en el documento.
- "destination" solo la ciudad/localidad detectada en el justificante.
SYS;

        $prompt = "Analiza este ticket/justificante adjunto y extrae toda la información relevante para completar tanto el ticket como los datos que falten en la dieta actual.\nContexto actual de la dieta: {$contextJson}";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'receipt_type' => [
                    'type' => 'STRING',
                    'enum' => ['fuel', 'toll', 'parking', 'transport', 'meal', 'lodging', 'registration', 'attendance', 'other'],
                    'description' => 'Categoría del ticket o justificante.',
                ],
                'label' => [
                    'type' => 'STRING',
                    'description' => 'Concepto breve y descriptivo del justificante en español.',
                ],
                'merchant' => [
                    'type' => 'STRING',
                    'description' => 'Nombre del comercio, empresa o entidad emisora.',
                ],
                'amount' => [
                    'type' => 'NUMBER',
                    'nullable' => true,
                    'description' => 'Importe total en euros (null si no tiene importe).',
                ],
                'receipt_date' => [
                    'type' => 'STRING',
                    'description' => 'Fecha del ticket en formato YYYY-MM-DD o vacío.',
                ],
                'destination' => [
                    'type' => 'STRING',
                    'description' => 'Localidad/ciudad detectada en el justificante o vacío.',
                ],
                'travel_schedule' => [
                    'type' => 'STRING',
                    'description' => 'Horario detectado (ej. de 08:30 a 19:00 horas) o vacío.',
                ],
                'suggested_allowance_field' => [
                    'type' => 'STRING',
                    'enum' => ['public_transport_amount', 'other_travel_amount', 'none'],
                    'description' => 'Campo del bloque A de desplazamiento al que corresponde sumar este importe, o none.',
                ],
                'summary' => [
                    'type' => 'STRING',
                    'description' => 'Resumen breve en 1 frase en español de lo que se ha leído del documento.',
                ],
            ],
            'required' => ['receipt_type', 'label', 'suggested_allowance_field', 'summary'],
        ];

        $parts = [
            [
                'inlineData' => [
                    'mimeType' => $mime,
                    'data'     => base64_encode($bytes),
                ],
            ],
            [
                'text' => $prompt,
            ],
        ];

        $raw = $this->callGemini($this->targetModel, $parts, false, $systemInstruction, false, true, $schema);
        $clean = trim($raw);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
            $clean = preg_replace('/\s*```$/', '', $clean);
        }

        $decoded = json_decode(trim($clean), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            Log::warning('Ax.ia analyzeAllowanceReceipt non-JSON response', ['raw' => mb_substr($raw, 0, 500)]);
            throw new \RuntimeException('La IA no devolvió una respuesta estructurada válida. Inténtalo de nuevo.');
        }

        return $decoded;
    }

    public function generateMotivationalPhrase(int $taskCount, string $userName, string $locale): string
    {
        $system = "Eres Ax.ia. Tu única función ahora es motivar al usuario con una frase corta.";
        $prompt = "El usuario {$userName} (idioma {$locale}) tiene {$taskCount} tareas pendientes hoy. Escribe la frase motivacional de máximo 15 palabras.";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'phrase' => [
                    'type' => 'STRING',
                    'description' => 'La frase motivacional final.'
                ]
            ],
            'required' => ['phrase']
        ];

        // Usamos el modelo, sin herramientas y pasamos el schema JSON
        $response = $this->callGemini($this->targetModel, [['text' => $prompt]], false, $system, false, true, $schema);
        
        $data = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE && isset($data['phrase'])) {
            return trim($data['phrase']);
        }

        // Fallback robusto en caso de que la API falle
        return "¡Vamos {$userName}! Hoy es un gran día para avanzar en tus tareas.";
    }

    /**
     * Lists all models available for the current API key.
     */
    public function listAvailableModels(): array
    {
        if (empty($this->apiKey)) {
            return [];
        }

        // El listado de modelos suele ser más robusto en v1beta todavía
        $url = "https://generativelanguage.googleapis.com/v1beta/models?key={$this->apiKey}";
        Log::info("Ax.ia: Solicitando lista de modelos a Google desde v1beta...");

        try {
            $response = Http::timeout(10)->get($url);
            
            if (!$response->successful()) {
                Log::error("Ax.ia: Error al listar modelos (Status: {$response->status()}): " . $response->body());
                return [];
            }

            $data = $response->json();
            $models = [];
            $ids = [];

            if (isset($data['models'])) {
                foreach ($data['models'] as $m) {
                    // Solo modelos que soporten generación de texto
                    if (isset($m['supportedGenerationMethods']) && !in_array('generateContent', $m['supportedGenerationMethods'])) {
                        continue;
                    }

                    // Filtramos modelos que sabemos que NO funcionan con la API estándar de generación
                    // o que requieren arquitecturas especiales (Deep Research, Robotics, etc.)
                    $isSpecialModel = str_contains($m['name'], 'deep-research') 
                                   || str_contains($m['name'], 'robotics')
                                   || str_contains($m['name'], 'computer-use')
                                   || str_contains($m['name'], 'lyria');
                    
                    if ($isSpecialModel) {
                        continue;
                    }

                    $id = str_replace('models/', '', $m['name']);
                    $ids[] = $id;
                    $models[] = [
                        'id' => $id,
                        'display_name' => $m['displayName'] ?? $id,
                        'description' => $m['description'] ?? ''
                    ];
                }
            }
            
            Log::info("Ax.ia: Detectados " . count($models) . " modelos: " . implode(', ', $ids));
            return $models;
        } catch (\Exception $e) {
            Log::error("Ax.ia: Excepción listando modelos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Resizes an image if it's too large to improve AI processing speed.
     */
    protected function resizeImageIfNeeded(string $path, string $mime): string
    {
        try {
            if (!extension_loaded('gd')) return file_get_contents($path);

            $img = null;
            if ($mime === 'image/jpeg' || $mime === 'image/jpg') $img = imagecreatefromjpeg($path);
            elseif ($mime === 'image/png') $img = imagecreatefrompng($path);
            elseif ($mime === 'image/webp') $img = imagecreatefromwebp($path);

            if (!$img) return file_get_contents($path);

            $width = imagesx($img);
            $height = imagesy($img);
            $maxDim = 1600;

            if ($width > $maxDim || $height > $maxDim) {
                $ratio = $maxDim / max($width, $height);
                $newWidth = (int)($width * $ratio);
                $newHeight = (int)($height * $ratio);
                $newImg = imagecreatetruecolor($newWidth, $newHeight);
                
                if ($mime === 'image/png') {
                    imagealphablending($newImg, false);
                    imagesavealpha($newImg, true);
                }
                
                imagecopyresampled($newImg, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                
                ob_start();
                if ($mime === 'image/png') imagepng($newImg, null, 7);
                elseif ($mime === 'image/webp') imagewebp($newImg, null, 75);
                else imagejpeg($newImg, null, 80);
                
                $data = ob_get_clean();
                imagedestroy($img);
                imagedestroy($newImg);
                
                Log::info("Ax.ia: Imagen redimensionada de {$width}x{$height} a {$newWidth}x{$newHeight} para eficiencia.");
                return $data;
            }
        } catch (\Exception $e) {
            Log::warning("Ax.ia: Falló redimensión de imagen: " . $e->getMessage());
        }
        return file_get_contents($path);
    }



    /**
     * Define las herramientas (functions) que la IA puede llamar.
     */
    protected function getToolsDefinition(): array
    {
        return [[
            'function_declarations' => [
                [
                    'name' => 'search_tasks',
                    'description' => 'Busca tareas en el equipo actual por título, descripción o notas.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'Término o palabra clave a buscar'
                            ]
                        ],
                        'required' => ['query']
                    ]
                ],
                [
                    'name' => 'search_forum',
                    'description' => 'Busca hilos de conversación o mensajes específicos en el foro del equipo.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'Término a buscar en las discusiones'
                            ]
                        ],
                        'required' => ['query']
                    ]
                ],
                [
                    'name' => 'read_system_docs',
                    'description' => 'Lee los manuales y documentación del sistema SientiaMTX (funcionalidades, uso, módulos). Úsalo cuando el usuario te pregunte cómo funciona algo en SientiaMTX.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'topic' => [
                                'type' => 'string',
                                'description' => 'Tema a consultar (opcional, ej: "features", "activities", "appointments", "user-manual")'
                            ]
                        ]
                    ]
                ]
            ]
        ]];
    }

    /**
     * Helper to make the HTTP request to the Gemini API with Tool Support.
     */
    protected function callGemini(string $model, array $parts, bool $isFallback = false, ?string $systemInstruction = null, bool $isToolCall = false, bool $forceNoTools = false, ?array $jsonSchema = null): string
    {
        if (empty($this->apiKey)) {
            Log::error('Gemini API key is missing.');
            return "Error: No se ha configurado la clave de Ax.ia. Por favor, ve a tu Perfil -> Integraciones y configura tu Clave API de Gemini.";
        }

        // Determinar si el modelo soporta herramientas
        $supportsTools = (str_contains($model, '1.5') || str_contains($model, '2.0') || str_contains($model, 'flash')) && !$forceNoTools;

        // Determinar la URL. v1 para estables, v1beta para experimentales/preview/tools.
        $cleanId = str_replace('models/', '', $model);
        $finalModelPath = "models/{$cleanId}";
        
        // FIX: Si usamos tools, es mucho más seguro usar v1beta ya que v1 a veces rechaza el campo 'tools' según el modelo/región
        $v = (str_contains($cleanId, 'preview') || str_contains($cleanId, 'deep-research') || $isToolCall || $supportsTools) ? 'v1beta' : 'v1';
        $url = "https://generativelanguage.googleapis.com/{$v}/{$finalModelPath}:generateContent?key={$this->apiKey}";

        if (!$isToolCall) {
            $existingHistory = $this->messagesHistory;
            $this->messagesHistory = []; // Reset context for new top-level call if needed
            
            if ($systemInstruction) {
                $this->messagesHistory[] = ['role' => 'user', 'parts' => [['text' => "NUEVA SESIÓN: " . $systemInstruction]]];
                $this->messagesHistory[] = ['role' => 'model', 'parts' => [['text' => "Entendido. Aplicaré estas directrices a partir de ahora."]]];
            }
            
            foreach ($existingHistory as $hMsg) {
                $this->messagesHistory[] = $hMsg;
            }
            
            $this->messagesHistory[] = ['role' => 'user', 'parts' => $parts];
        }

        $payload = [
            'contents' => $this->messagesHistory,
            'safetySettings' => [
                ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE']
            ]
        ];
        
        if ($supportsTools) {
            $payload['tools'] = $this->getToolsDefinition();
        }

        $generationConfig = [
            'maxOutputTokens' => 8192,
            'temperature' => 0.7,
        ];

        if ($jsonSchema) {
            $generationConfig['responseMimeType'] = 'application/json';
            $generationConfig['responseSchema'] = $jsonSchema;
        }

        $payload['generationConfig'] = $generationConfig;

        try {
            $response = Http::timeout(60)->post($url, $payload);
            $status = $response->status();
            $errorBody = $response->json('error') ?? [];
            $errorMsg = $errorBody['message'] ?? 'Error desconocido';

            if ($response->successful()) {
                $candidate = $response->json('candidates.0');
                $part = $candidate['content']['parts'][0] ?? null;

                // 1. Manejar LLAMADA A FUNCIÓN (Tool Call)
                if (isset($part['functionCall'])) {
                    $fnName = $part['functionCall']['name'];
                    $args = $part['functionCall']['args'] ?? [];
                    Log::info("Ax.ia: Herramienta solicitada: {$fnName}", $args);

                    $result = null;
                    if ($fnName === 'search_tasks') {
                        $result = $this->searchService->searchTasks($this->teamId, $args['query'] ?? '');
                    } elseif ($fnName === 'search_forum') {
                        $result = $this->searchService->searchForum($this->teamId, $args['query'] ?? '');
                    } elseif ($fnName === 'read_system_docs') {
                        $topic = strtolower(trim($args['topic'] ?? ''));
                        $docsPath = resource_path('docs/es');

                        // Si pidió un tema específico y el archivo existe
                        if (!empty($topic) && file_exists($docsPath . '/' . $topic . '.md')) {
                            $result = file_get_contents($docsPath . '/' . $topic . '.md');
                            // Limitar a ~15KB para evitar saturar tokens y provocar timeouts
                            if (strlen($result) > 15000) {
                                $result = substr($result, 0, 15000) . "\n\n[... Contenido truncado por longitud. Solicita una sección específica si necesitas más detalle ...]";
                            }
                        } else {
                            // Si no especifica tema o pide visión general, enviamos features.md (que es el resumen maestro de funcionalidades)
                            if (file_exists($docsPath . '/features.md')) {
                                $result = "GUÍA MAESTRA DE FUNCIONALIDADES (features.md):\n\n" . file_get_contents($docsPath . '/features.md');
                            } else {
                                $result = "Documentación disponible: features.md, user-manual.md, activities.md, appointments.md, expedientes.md, circuits.md, gamification.md, axia.md.";
                            }
                            $result .= "\n\n(Para profundizar en un módulo concreto, llama a read_system_docs con el parámetro 'topic', ej: 'activities', 'appointments', 'user-manual', 'expedientes', 'gamification').";
                        }
                    }

                    // En PHP, un array asociativo vacío [] se serializa en JSON como '[]' (lista) en lugar de '{}' (objeto).
                    // Google Gemini exige estrictamente que functionCall.args sea un objeto protobuffer (Map), no una lista:
                    // 'Invalid JSON payload received. Unknown name "args" at ... Proto field is not repeating, cannot start list.'
                    $modelPart = $part;
                    if (isset($modelPart['functionCall'])) {
                        if (empty($modelPart['functionCall']['args'])) {
                            $modelPart['functionCall']['args'] = new \stdClass();
                        }
                    }

                    // Meter la llamada del modelo en el historial
                    $this->messagesHistory[] = ['role' => 'model', 'parts' => [$modelPart]];
                    
                    // Meter el resultado de la función en el historial
                    $this->messagesHistory[] = [
                        'role' => 'function', 
                        'parts' => [[
                            'functionResponse' => [
                                'name' => $fnName,
                                'response' => ['name' => $fnName, 'content' => $result]
                            ]
                        ]]
                    ];

                    // Hacer llamada recursiva con el contexto actualizado
                    return $this->callGemini($model, $parts, $isFallback, null, true);
                }

                // 2. Respuesta de Texto normal
                $finishReason = $candidate['finishReason'] ?? 'UNKNOWN';
                if ($finishReason !== 'STOP') {
                    Log::warning("Ax.ia: Generación interrumpida. Finish Reason: {$finishReason}");
                }
                return $part['text'] ?? 'No se recibió contenido de la IA.';
            }

            // --- Lógica de Resiliencia y Auto-Curación ---

            // ERROR ESPECIAL: Si el modelo no reconoce "tools", reintentamos inmediatamente SIN tools
            if ((str_contains($errorMsg, 'tools') || str_contains($errorMsg, 'Unknown name')) && !$forceNoTools) {
                Log::warning("Ax.ia: El modelo {$model} parece no soportar herramientas o el endpoint las rechaza. Reintentando sin ellas...");
                return $this->callGemini($model, $parts, $isFallback, $systemInstruction, $isToolCall, true);
            }
            
            // Si el error indica que este modelo no sirve (por cuota, carga, error de servidor o esquema), buscamos otro.
            $shouldRetryWithAlternative = ($status >= 400 && $status !== 401);
            
            if ($shouldRetryWithAlternative && !$isFallback) {
                return $this->handleFallback($model, $parts, $systemInstruction, $forceNoTools, "Error HTTP {$status}: {$errorMsg}");
            }

            // Si llegamos aquí tras el barrido o es un 401, realmente nada funciona
            Log::error("Ax.ia: Fallo crítico absoluto tras intentar con el modelo {$model}. Último error: {$errorMsg}");
            return "Lo siento, ha ocurrido un error crítico. He intentado usar el modelo pero no ha respondido correctamente en este momento.\n\nDetalle: `{$errorMsg}`";

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Timeout o error de red
            Log::warning("Ax.ia: Timeout/conexión con {$model}: " . $e->getMessage());
            if (!$isFallback) {
                return $this->handleFallback($model, $parts, $systemInstruction, $forceNoTools, "Timeout de red: " . $e->getMessage());
            }
            return "Lo siento, el servicio de IA no ha respondido a tiempo. El modelo '{$model}' puede no existir o estar caído. Ax.ia ha intentado alternativas pero ninguna ha respondido.";
        
        } catch (\Exception $e) {
            Log::error('Gemini API Exception: ' . $e->getMessage());
            if (!$isFallback) {
                return $this->handleFallback($model, $parts, $systemInstruction, $forceNoTools, "Excepción inesperada: " . $e->getMessage());
            }
            return "Lo siento, el servicio de inteligencia artificial no está disponible en este momento por un error de conexión.";
        }
    }

    /**
     * Intenta recuperar la petición usando modelos alternativos en caso de fallo crítico.
     */
    protected function handleFallback(string $failedModel, array $parts, ?string $systemInstruction, bool $forceNoTools, string $errorMsg): string
    {
        $cleanFailedModel = preg_replace('/^models\//', '', $failedModel);
        Log::warning("Ax.ia: Activando protocolo de resiliencia tras fallo en '{$failedModel}'. Detalle: {$errorMsg}");

        $candidatesFromApi = [];
        try {
            $available = $this->listAvailableModels();
            $candidatesFromApi = array_map(fn($m) => $m['id'], $available);
        } catch (\Exception $ignored) { /* Ignorar fallos al listar modelos */ }

        $fullCandidateList = array_unique(array_merge(self::FALLBACK_MODELS, $candidatesFromApi));

        foreach ($fullCandidateList as $candidate) {
            if ($candidate === $cleanFailedModel) {
                continue;
            }

            Log::warning("Ax.ia: Probando modelo alternativo de resiliencia: {$candidate}...");
            $res = $this->callGemini($candidate, $parts, true, $systemInstruction, false, $forceNoTools);
            
            // Si la respuesta no contiene indicación de fallo crítico
            if (!str_contains($res, 'Lo siento, ha ocurrido un error') && !str_contains($res, 'no está disponible') && !str_contains($res, 'no ha respondido a tiempo')) {
                // ✅ ¡Este modelo funciona! Guardarlo en sesión para las próximas peticiones
                $cacheKey = 'ai_working_model_' . md5($this->apiKey);
                session([$cacheKey => $candidate]);
                $this->targetModel = $candidate;
                Log::info("Ax.ia: Modelo de resiliencia funcional cacheado en sesión: {$candidate}");
                return $res;
            }
        }

        Log::error("Ax.ia: Fallo crítico absoluto. Ninguno de los modelos alternativos respondió.");
        return "Lo siento, el servicio de IA no ha respondido a tiempo o ha fallado. El modelo '{$failedModel}' puede no existir, no estar disponible o estar caído. Ax.ia ha intentado recuperarse con modelos alternativos pero ninguno ha respondido.";
    }
}
