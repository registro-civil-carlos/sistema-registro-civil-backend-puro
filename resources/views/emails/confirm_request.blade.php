<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Confirme su Solicitud de Registro - Registro Civil Nacional</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">Registro Civil Nacional</h1>
            <p style="color: #e0e0e0; margin: 10px 0 0 0;">Sistema Oficial de Registro Civil</p>
        </div>

        <div style="background: white; padding: 30px; border: 1px solid #e0e0e0;">
            <h2 style="color: #333; margin-top: 0;">¡Confirme su Solicitud de Registro!</h2>

            <p>Gracias por iniciar el proceso de registro en el Sistema Nacional de Registro Civil. Para continuar con su solicitud, necesitamos confirmar que este email es válido.</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $confirmUrl }}"
                   style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                          color: white;
                          padding: 15px 30px;
                          text-decoration: none;
                          border-radius: 8px;
                          font-weight: bold;
                          display: inline-block;
                          box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);">
                    ✅ Confirmar Mi Solicitud
                </a>
            </div>

            <p>O también puede copiar y pegar el siguiente enlace en su navegador:</p>
            <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; word-break: break-all; font-family: monospace; border: 1px solid #e0e0e0;">
                {{ $confirmUrl }}
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #fef3c7; border-radius: 5px; border-left: 4px solid #f59e0b;">
                <h3 style="margin-top: 0; color: #92400e;">⏰ Importante</h3>
                <ul style="padding-left: 20px; color: #92400e;">
                    <li>Este enlace expirará en <strong>15 minutos</strong></li>
                    <li>No comparta este email con nadie</li>
                    <li>Si no solicitó este registro, ignore este email</li>
                </ul>
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #0c4a6e;">📋 Próximos Pasos</h3>
                <ol style="padding-left: 20px; color: #0c4a6e;">
                    <li>Haga clic en el botón de confirmación</li>
                    <li>Su solicitud será revisada por un administrador</li>
                    <li>Recibirá un email cuando sea aprobada</li>
                    <li>Podrá establecer su contraseña y acceder al sistema</li>
                </ol>
            </div>

            <p style="margin-top: 30px;">
                <strong>¿Necesita ayuda?</strong><br>
                Contáctenos: soporte@registrocivil.gob<br>
                Teléfono: +51 XXX XXX XXX
            </p>
        </div>

        <div style="background: #333; color: #ccc; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px;">
            <p>&copy; 2025 Registro Civil Nacional. Todos los derechos reservados.</p>
            <p>Este es un email automático, por favor no responda.</p>
        </div>
    </div>
</body>
</html>