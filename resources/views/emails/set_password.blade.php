<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Establecer Contraseña - Sistema Nacional de Registro Civil</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">✅ ¡Solicitud Aprobada!</h1>
            <p style="color: #e0e0e0; margin: 10px 0 0 0;">Sistema Nacional de Registro Civil</p>
        </div>

        <div style="background: white; padding: 30px; border: 1px solid #e0e0e0;">
            <h2 style="color: #333; margin-top: 0;">¡Felicitaciones {{ $nombre }}!</h2>
            
            <p>Tu solicitud de registro ha sido aprobada por un administrador. El siguiente paso es establecer una contraseña segura para tu cuenta.</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $url }}" 
                   style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                          color: white; 
                          padding: 15px 30px; 
                          text-decoration: none; 
                          border-radius: 5px; 
                          font-weight: bold; 
                          display: inline-block;">
                    🔐 ESTABLECER CONTRASEÑA
                </a>
            </div>

            <p>Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:</p>
            <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; word-break: break-all; font-family: monospace;">
                {{ $url }}
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #495057;">🔒 Seguridad</h3>
                <ul style="padding-left: 20px;">
                    <li>Este enlace expirará en <strong>24 horas</strong></li>
                    <li>Asegúrate de elegir una contraseña fuerte (mínimo 12 caracteres)</li>
                </ul>
            </div>

            <p style="margin-top: 30px;">
                <strong>¿No solicitaste este registro?</strong><br>
                Si recibiste este correo por error, por favor ignóralo y contáctanos si es necesario.
            </p>
        </div>

        <div style="background: #333; color: #ccc; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px;">
            <p>&copy; 2025 Registro Civil Nacional. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
