<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Cuestionarios psicológicos asignados</title>
    </head>
    <body style="margin: 0; padding: 0; background-color: #f4f4f5; font-family: Arial, Helvetica, sans-serif; color: #18181b;">
        <div style="max-width: 600px; margin: 0 auto; padding: 32px 16px;">
            <div style="background-color: #ffffff; border-radius: 12px; padding: 32px; border: 1px solid #e4e4e7;">
                <h1 style="font-size: 20px; margin: 0 0 8px;">Cuestionarios psicológicos asignados</h1>

                <p style="font-size: 14px; line-height: 1.6; margin: 0 0 16px;">
                    Hola {{ $evaluation->worker?->fullName() }},
                </p>

                <p style="font-size: 14px; line-height: 1.6; margin: 0 0 24px;">
                    Se han asignado los siguientes cuestionarios correspondientes a la evaluación
                    <strong>{{ $evaluation->code }}</strong>. Cada enlace es personal y tiene una vigencia de
                    <strong>24 horas</strong> desde su creación.
                </p>

                @foreach ($links as $link)
                    <div style="border: 1px solid #e4e4e7; border-radius: 10px; padding: 16px; margin-bottom: 12px;">
                        <div style="font-size: 15px; font-weight: bold; margin-bottom: 4px;">
                            {{ $link->item->type?->name }}
                        </div>
                        <div style="font-size: 12px; color: #71717a; margin-bottom: 12px;">
                            {{ $link->item->type?->code }} · {{ $link->item->type?->questionnaire?->title }}
                        </div>
                        <a
                            href="{{ $link->url() }}"
                            style="display: inline-block; background-color: #18181b; color: #ffffff; text-decoration: none; font-size: 14px; padding: 10px 18px; border-radius: 8px;"
                        >
                            Responder cuestionario
                        </a>
                        <div style="font-size: 11px; color: #a1a1aa; margin-top: 10px;">
                            Vence el {{ $link->expires_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                @endforeach

                <p style="font-size: 12px; line-height: 1.6; color: #71717a; margin: 24px 0 0;">
                    Si no reconoces esta asignación, comunícate con el área de Recursos Humanos de tu empresa.
                </p>
            </div>
        </div>
    </body>
</html>
