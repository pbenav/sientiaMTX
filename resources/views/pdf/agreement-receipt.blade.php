<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo Oficial de Firma de Acuerdo - {{ $activity->title }}</title>
    <style>
        @page { size: A4; margin: 2.2cm 2cm 2.5cm 2cm; }
        body { font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif; color: #1e293b; line-height: 1.45; margin: 0; padding: 0; font-size: 11px; }

        .header { border-bottom: 2px solid #7c3aed; padding-bottom: 12px; margin-bottom: 18px; }
        .logo-text { font-weight: 900; font-size: 19px; color: #0f172a; letter-spacing: -0.04em; }
        .logo-text .dot { color: #7c3aed; }
        .logo-text .suffix { color: #94a3b8; font-weight: 400; font-size: 12px; margin-left: 2px; }

        .doc-type { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #7c3aed; letter-spacing: 1.2px; }
        .doc-id { font-size: 8.5px; color: #64748b; font-family: monospace; }

        .main-title { font-size: 17px; font-weight: bold; color: #0f172a; margin: 0 0 12px 0; line-height: 1.25; }

        .evidence-card {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-left: 4px solid #7c3aed;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 18px;
        }
        .evidence-title { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #7c3aed; letter-spacing: 0.8px; margin-bottom: 6px; }
        .evidence-row { font-size: 9px; color: #334155; margin-bottom: 3px; }
        .evidence-row strong { color: #0f172a; }
        .evidence-hash {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 4px 8px;
            margin-top: 4px;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 7.5px;
            color: #0f172a;
            word-break: break-all;
        }

        .section-title { font-size: 10.5px; font-weight: bold; text-transform: uppercase; color: #7c3aed; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-top: 18px; margin-bottom: 10px; letter-spacing: 0.8px; }

        .signers-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 9.5px; }
        .signers-table th { background: #f1f5f9; color: #475569; font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; padding: 6px 8px; border: 1px solid #e2e8f0; text-align: left; }
        .signers-table td { padding: 6px 8px; border: 1px solid #e2e8f0; vertical-align: middle; }
        .status-badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 7.5px; font-weight: bold; text-transform: uppercase; }
        .status-signed { background: #dcfce7; color: #15803d; }
        .status-pending { background: #fef3c7; color: #b45309; }

        .legal-notice {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 8px 10px;
            margin-top: 18px;
            font-size: 7px;
            color: #64748b;
            line-height: 1.4;
            text-align: justify;
        }

        .footer {
            position: fixed;
            bottom: -1.8cm;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #94a3b8;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table width="100%">
            <tr>
                <td style="text-align: left; vertical-align: middle;">
                    <div class="logo-text">sientia<span class="dot">.</span><span class="suffix">MTX</span></div>
                    <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">Registro Electrónico de Acuerdos y Evidencias de Firma</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <div class="doc-type">Recibo Oficial de Firma de Acuerdo</div>
                    <div class="doc-id">Acuerdo #{{ $activity->id }} &bull; {{ $team->name }}</div>
                    <div class="doc-id" style="color: #7c3aed; font-weight: bold;">CSV: {{ $csv }}</div>
                </td>
            </tr>
        </table>
    </div>

    <h1 class="main-title">{{ $activity->title }}</h1>

    <div class="evidence-card">
        <div class="evidence-title">Acreditación de Integridad y Huella Criptográfica</div>
        <table width="100%">
            <tr>
                <td style="width: 78%; vertical-align: top;">
                    <div class="evidence-row">
                        <strong>Acuerdo:</strong> {{ $activity->title }}
                    </div>
                    <div class="evidence-row">
                        <strong>Equipo / Organización:</strong> {{ $team->name }}
                    </div>
                    <div class="evidence-row">
                        <strong>Fecha de emisión del recibo:</strong> {{ now()->format('d/m/Y H:i:s') }}
                    </div>
                    <div class="evidence-row">
                        <strong>Modalidad del documento:</strong>
                        @if($signatureSource === 'attachments')
                            Firma directa sobre PDF(s) adjunto(s) ({{ count($sourceAttachmentsInfo) }} {{ count($sourceAttachmentsInfo) === 1 ? 'archivo' : 'archivos' }})
                        @else
                            Documento PDF generado desde los Términos del Acuerdo
                        @endif
                    </div>
                    @if($signatureSource === 'attachments' && !empty($sourceAttachmentsInfo))
                        <div style="margin: 3px 0 4px 10px; font-size: 8px; color: #334155;">
                            @foreach($sourceAttachmentsInfo as $srcIdx => $srcInfo)
                                <div style="margin-bottom: 2px;">
                                    {{ $srcIdx + 1 }}. <strong>{{ $srcInfo['file_name'] ?? 'Documento.pdf' }}</strong>
                                    @if(!empty($srcInfo['sha256']))
                                        <span style="color: #64748b; font-family: 'DejaVu Sans Mono', monospace; font-size: 6.5px;">[SHA-256 origen: {{ substr($srcInfo['sha256'], 0, 16) }}...]</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if(!empty($signedDocName))
                        <div class="evidence-row">
                            <strong>Archivo Firmado:</strong> {{ $signedDocName }}
                            @if(!empty($signedDocSize))
                                <span style="color: #94a3b8;">({{ round($signedDocSize / 1024, 1) }} KB)</span>
                            @endif
                        </div>
                    @endif
                    <div class="evidence-row" style="margin-top: 4px;">
                        <strong>Huella Criptográfica SHA-256 del PDF Firmado:</strong>
                        <div class="evidence-hash">{{ $signedDocHash }}</div>
                    </div>
                </td>
                <td style="width: 22%; text-align: center; vertical-align: middle; padding-left: 8px;">
                    @if(!empty($qrSvg))
                        <img src="data:image/svg+xml;base64,{{ $qrSvg }}" style="width: 78px; height: 78px; border: 1px solid #cbd5e1; padding: 3px; background: #ffffff; border-radius: 4px;">
                        <div style="font-size: 6.5px; color: #64748b; margin-top: 3px; font-family: monospace;">{{ $csv }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Registro de Firmantes y Sellos Temporales</div>
    <table class="signers-table">
        <thead>
            <tr>
                <th style="width: 30%;">Firmante</th>
                <th style="width: 28%;">Correo Electrónico</th>
                <th style="width: 14%;">Tipo</th>
                <th style="width: 12%;">Estado</th>
                <th style="width: 16%;">Fecha y Hora</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allSigners as $signer)
                <tr>
                    <td><strong>{{ $signer['name'] }}</strong></td>
                    <td>{{ $signer['email'] ?: '—' }}</td>
                    <td>{{ $signer['scope'] }}</td>
                    <td>
                        @if(!empty($signer['signed_at']))
                            <span class="status-badge status-signed">Firmado</span>
                        @else
                            <span class="status-badge status-pending">Pendiente</span>
                        @endif
                    </td>
                    <td>
                        @if(!empty($signer['signed_at']))
                            {{ \Carbon\Carbon::parse($signer['signed_at'])->format('d/m/Y H:i:s') }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8; font-style: italic;">No hay firmantes registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="legal-notice">
        <strong>Constancia de Integridad y Validez:</strong> El presente recibo acredita que el documento referenciado arriba (identificado unívocamente por su huella criptográfica SHA-256 y código CSV <strong>{{ $csv }}</strong>) ha sido sometido al procedimiento de firma electrónica en la plataforma Sientia MTX en la fecha y hora indicadas para cada interviniente. Cualquier alteración en el archivo PDF firmado invalidará la coincidencia de la huella SHA-256 aquí certificada.
    </div>

    <div class="footer">
        Sientia MTX &bull; Recibo Oficial de Firma de Acuerdo #{{ $activity->id }} &bull; CSV: {{ $csv }}
    </div>
</body>
</html>
