<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class PasswordValidator {
    private function reglaPassword() {
        return v::stringType()
            ->notBlank()
            ->length(v::between(8, 64))
            ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/');
    }

    private function mensajePassword(): string {
        return 'Debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).';
    }

    public function validateChange(array $data): array {
        $errores = [];

        foreach (array_diff(array_keys($data), ['password_actual', 'password_nueva', 'password_confirmacion']) as $campo) {
            $errores[$campo] = 'Este campo no se puede enviar al cambiar la contraseña.';
        }

        if (v::stringType()->notBlank()->validate($data['password_actual'] ?? null)->hasFailed()) {
            $errores['password_actual'] = 'La contraseña actual es obligatoria.';
        }
        if ($this->reglaPassword()->validate($data['password_nueva'] ?? null)->hasFailed()) {
            $errores['password_nueva'] = $this->mensajePassword();
        } elseif (($data['password_nueva'] ?? null) === ($data['password_actual'] ?? null)) {
            $errores['password_nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
        }
        if (($data['password_confirmacion'] ?? null) !== ($data['password_nueva'] ?? null)) {
            $errores['password_confirmacion'] = 'La confirmación no coincide con la nueva contraseña.';
        }

        return $errores;
    }

    public function validateReset(array $data): array {
        $errores = [];

        foreach (array_diff(array_keys($data), ['password']) as $campo) {
            $errores[$campo] = 'Este campo no se puede enviar al restablecer la contraseña.';
        }

        if ($this->reglaPassword()->validate($data['password'] ?? null)->hasFailed()) {
            $errores['password'] = $this->mensajePassword();
        }

        return $errores;
    }
}
