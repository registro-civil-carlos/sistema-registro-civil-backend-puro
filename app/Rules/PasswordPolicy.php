<?php
namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class PasswordPolicy implements Rule
{
    /**
     * Determine if the password passes the policy.
     */
    public function passes($attribute, $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        // Longitud mínima
        if (strlen($value) < 12) {
            return false;
        }
        // Comprobaciones de complejidad
        if (!preg_match('/(?=.*[a-z])/', $value)) {
            return false;
        }
        if (!preg_match('/(?=.*[A-Z])/', $value)) {
            return false;
        }
        if (!preg_match('/(?=.*\\d)/', $value)) {
            return false;
        }
        if (!preg_match('/(?=.*[@$!%*?&_-])/', $value)) {
            return false;
        }
        return true;
    }

    /**
     * Get the validation error message.
     */
    public function message(): string
    {
        return 'La contraseña debe tener al menos 12 caracteres, una mayúscula, una minúscula, un número y un carácter especial (@$!%*?&_-).';
    }
}
