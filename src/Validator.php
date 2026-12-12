<?php
declare(strict_types=1);

/**
 * Validación de datos en el servidor (espejo de la matriz de validación de la sección 2.4).
 * Regla transversal: el cliente valida para dar respuesta inmediata, el servidor valida
 * porque es el único que garantiza la integridad de los datos.
 */
final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function raw(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    public function fail(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            return $this->fail($field, "$label es obligatorio.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return $this->fail($field, "Ingresa un correo electrónico válido.");
        }
        if (strlen($v) > 100) {
            return $this->fail($field, "$label no puede superar los 100 caracteres.");
        }
        return $this;
    }

    public function length(string $field, string $label, int $min, int $max): self
    {
        $v = $this->value($field);
        $len = mb_strlen($v);
        if ($v !== '' && ($len < $min || $len > $max)) {
            return $this->fail($field, "$label debe tener entre $min y $max caracteres.");
        }
        return $this;
    }

    public function pattern(string $field, string $label, string $regex, string $message): self
    {
        $v = $this->value($field);
        if ($v !== '' && !preg_match($regex, $v)) {
            return $this->fail($field, $message);
        }
        return $this;
    }

    /** Teléfono peruano: 9 dígitos que empiezan por 9. */
    public function telefono(string $field, string $label): self
    {
        return $this->pattern($field, $label, '/^9\d{8}$/', 'Ingresa un celular de 9 dígitos que empiece por 9.');
    }

    /** Precio decimal 0 – 9999.99 con máximo 2 decimales. */
    public function precio(string $field, string $label): self
    {
        return $this->pattern($field, $label, '/^\d{1,4}(\.\d{1,2})?$/', 'Ingresa un precio válido, máximo S/ 9,999.99.');
    }

    /** Duración entera 10 – 480. */
    public function duracion(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && (!ctype_digit($v) || (int)$v < 10 || (int)$v > 480)) {
            return $this->fail($field, 'La duración debe estar entre 10 y 480 minutos.');
        }
        return $this;
    }

    /** Hora en formato HH:MM. */
    public function hora(string $field, string $label): self
    {
        return $this->pattern($field, $label, '/^([01]\d|2[0-3]):[0-5]\d$/', 'Ingresa una hora válida en formato HH:MM.');
    }

    /** Fecha YYYY-MM-DD dentro del horizonte permitido. */
    public function fechaDisponible(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v === '') {
            return $this;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        if (!$dt || $dt->format('Y-m-d') !== $v) {
            return $this->fail($field, 'Selecciona una fecha válida.');
        }
        $dias = ajuste_int('reserva_max_dias', RESERVA_MAX_DIAS);
        $hoy = new DateTime(hoy());
        $limite = (clone $hoy)->modify('+' . $dias . ' days');
        if ($dt < $hoy || $dt > $limite) {
            return $this->fail($field, "Selecciona una fecha disponible dentro de los próximos $dias días.");
        }
        return $this;
    }

    public function soloLetras(string $field, string $label): self
    {
        return $this->pattern($field, $label, '/^[A-Za-zÁÉÍÓÚÑáéíóúñ ]{3,60}$/', "Ingresa tu $label (solo letras).");
    }

    public function fails(): bool
    {
        return count($this->errors) > 0;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(): ?string
    {
        return $this->errors === [] ? null : (string)reset($this->errors);
    }

    public function data(): array
    {
        return $this->data;
    }
}
