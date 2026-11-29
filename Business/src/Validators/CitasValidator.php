<?php

declare(strict_types=1);

namespace App\Validators;

final class CitasValidator
{
    public function validateId(mixed $id, string $field = 'id'): array
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            return [$field => 'Debe ser un entero positivo.'];
        }

        return [];
    }

    public function validateCreate(array $data): array
    {
        $errors = [];
        $allowedFields = ['paciente_id', 'medico_id', 'fecha_hora', 'motivo'];

        foreach (array_diff(array_keys($data), $allowedFields) as $field) {
            $errors[$field] = 'Este campo no se puede enviar al crear una cita.';
        }

        foreach (['paciente_id', 'medico_id'] as $field) {
            $validatedId = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        if (!$this->isValidDateTime($data['fecha_hora'] ?? null)) {
            $errors['fecha_hora'] = 'Debe tener el formato Y-m-d H:i:s.';
        } elseif (!$this->isFutureDateTime($data['fecha_hora'])) {
            $errors['fecha_hora'] = 'No se puede agendar una cita en el pasado.';
        }

        if (array_key_exists('motivo', $data) && $data['motivo'] !== null && !is_string($data['motivo'])) {
            $errors['motivo'] = 'El motivo debe ser texto o null.';
        } elseif (is_string($data['motivo'] ?? null) && mb_strlen(trim($data['motivo'])) > 500) {
            $errors['motivo'] = 'El motivo debe tener máximo 500 caracteres.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowedFields = ['paciente_id', 'medico_id', 'fecha_hora', 'motivo'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowedFields) as $field) {
            $errors[$field] = 'Este campo no se puede actualizar en una cita.';
        }

        if (array_intersect(array_keys($data), $allowedFields) === []) {
            $errors['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        foreach (['paciente_id', 'medico_id'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $validatedId = filter_var($data[$field], FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        if (array_key_exists('fecha_hora', $data) && !$this->isValidDateTime($data['fecha_hora'])) {
            $errors['fecha_hora'] = 'Debe tener el formato Y-m-d H:i:s.';
        } elseif (array_key_exists('fecha_hora', $data) && !$this->isFutureDateTime($data['fecha_hora'])) {
            $errors['fecha_hora'] = 'No se puede reprogramar una cita al pasado.';
        }

        if (array_key_exists('motivo', $data) && $data['motivo'] !== null && !is_string($data['motivo'])) {
            $errors['motivo'] = 'El motivo debe ser texto o null.';
        } elseif (is_string($data['motivo'] ?? null) && mb_strlen(trim($data['motivo'])) > 500) {
            $errors['motivo'] = 'El motivo debe tener máximo 500 caracteres.';
        }

        return $errors;
    }

    public function validateEstado(array $data): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), ['estado']) as $field) {
            $errors[$field] = 'Este campo no se puede enviar al cambiar el estado.';
        }

        if (!in_array($data['estado'] ?? null, ['Completada', 'Cancelada'], true)) {
            $errors['estado'] = 'Debe ser Completada o Cancelada.';
        }

        return $errors;
    }

    public function validateFilter(array $params): array
    {
        $errors = [];

        if (($params['estado'] ?? '') !== '' && !in_array($params['estado'], ['Programada', 'Completada', 'Cancelada'], true)) {
            $errors['estado'] = 'Debe ser Programada, Completada o Cancelada.';
        }

        foreach (['paciente_id', 'medico_id'] as $field) {
            if (($params[$field] ?? '') === '') {
                continue;
            }

            $validatedId = filter_var($params[$field], FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        foreach (['fecha_inicio', 'fecha_fin'] as $field) {
            if (($params[$field] ?? '') !== '' && !$this->isValidDate($params[$field])) {
                $errors[$field] = 'Debe tener el formato Y-m-d.';
            }
        }

        if (
            !isset($errors['fecha_inicio'])
            && !isset($errors['fecha_fin'])
            && ($params['fecha_inicio'] ?? '') !== ''
            && ($params['fecha_fin'] ?? '') !== ''
            && $params['fecha_inicio'] > $params['fecha_fin']
        ) {
            $errors['fecha_fin'] = 'Debe ser igual o posterior a la fecha de inicio.';
        }

        return $errors;
    }

    private function isFutureDateTime(string $value): bool
    {
        return new \DateTimeImmutable(trim($value)) > new \DateTimeImmutable();
    }

    private function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));

        return $date !== false && $date->format('Y-m-d') === trim($value);
    }

    private function isValidDateTime(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $dateTime = trim($value);
        $parsedDateTime = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateTime);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        return $parsedDateTime !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $parsedDateTime->format('Y-m-d H:i:s') === $dateTime;
    }
}