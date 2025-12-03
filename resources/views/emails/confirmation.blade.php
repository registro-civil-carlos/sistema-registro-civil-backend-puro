<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Email - Sistema Nacional de Registro Civil</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 500px;
            width: 90%;
            text-align: center;
        }
        .success-icon {
            color: #10b981;
            font-size: 64px;
            margin-bottom: 20px;
        }
        .error-icon {
            color: #ef4444;
            font-size: 64px;
            margin-bottom: 20px;
        }
        h1 {
            color: #1f2937;
            margin-bottom: 16px;
            font-size: 28px;
        }
        .message {
            color: #6b7280;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: transform 0.2s ease;
        }
        .button:hover {
            transform: translateY(-2px);
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #9ca3af;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        @if($success)
            <div class="success-icon">✓</div>
            <h1>¡Confirmación Exitosa!</h1>
        @else
            <div class="error-icon">✕</div>
            <h1>Confirmación Fallida</h1>
        @endif

        <div class="message">
            {{ $message }}
        </div>

        @if(!$success)
            <a href="{{ url('/') }}" class="button">Ir al Inicio</a>
        @endif

        <div class="footer">
            <p>Sistema Nacional de Registro Civil</p>
            <p>Si tiene alguna duda, contacte al soporte técnico.</p>
        </div>
    </div>
</body>
</html>