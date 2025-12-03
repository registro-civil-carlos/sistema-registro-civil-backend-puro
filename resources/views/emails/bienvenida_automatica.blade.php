<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>¡Bienvenido al Sistema Nacional de Registro Civil!</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">🎉 ¡Bienvenido!</h1>
            <p style="color: #e0e0e0; margin: 10px 0 0 0;">Sistema Nacional de Registro Civil</p>
        </div>

        <div style="background: white; padding: 30px; border: 1px solid #e0e0e0;">
            <h2 style="color: #333; margin-top: 0;">¡Bienvenido {{ $details['nombre'] }}!</h2>
            
            <p>Tu registro ha sido creado exitosamente en el Sistema Nacional de Registro Civil. Para activar tu cuenta, haz clic en el botón de abajo:</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $verificationUrl }}" 
                   style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                          color: white; 
                          padding: 15px 30px; 
                          text-decoration: none; 
                          border-radius: 5px; 
                          font-weight: bold; 
                          display: inline-block;">
                    ✅ ACTIVAR CUENTA
                </a>
            </div>

            <p>O también puedes copiar y pegar el siguiente enlace en tu navegador:</p>
            <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; word-break: break-all; font-family: monospace;">
                {{ $verificationUrl }}
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #e8f5e8; border-radius: 5px; border-left: 4px solid #4caf50;">
                <h3 style="margin-top: 0; color: #2e7d32;">✅ Información de tu Cuenta</h3>
                <ul style="padding-left: 20px;">
                    <li><strong>DNI:</strong> {{ $details['dni'] }}</li>
                    <li><strong>Email:</strong> {{ $user->email }}</li>
                    <li><strong>Tipo de Registro:</strong> Automático con DNI verificado</li>
                    <li><strong>Modo de Acceso:</strong> Ciudadano (predeterminado)</li>
                </ul>
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #495057;">🔒 Seguridad Importante</h3>
                <ul style="padding-left: 20px;">
                    <li>Este enlace expirará en <strong>24 horas</strong></li>
                    <li>No compartas este email con nadie</li>
                    <li>Si no solicitaste este registro, ignora este mensaje</li>
                    <li>Tu cuenta está protegida con cifrado de extremo a extremo</li>
                </ul>
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #e3f2fd; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #1565c0;">🚀 Próximos Pasos</h3>
                <ol style="padding-left: 20px;">
                    <li>Activa tu cuenta haciendo clic en el botón</li>
                    <li>Inicia sesión con tu email y contraseña</li>
                    <li>Accede a todos los servicios del Registro Civil</li>
                    <li>Podrás cambiar a modo administrativo si te lo autorizan</li>
                </ol>
            </div>

            <p style="margin-top: 30px;">
                <strong>¿Necesitas ayuda?</strong><br>
                Contáctanos: soporte@registrocivil.gob<br>
                Teléfono: +51 XXX XXX XXX
            </p>
        </div>

        <div style="background: #333; color: #ccc; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px;">
            <p>&copy; 2025 Registro Civil Nacional. Todos los derechos reservados.</p>
            <p>Este es un email automático, por favor no responder.</p>
        </div>
    </div>
</body>
</html>