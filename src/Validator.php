<?php
declare(strict_types=1);

/** Validación de datos en el servidor (se repite aunque el cliente ya valide con JavaScript). */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public function value(string $f): string
    {
        $v = $this->data[$f] ?? '';
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function fail(string $f, string $msg): void
    {
        $this->errors[$f] ??= $msg;   // se conserva solo el primer error de cada campo
    }

    public function addError(string $f, string $msg): static
    {
        $this->fail($f, $msg);
        return $this;
    }

    public function required(string $f, string $label): static
    {
        if ($this->value($f) === '') {
            $this->fail($f, "$label es obligatorio.");
        }
        return $this;
    }

    public function length(string $f, string $label, int $min, int $max): static
    {
        $v = $this->value($f);
        if ($v !== '' && (mb_strlen($v) < $min || mb_strlen($v) > $max)) {
            $this->fail($f, "$label debe tener entre $min y $max caracteres.");
        }
        return $this;
    }

    public function email(string $f, string $label): static
    {
        $v = $this->value($f);
        if ($v !== '' && (!filter_var($v, FILTER_VALIDATE_EMAIL) || mb_strlen($v) > 150)) {
            $this->fail($f, "$label no tiene un formato válido.");
        }
        return $this;
    }

    public function phone(string $f, string $label): static
    {
        $v = $this->value($f);
        if ($v !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $v)) {
            $this->fail($f, "$label solo admite números, espacios, guiones y paréntesis (7 a 20 caracteres).");
        }
        return $this;
    }

    public function identificacion(string $f, string $label): static
    {
        $v = $this->value($f);
        if ($v !== '' && !preg_match('/^[0-9A-Za-z\-]{6,20}$/', $v)) {
            $this->fail($f, "$label debe tener de 6 a 20 caracteres (letras, números o guiones).");
        }
        return $this;
    }

    public function password(string $f, string $label): static
    {
        $v = (string) ($this->data[$f] ?? '');
        if ($v !== '' && (strlen($v) < 8 || !preg_match('/[a-z]/', $v) || !preg_match('/[A-Z]/', $v) || !preg_match('/\d/', $v))) {
            $this->fail($f, "$label debe tener mínimo 8 caracteres, con mayúscula, minúscula y número.");
        }
        return $this;
    }

    public function same(string $f, string $other, string $msg): static
    {
        if (($this->data[$f] ?? '') !== ($this->data[$other] ?? '')) {
            $this->fail($f, $msg);
        }
        return $this;
    }

    public function inList(string $f, string $label, array $allowed): static
    {
        if (!in_array($this->value($f), $allowed, true)) {
            $this->fail($f, "$label no es válido.");
        }
        return $this;
    }

    public function number(string $f, string $label, float $min, float $max): static
    {
        $v = $this->value($f);
        if ($v === '' || !is_numeric($v) || (float) $v < $min || (float) $v > $max) {
            $this->fail($f, "$label debe ser un número entre $min y $max.");
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
