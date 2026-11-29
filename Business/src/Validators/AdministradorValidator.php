<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class AdministradorValidator {
    private function reglas(): array {
        return [
            'nombre_completo' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(11, 150))
                    ->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/u'),
                'mensaje' => 'El nombre completo es obligatorio y debe tener entre 11 y 150 caracteres, solo letras y espacios.',
            ],
            'username' => [
                'regla' => v::stringType()
                ->notBlank()
                ->length(v::between(8, 16))
                ->regex('/^[a-z0-9]{8,16}$/'),
                'mensaje' => 'El username es obligatorio, debe tener entre 8 y 16 caracteres y solo letras minúsculas y números, sin espacios.',
            ],
            'password' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(8, 64))
                    ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).',
            ],
        ];
    }

    public function validate(array $data): array {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {
            $valor = $data[$campo] ?? null;
            if ($config['regla']->validate($valor)->hasFailed()) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }

    public function validateUpdate(array $data): array {
        $errores = [];
        $permitidos = ['nombre_completo', 'username'];
        $reglas = $this->reglas();

        foreach (array_diff(array_keys($data), $permitidos) as $campo) {
            $errores[$campo] = 'Este campo no se puede modificar.';
        }
        if (array_intersect(array_keys($data), $permitidos) === []) {
            $errores['body'] = 'Debe indicar al menos un campo válido para modificar.';
        }

        foreach (array_intersect($permitidos, array_keys($data)) as $campo) {
            if ($reglas[$campo]['regla']->validate($data[$campo])->hasFailed()) {
                $errores[$campo] = $reglas[$campo]['mensaje'];
            }
        }

        return $errores;
    }
}
