<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\EncryptException;
use Illuminate\Contracts\Encryption\DecryptException;

class EncryptionService
{
    private $cipher = 'AES-256-CBC';

    // Diferentes claves para diferentes tipos de datos
    private $keyMappings;

    public function __construct()
    {
        // Inicializar el array en el constructor para evitar problemas de sintaxis
        $this->keyMappings = [
            'dni' => null,
            'name' => null,
            'email' => null,
            'phone' => null,
            'document' => null,
            'photo' => null,
            '2fa' => null,
            'recovery' => null,
            'default' => null,
        ];
    }

    private function initializeKeysIfNeeded(): void
    {
        // Solo inicializar si no se han inicializado aún
        if ($this->keyMappings['default'] !== null) {
            return;
        }

        // Inicializar claves diferentes para cada tipo de dato
        $this->initializeKeys();
    }

    private function initializeKeys(): void
    {
        // Usar diferentes partes de la clave principal o generar claves específicas
        $mainKey = config('app.encryption_key');

        if (empty($mainKey)) {
            // Durante migraciones o en ciertos contextos, la configuración puede no estar disponible
            // En lugar de fallar inmediatamente, usamos la clave APP_KEY como fallback
            $mainKey = config('app.key');

            // Si tampoco está disponible, lanzamos una excepción más específica
            if (empty($mainKey)) {
                throw new \Exception('No se encontró la clave de cifrado principal ni la APP_KEY. Verifica tu archivo .env');
            }
        }

        // Remover prefijo 'base64:' si existe
        if (strpos($mainKey, 'base64:') === 0) {
            $mainKey = substr($mainKey, 7);
        }

        $decodedMainKey = base64_decode($mainKey);

        // Validar que la clave decodificada tenga el tamaño correcto para AES-256
        if (strlen($decodedMainKey) < 32) {
            throw new \Exception('La clave de encriptación debe tener al menos 32 bytes para AES-256');
        }

        // Crear claves derivadas para diferentes tipos de datos
        $this->keyMappings = [
            'dni' => $this->deriveKey($decodedMainKey, 'dni_key'),
            'name' => $this->deriveKey($decodedMainKey, 'name_key'),
            'email' => $this->deriveKey($decodedMainKey, 'email_key'),
            'phone' => $this->deriveKey($decodedMainKey, 'phone_key'),
            'document' => $this->deriveKey($decodedMainKey, 'document_key'),
            'photo' => $this->deriveKey($decodedMainKey, 'photo_key'),
            '2fa' => $this->deriveKey($decodedMainKey, '2fa_key'),
            'recovery' => $this->deriveKey($decodedMainKey, 'recovery_key'),
            'default' => $decodedMainKey,
        ];
    }

    private function deriveKey($baseKey, $salt): string
    {
        // Derivar una clave específica usando el base key y un salt único
        $derived = hash_pbkdf2('sha256', $baseKey, $salt, 10000, 32, true);
        return $derived;
    }

    /**
     * Obtener la clave correcta según el tipo de dato
     */
    private function getEncryptionKey(string $type): string
    {
        // Forzar inicialización si las claves no están listas
        $this->initializeKeysIfNeeded();

        // Verificar que el tipo existe y no es null
        if (!isset($this->keyMappings[$type]) || $this->keyMappings[$type] === null) {
            // Si no existe el tipo, usar la clave por defecto
            $type = 'default';
        }

        $key = $this->keyMappings[$type];

        // Verificación final para asegurar que no retornamos null
        if ($key === null) {
            throw new \Exception('No se pudo obtener la clave de encriptación para el tipo: ' . $type);
        }

        return $key;
    }

    /**
     * Cifrado seguro para diferentes tipos de datos
     */
    public function encrypt($value, string $type = 'default'): string
    {
        $this->initializeKeysIfNeeded();

        if (!is_string($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $key = $this->getEncryptionKey($type);
        $iv = random_bytes(16);
        $encryptedValue = openssl_encrypt($value, $this->cipher, $key, OPENSSL_RAW_DATA, $iv);

        if ($encryptedValue === false) {
            throw new EncryptException('No se pudo cifrar los datos del tipo: ' . $type);
        }

        $mac = hash_hmac('sha256', $iv . $encryptedValue, $key, true);

        $payload = [
            'iv' => base64_encode($iv),
            'value' => base64_encode($encryptedValue),
            'mac' => base64_encode($mac),
            'type' => $type
        ];

        $json = json_encode($payload);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new EncryptException('No se pudo codificar JSON para cifrado: ' . json_last_error_msg());
        }

        return base64_encode($json);
    }

    /**
     * Descifrado seguro
     */
    public function decrypt($payload)
    {
        $this->initializeKeysIfNeeded();

        $payload = $this->getJsonPayload($payload);

        $key = $this->getEncryptionKey($payload['type'] ?? 'default');

        $iv = base64_decode($payload['iv']);
        $value = base64_decode($payload['value']);

        $decrypted = openssl_decrypt($value, $this->cipher, $key, OPENSSL_RAW_DATA, $iv);

        if ($decrypted === false) {
            throw new DecryptException('No se pudo descifrar los datos.');
        }

        $result = json_decode($decrypted, true);
        return json_last_error() === JSON_ERROR_NONE ? $result : $decrypted;
    }

    /**
     * Generar hash seguro para búsquedas
     */
    public function generateSearchHash($value): string
    {
        $this->initializeKeysIfNeeded();
        return hash('sha256', $value . config('app.key'));
    }

    /**
     * Verificar integridad del payload
     */
    private function getJsonPayload($payload): array
    {
        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            throw new DecryptException('Payload no es base64 válido.');
        }

        $payloadData = json_decode($decoded, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new DecryptException('Payload no es un JSON válido.');
        }

        if (!$this->validPayload($payloadData)) {
            throw new DecryptException('El payload no es válido.');
        }

        if (!$this->validMac($payloadData)) {
            throw new DecryptException('El MAC no es válido.');
        }

        return $payloadData;
    }

    private function validPayload($payload): bool
    {
        if (!is_array($payload)) {
            return false;
        }

        if (!isset($payload['iv'], $payload['value'], $payload['mac'])) {
            return false;
        }

        $iv = base64_decode($payload['iv'], true);
        return $iv !== false && strlen($iv) === 16;
    }

    private function validMac(array $payload): bool
    {
        // Obtener la clave correspondiente al tipo de dato
        $type = $payload['type'] ?? 'default';
        $key = $this->getEncryptionKey($type);

        // Validar los datos antes de calcular el MAC
        $iv = base64_decode($payload['iv']);
        $value = base64_decode($payload['value']);
        $payloadMac = base64_decode($payload['mac']);

        if ($iv === false || $value === false || $payloadMac === false) {
            return false;
        }

        $calculated = hash_hmac('sha256', $iv . $value, $key, true);

        return hash_equals($calculated, $payloadMac);
    }
}
