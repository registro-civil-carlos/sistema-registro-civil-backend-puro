<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Solicitud en Revisión - Registro Civil Nacional</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">Registro Civil Nacional</h1>
            <p style="color: #e0e0e0; margin: 10px 0 0 0;">Sistema Oficial de Registro Civil</p>
        </div>

        <div style="background: white; padding: 30px; border: 1px solid #e0e0e0;">
            <h2 style="color: #333; margin-top: 0;">Su solicitud está en revisión</h2>
            
            <p>Estimado usuario,</p>
            
            <p>Su solicitud de registro ha sido recibida y está siendo revisada por nuestro equipo de verificación.</p>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;">
                <h3 style="margin-top: 0; color: #555;">📋 Datos de su Solicitud:</h3>
                <ul style="padding-left: 20px;">
                    <li><strong>DNI:</strong> {{ $details['dni'] }}</li>
                    <li><strong>Email:</strong> {{ $details['email'] }}</li>
                    <li><strong>Teléfono:</strong> {{ $details['telefono'] }}</li>
                    <li><strong>Fecha de Solicitud:</strong> {{ $details['fecha_solicitud'] }}</li>
                    <li><strong>Tipo de Registro:</strong> Manual (Requerida aprobación administrativa)</li>
                </ul>
            </div>

            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 20px 0;">
                <h3 style="margin-top: 0; color: #856404;">⏰ Próximos Pasos:</h3>
                <ol style="padding-left: 20px;">
                    <li>Un administrador revisará su solicitud en un máximo de <strong>15 minutos</strong></li>
                    <li>Recibirá un email con el resultado de la revisión</li>
                    <li>Si es aprobada, podrá continuar con el proceso de registro</li>
                    <li>Si requiere información adicional, le contactaremos</li>
                </ol>
            </div>

            <div style="text-align: center; margin: 30px 0;">
                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 15px 30px; border-radius: 5px; font-weight: bold; display: inline-block;">
                    📝 Estado Actual: En Revisión
                </div>
            </div>

            <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                <h3 style="margin-top: 0; color: #555;">🔒 Información de Seguridad</h3>
                <ul style="padding-left: 20px;">
                    <li>Su solicitud está siendo procesada de forma segura</li>
                    <li>Todos los datos están protegidos según ley de protección de datos personales</li>
                    <li>El proceso de revisión puede tomar hasta 15 minutos hábiles</li>
                    <li>Recibirá una respuesta por email sin importar el resultado</li>
                </ul>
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