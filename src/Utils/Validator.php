<?php
/**
 * Clase Validator
 * Proporciona validación de datos de entrada
 */

declare(strict_types=1);

namespace App\Utils;

class Validator
{
    private array $errors = [];
    private array $data = [];
    private array $rules = [];
    private array $messages = [];

    /**
     * Mensajes de error por defecto
     */
    private array $defaultMessages = [
        'required' => 'El campo :field es obligatorio',
        'email' => 'El campo :field debe ser un correo electrónico válido',
        'min' => 'El campo :field debe tener al menos :param caracteres',
        'max' => 'El campo :field no debe exceder :param caracteres',
        'match' => 'El campo :field no coincide con :param',
        'alpha' => 'El campo :field solo debe contener letras',
        'alphanumeric' => 'El campo :field solo debe contener letras y números',
        'numeric' => 'El campo :field debe ser numérico',
        'unique' => 'El :field ya está en uso',
        'password' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número',
        'username' => 'El nombre de usuario solo puede contener letras, números y guiones bajos'
    ];

    /**
     * Constructor
     */
    public function __construct(array $data = [], array $rules = [])
    {
        $this->data = $this->sanitize($data);
        $this->rules = $rules;
    }

    /**
     * Crea una nueva instancia del validador
     */
    public static function make(array $data, array $rules, array $messages = []): self
    {
        $validator = new self($data, $rules);
        $validator->messages = $messages;
        return $validator;
    }

    /**
     * Ejecuta la validación
     */
    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $rules) {
            $rulesArray = is_string($rules) ? explode('|', $rules) : $rules;
            
            foreach ($rulesArray as $rule) {
                $this->applyRule($field, $rule);
            }
        }

        return empty($this->errors);
    }

    /**
     * Aplica una regla de validación
     */
    private function applyRule(string $field, string $rule): void
    {
        $params = [];
        
        if (str_contains($rule, ':')) {
            [$rule, $paramString] = explode(':', $rule, 2);
            $params = explode(',', $paramString);
        }

        $value = $this->getValue($field);
        $methodName = 'validate' . ucfirst($rule);

        if (method_exists($this, $methodName)) {
            if (!$this->$methodName($value, $params, $field)) {
                $this->addError($field, $rule, $params);
            }
        }
    }

    /**
     * Obtiene el valor de un campo
     */
    private function getValue(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    /**
     * Agrega un error
     */
    private function addError(string $field, string $rule, array $params = []): void
    {
        $key = "{$field}.{$rule}";
        $message = $this->messages[$key] 
            ?? $this->defaultMessages[$rule] 
            ?? 'El campo :field es inválido';

        $message = str_replace(':field', $this->formatFieldName($field), $message);
        
        if (!empty($params)) {
            $message = str_replace(':param', $params[0], $message);
        }

        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        $this->errors[$field][] = $message;
    }

    /**
     * Formatea el nombre del campo para mensajes
     */
    private function formatFieldName(string $field): string
    {
        return str_replace('_', ' ', $field);
    }

    /**
     * Obtiene todos los errores
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Obtiene el primer error de un campo
     */
    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Obtiene el primer error de cualquier campo
     */
    public function first(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            if (!empty($fieldErrors)) {
                return $fieldErrors[0];
            }
        }
        return null;
    }

    /**
     * Verifica si hay errores
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Obtiene los datos validados
     */
    public function validated(): array
    {
        return array_intersect_key($this->data, $this->rules);
    }

    /**
     * Sanitiza los datos de entrada
     */
    private function sanitize(array $data): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    // ==================
    // REGLAS DE VALIDACIÓN
    // ==================

    /**
     * Valida que el campo sea requerido
     */
    private function validateRequired(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }
        
        if (is_string($value)) {
            return trim($value) !== '';
        }
        
        if (is_array($value)) {
            return !empty($value);
        }

        return true;
    }

    /**
     * Valida formato de email
     */
    private function validateEmail(mixed $value): bool
    {
        if (empty($value)) {
            return true; // No validar si está vacío (usar con 'required')
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Valida longitud mínima
     */
    private function validateMin(mixed $value, array $params): bool
    {
        if (empty($value)) {
            return true;
        }

        $min = (int) ($params[0] ?? 0);
        return mb_strlen((string) $value) >= $min;
    }

    /**
     * Valida longitud máxima
     */
    private function validateMax(mixed $value, array $params): bool
    {
        if (empty($value)) {
            return true;
        }

        $max = (int) ($params[0] ?? 0);
        return mb_strlen((string) $value) <= $max;
    }

    /**
     * Valida que coincida con otro campo
     */
    private function validateMatch(mixed $value, array $params, string $field): bool
    {
        $matchField = $params[0] ?? '';
        return $value === $this->getValue($matchField);
    }

    /**
     * Valida solo letras
     */
    private function validateAlpha(mixed $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return preg_match('/^[\pL\s]+$/u', (string) $value) === 1;
    }

    /**
     * Valida alfanumérico
     */
    private function validateAlphanumeric(mixed $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return preg_match('/^[\pL\pN\s]+$/u', (string) $value) === 1;
    }

    /**
     * Valida numérico
     */
    private function validateNumeric(mixed $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return is_numeric($value);
    }

    /**
     * Valida formato de contraseña segura
     */
    private function validatePassword(mixed $value): bool
    {
        if (empty($value)) {
            return true;
        }

        // Mínimo 8 caracteres, al menos una mayúscula, una minúscula y un número
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', (string) $value) === 1;
    }

    /**
     * Valida formato de nombre de usuario
     */
    private function validateUsername(mixed $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return preg_match('/^[a-zA-Z0-9_]+$/', (string) $value) === 1;
    }

    /**
     * Valida que el valor esté confirmado
     */
    private function validateConfirmed(mixed $value, array $params, string $field): bool
    {
        $confirmField = $field . '_confirmation';
        return $value === $this->getValue($confirmField);
    }
}
