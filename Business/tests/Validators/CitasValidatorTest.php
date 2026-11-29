<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\CitasValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CitasValidatorTest extends TestCase
{
    private CitasValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CitasValidator();
    }

    public function testAcceptsAValidAppointment(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validAppointment()));
    }

    public function testAcceptsAnAppointmentWithoutOptionalReason(): void
    {
        $appointment = $this->validAppointment();
        unset($appointment['motivo']);

        self::assertSame([], $this->validator->validateCreate($appointment));
    }

    #[DataProvider('invalidCreateFieldProvider')]
    public function testRejectsInvalidAppointmentFields(string $field, mixed $value): void
    {
        $appointment = $this->validAppointment();
        $appointment[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($appointment));
    }

    public static function invalidCreateFieldProvider(): array
    {
        return [
            'non-positive patient ID' => ['paciente_id', 0],
            'non-numeric doctor ID' => ['medico_id', 'abc'],
            'impossible date' => ['fecha_hora', '2026-02-30 10:00:00'],
            'non-text reason' => ['motivo', 123],
            'unsupported field' => ['id', 1],
        ];
    }

    public function testAcceptsAValidPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['motivo' => 'Consulta']));
    }

    public function testRejectsAnUpdateWithoutAllowedFields(): void
    {
        self::assertArrayHasKey('body', $this->validator->validateUpdate([]));
    }

    public function testRejectsAnUpdateWithOnlyUnsupportedFields(): void
    {
        $errors = $this->validator->validateUpdate(['id' => 5]);

        self::assertArrayHasKey('id', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    public function testRejectsAnAppointmentInThePast(): void
    {
        $appointment = $this->validAppointment();
        $appointment['fecha_hora'] = '2020-01-15 10:00:00';

        self::assertArrayHasKey('fecha_hora', $this->validator->validateCreate($appointment));
    }

    public function testRejectsReschedulingToThePast(): void
    {
        self::assertArrayHasKey('fecha_hora', $this->validator->validateUpdate(['fecha_hora' => '2020-01-15 10:00:00']));
    }

    public function testAcceptsAReasonWithFiveHundredCharacters(): void
    {
        $appointment = $this->validAppointment();
        $appointment['motivo'] = str_repeat('a', 500);

        self::assertSame([], $this->validator->validateCreate($appointment));
    }

    public function testRejectsAReasonLongerThanFiveHundredCharacters(): void
    {
        $appointment = $this->validAppointment();
        $appointment['motivo'] = str_repeat('a', 501);

        self::assertArrayHasKey('motivo', $this->validator->validateCreate($appointment));
        self::assertArrayHasKey('motivo', $this->validator->validateUpdate(['motivo' => str_repeat('a', 501)]));
    }

    #[DataProvider('validStatusProvider')]
    public function testAcceptsAValidStatusChange(string $status): void
    {
        self::assertSame([], $this->validator->validateEstado(['estado' => $status]));
    }

    public static function validStatusProvider(): array
    {
        return [
            'completed' => ['Completada'],
            'cancelled' => ['Cancelada'],
        ];
    }

    #[DataProvider('invalidStatusProvider')]
    public function testRejectsAnInvalidStatusChange(mixed $status): void
    {
        self::assertArrayHasKey('estado', $this->validator->validateEstado(['estado' => $status]));
    }

    public static function invalidStatusProvider(): array
    {
        return [
            'scheduled' => ['Programada'],
            'unknown status' => ['Atendida'],
            'empty status' => [''],
            'missing status' => [null],
        ];
    }

    public function testRejectsUnsupportedFieldsWhenChangingStatus(): void
    {
        self::assertArrayHasKey('fecha_hora', $this->validator->validateEstado([
            'estado' => 'Completada',
            'fecha_hora' => '2030-10-15 10:00:00',
        ]));
    }

    public function testAcceptsValidFilters(): void
    {
        self::assertSame([], $this->validator->validateFilter([
            'estado' => 'Programada',
            'medico_id' => '1',
            'paciente_id' => '2',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
        ]));
    }

    public function testAcceptsEmptyFilters(): void
    {
        self::assertSame([], $this->validator->validateFilter(['estado' => '', 'medico_id' => '']));
    }

    #[DataProvider('invalidFilterProvider')]
    public function testRejectsInvalidFilters(string $field, string $value): void
    {
        self::assertArrayHasKey($field, $this->validator->validateFilter([$field => $value]));
    }

    public static function invalidFilterProvider(): array
    {
        return [
            'unknown status' => ['estado', 'Pendiente'],
            'non-numeric doctor ID' => ['medico_id', 'abc'],
            'non-positive patient ID' => ['paciente_id', '0'],
            'invalid start date' => ['fecha_inicio', '2026-13-01'],
            'invalid end date' => ['fecha_fin', '31/12/2026'],
        ];
    }

    public function testRejectsAnEndDateBeforeTheStartDate(): void
    {
        self::assertArrayHasKey('fecha_fin', $this->validator->validateFilter([
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-01-01',
        ]));
    }

    public function testAcceptsAValidPositiveId(): void
    {
        self::assertSame([], $this->validator->validateId('42', 'paciente_id'));
    }

    #[DataProvider('invalidIdProvider')]
    public function testRejectsInvalidIds(mixed $id): void
    {
        self::assertArrayHasKey('id', $this->validator->validateId($id));
    }

    public static function invalidIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'non-numeric' => ['abc'],
            'fractional' => [1.5],
            'missing' => [null],
        ];
    }

    private function validAppointment(): array
    {
        return [
            'paciente_id' => 1,
            'medico_id' => 2,
            'fecha_hora' => '2030-10-15 10:00:00',
            'motivo' => 'Consulta general',
        ];
    }
}
