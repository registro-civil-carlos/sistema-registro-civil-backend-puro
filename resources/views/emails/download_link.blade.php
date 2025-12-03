<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Enlace de Descarga - Registro Civil Nacional</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">Registro Civil Nacional</h1>
            <p style="color: #e0e0e0; margin: 10px 0 0 0;">Sistema Oficial de Registro Civil</p>
        </div>

        <div style="background: white; padding: 30px; border: 1px solid #e0e0e0;">
            <h2 style="color: #333; margin-top: 0;">¡Pago Confirmado!</h2>

            <p>Gracias por utilizar nuestros servicios. Su documento está listo para descarga.</p>

            <p><strong>Tipo de documento:</strong> {{ $documentType }}</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $downloadUrl }}"
                   style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                          color: white;
                          padding: 15px 30px;
                          text-decoration: none;
                          border-radius: 5px;
                          font-weight: bold;
                          display: inline-block;">
                    📄 Descargar Documento
                </a>
            </div>

            <p>O también puedes copiar y pegar el siguiente enlace en tu navegador:</p>
            <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; word-break: break-all; font-family: monospace;">
                {{ $downloadUrl }}
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #555;">🔒 Información Importante</h3>
                <ul style="padding-left: 20px;">
                    <li>Este enlace es válido por 24 horas</li>
                    <li>Solo puede ser utilizado una vez</li>
                    <li>Por seguridad, no comparta este enlace</li>
                </ul>
            </div>

            <p style="margin-top: 30px;">
                <strong>¿Necesitas ayuda?</strong><br>
                Contáctanos: soporte@registrocivil.gob<br>
                Teléfono: +51 XXX XXX XXX
            </p>
        </div>

        <div style="background: #333; color: #ccc; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px;">
            <p>&copy; 2025 Registro Civil Nacional. Todos los derechos reservados.</p>
            <p>Este es un email automático, por favor no respondas.</p>
        </div>
    </div>
</body>
</html>