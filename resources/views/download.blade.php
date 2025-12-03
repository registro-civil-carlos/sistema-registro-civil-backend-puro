<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Descargar Documento - Registro Civil Nacional</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 400px;
        }
        .btn {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background-color: #218838;
        }
        .btn:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container" id="container">
        @if($valid)
            <h1>Documento Listo para Descargar</h1>
            <p>Tu {{ $document_type }} está listo.</p>
            <button id="downloadBtn" class="btn">Descargar PDF</button>
            <p id="status" style="margin-top: 10px;"></p>
        @else
            <h1 class="error">Enlace No Válido</h1>
            <p class="error">{{ $error }}</p>
        @endif
    </div>

    @if($valid)
    <script>
        document.getElementById('downloadBtn').addEventListener('click', async function() {
            const btn = this;
            const status = document.getElementById('status');
            const container = document.getElementById('container');

            btn.disabled = true;
            btn.textContent = 'Descargando...';
            status.textContent = 'Procesando descarga...';
            status.className = '';

            try {
                const response = await fetch('/api/download-document/{{ $token }}', {
                    method: 'GET',
                });

                if (response.ok) {
                    const blob = await response.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'documento_completo.pdf';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    // Cambiar contenido después de descarga
                    container.innerHTML = `
                        <h1 class="success">Descarga Exitosa</h1>
                        <p class="success">✅ Tu documento ha sido descargado correctamente.</p>
                    `;
                } else {
                    const errorData = await response.json();
                    status.textContent = errorData.error || 'Error al descargar';
                    status.className = 'error';
                    btn.disabled = false;
                    btn.textContent = 'Descargar PDF';
                }
            } catch (error) {
                status.textContent = 'Error de conexión';
                status.className = 'error';
                btn.disabled = false;
                btn.textContent = 'Descargar PDF';
            }
        });
    </script>
    @endif
</body>
</html>