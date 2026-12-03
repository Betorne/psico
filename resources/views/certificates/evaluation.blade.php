<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Certificado {{ $evaluation->certificate_code }} - PsicoEval</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                padding: 32px 16px;
                background: #e4e4e7;
                color: #18181b;
                font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
                font-size: 13px;
                line-height: 1.5;
            }
            .certificate {
                position: relative;
                max-width: 900px;
                margin: 0 auto;
                background: #ffffff;
                border: 1px solid #d4d4d8;
                border-radius: 16px;
                padding: 48px;
                box-shadow: 0 20px 45px rgba(24, 24, 27, .12);
            }
            .certificate::before {
                content: "";
                position: absolute;
                inset: 16px;
                border: 1px solid #e4e4e7;
                border-radius: 10px;
                pointer-events: none;
            }
            .content { position: relative; z-index: 1; }
            .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
            .brand { display: flex; align-items: center; gap: 12px; }
            .brand-mark {
                display: flex;
                width: 44px;
                height: 44px;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
                background: #18181b;
                color: #ffffff;
                font-size: 20px;
                font-weight: 700;
            }
            .brand-name { font-size: 18px; font-weight: 700; letter-spacing: -.02em; }
            .brand-subtitle { font-size: 11px; color: #71717a; text-transform: uppercase; letter-spacing: .12em; }
            .cert-meta { text-align: right; font-size: 11px; color: #71717a; }
            .cert-code { color: #18181b; font-size: 13px; font-weight: 700; letter-spacing: .04em; }
            .divider { height: 1px; background: #e4e4e7; margin: 28px 0; }
            .title { text-align: center; margin: 32px 0 8px; }
            .title h1 {
                margin: 0;
                font-size: 24px;
                letter-spacing: .18em;
                text-transform: uppercase;
            }
            .title p { margin: 8px 0 0; color: #71717a; font-size: 12px; letter-spacing: .08em; text-transform: uppercase; }
            .intro { max-width: 700px; margin: 24px auto 0; text-align: center; font-size: 14px; }
            .intro strong { font-weight: 700; }
            .data-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px 24px;
                margin-top: 32px;
                padding: 20px;
                background: #fafafa;
                border: 1px solid #e4e4e7;
                border-radius: 12px;
            }
            .data-label { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #71717a; }
            .data-value { font-size: 13px; font-weight: 600; margin-top: 2px; }
            h2 { font-size: 14px; margin: 32px 0 12px; }
            table { width: 100%; border-collapse: collapse; }
            th {
                padding: 8px 10px;
                text-align: left;
                font-size: 10px;
                text-transform: uppercase;
                letter-spacing: .08em;
                color: #71717a;
                background: #fafafa;
                border-bottom: 1px solid #e4e4e7;
            }
            td { padding: 9px 10px; border-bottom: 1px solid #f0f0f1; vertical-align: top; }
            td.center { text-align: center; }
            .badge {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 999px;
                background: #dcfce7;
                color: #166534;
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .04em;
            }
            .summary {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 24px;
                margin-top: 28px;
                padding: 20px;
                border: 1px solid #e4e4e7;
                border-radius: 12px;
                background: #fafafa;
            }
            .summary-label { font-size: 11px; text-transform: uppercase; letter-spacing: .1em; color: #71717a; }
            .summary-value { font-size: 28px; font-weight: 700; }
            .summary-total { font-size: 12px; color: #71717a; }
            .interpretation { margin-top: 28px; }
            .interpretation-box {
                padding: 16px 20px;
                border-left: 3px solid #18181b;
                background: #fafafa;
                border-radius: 0 10px 10px 0;
                white-space: pre-line;
            }
            .validated { margin-top: 12px; font-size: 11px; color: #71717a; }
            .signatures { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 48px; margin-top: 64px; }
            .signature { text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: flex-end; }
            .signature-image { display: block; max-height: 64px; max-width: 220px; margin: 0 auto 8px; object-fit: contain; }
            .signature-line { border-top: 1px solid #71717a; padding-top: 8px; font-size: 11px; font-weight: 700; }
            .signature-role { font-size: 10px; color: #71717a; margin-top: 2px; }
            .signature-contact { font-size: 10px; color: #a1a1aa; margin-top: 2px; }
            .footer {
                margin-top: 40px;
                padding-top: 16px;
                border-top: 1px solid #e4e4e7;
                display: flex;
                justify-content: space-between;
                gap: 16px;
                font-size: 10px;
                color: #a1a1aa;
            }
            .print-button {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10;
                border: 0;
                border-radius: 10px;
                background: #18181b;
                color: #ffffff;
                padding: 10px 16px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 8px 20px rgba(24, 24, 27, .2);
            }
            @media print {
                body { background: #ffffff; padding: 0; }
                .certificate { max-width: none; margin: 0; border: none; border-radius: 0; box-shadow: none; padding: 28px; }
                .certificate::before { inset: 10px; }
                .print-button { display: none; }
                .signatures { margin-top: 48px; }
                @page { margin: 12mm; }
            }
        </style>
    </head>
    <body>
        <button class="print-button" onclick="window.print()">Imprimir / Guardar PDF</button>

        <div class="certificate">
            <div class="content">
                <div class="top">
                    <div class="brand">
                        <div class="brand-mark">P</div>
                        <div>
                            <div class="brand-name">PsicoEval</div>
                            <div class="brand-subtitle">Evaluación psicológica organizacional</div>
                        </div>
                    </div>

                    <div class="cert-meta">
                        <div class="cert-code">{{ $evaluation->certificate_code }}</div>
                        <div>Emitido el {{ $evaluation->certificate_issued_at?->format('d/m/Y H:i') }}</div>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="title">
                    <h1>Certificado de Validación Psicológica</h1>
                    <p>Evaluación de competencias y salud psicológica</p>
                </div>

                <p class="intro">
                    Se certifica que el trabajador <strong>{{ $evaluation->worker?->fullName() }}</strong>,
                    identificado con {{ $evaluation->worker?->document_type }}
                    <strong>{{ $evaluation->worker?->document_number }}</strong>,
                    perteneciente a la empresa <strong>{{ $evaluation->company?->name }}</strong>,
                    ocupando el cargo de <strong>{{ $evaluation->jobPosition?->name ?? 'No especificado' }}</strong>,
                    ha completado y validado satisfactoriamente las pruebas psicológicas correspondientes a la evaluación
                    <strong>{{ $evaluation->code }}</strong>.
                </p>

                <div class="data-grid">
                    <div>
                        <div class="data-label">Empresa</div>
                        <div class="data-value">{{ $evaluation->company?->name }}</div>
                    </div>
                    <div>
                        <div class="data-label">Trabajador</div>
                        <div class="data-value">{{ $evaluation->worker?->fullName() }}</div>
                    </div>
                    <div>
                        <div class="data-label">Documento</div>
                        <div class="data-value">{{ $evaluation->worker?->document_type }} {{ $evaluation->worker?->document_number }}</div>
                    </div>
                    <div>
                        <div class="data-label">Cargo</div>
                        <div class="data-value">{{ $evaluation->jobPosition?->name ?? 'No especificado' }}</div>
                    </div>
                    <div>
                        <div class="data-label">Batería aplicada</div>
                        <div class="data-value">{{ $evaluation->group?->name ?? 'No especificada' }}</div>
                    </div>
                    <div>
                        <div class="data-label">Fecha de evaluación</div>
                        <div class="data-value">{{ $evaluation->completed_at?->format('d/m/Y') ?? $evaluation->created_at->format('d/m/Y') }}</div>
                    </div>
                </div>

                <h2>Pruebas psicológicas aplicadas</h2>

                <table>
                    <thead>
                        <tr>
                            <th>Prueba</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th>Puntaje</th>
                            <th>Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluation->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->type?->name }}</strong>
                                    <div style="font-size: 10px; color: #71717a;">{{ $item->type?->code }}</div>
                                </td>
                                <td>{{ $item->type?->category }}</td>
                                <td><span class="badge">{{ $item->status->label() }}</span></td>
                                <td class="center">{{ $item->score !== null ? number_format((float) $item->score, 2) : '—' }}</td>
                                <td>{{ $item->result ?: 'Sin observaciones registradas.' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="summary">
                    <div>
                        <div class="summary-label">Resultado de los cuestionarios</div>
                        <div class="summary-total">Suma de todos los cuestionarios respondidos en esta evaluación.</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="summary-value">
                            {{ $evaluation->questionnaire_score !== null ? number_format((float) $evaluation->questionnaire_score, 2) : '—' }}
                        </div>
                        <div class="summary-total">
                            de {{ $evaluation->questionnaire_max_score !== null ? number_format((float) $evaluation->questionnaire_max_score, 2) : '—' }} puntos posibles
                        </div>
                    </div>
                </div>

                <div class="interpretation">
                    <h2 style="margin-top: 0;">Interpretación del psicólogo</h2>
                    <div class="interpretation-box">{{ $evaluation->psychologist_notes ?: 'Sin interpretación registrada.' }}</div>
                    <div class="validated">
                        Validado por {{ $signer['name'] ?? 'el psicólogo responsable' }}
                        @if (filled($signer['license_number'] ?? null))
                            (Reg. {{ $signer['license_number'] }})
                        @endif
                        el {{ $evaluation->psychologist_evaluated_at?->format('d/m/Y H:i') }}.
                    </div>
                </div>

                <div class="signatures">
                    <div class="signature">
                        @if (filled($signer['signature_url'] ?? null))
                            <img src="{{ $signer['signature_url'] }}" alt="Firma digital" class="signature-image">
                        @endif
                        <div class="signature-line">{{ $signer['name'] ?? 'Psicólogo responsable' }}</div>
                        <div class="signature-role">
                            {{ filled($signer['professional_title'] ?? null) ? $signer['professional_title'] : 'Psicólogo responsable' }}
                            @if (filled($signer['license_number'] ?? null))
                                · Reg. {{ $signer['license_number'] }}
                            @endif
                        </div>
                        @if (filled($signer['institution'] ?? null))
                            <div class="signature-contact">{{ $signer['institution'] }}</div>
                        @endif
                        @if (filled($signer['email'] ?? null) || filled($signer['phone'] ?? null))
                            <div class="signature-contact">
                                {{ collect([$signer['email'] ?? null, $signer['phone'] ?? null])->filter()->implode(' · ') }}
                            </div>
                        @endif
                    </div>
                    <div class="signature">
                        <div class="signature-line">Representante de la empresa</div>
                        <div class="signature-role">{{ $evaluation->company?->name }}</div>
                    </div>
                </div>

                <div class="footer">
                    <div>
                        Certificado {{ $evaluation->certificate_code }} · Evaluación {{ $evaluation->code }}
                    </div>
                    <div>
                        Documento generado electrónicamente por PsicoEval
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
