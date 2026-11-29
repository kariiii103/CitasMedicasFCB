<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\PasswordValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PasswordValidatorTest extends TestCase
{
    private PasswordValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PasswordValidator();
    }

    public function testAcceptsAValidPasswordChange(): void
    {
        self::assertSame([], $this->validator->validateChange($this->validChange()));
    }

    public function testRequiresTheCurrentPassword(): void
    {
        $change = $this->validChange();
        $change['password_actual'] = '';

        self::assertArrayHasKey('password_actual', $this->validator->validateChange($change));
    }

    #[DataProvider('weakPasswordProvider')]
    public function testRejectsAWeakNewPassword(string $password): void
    {
        $change = $this->validChange();
        $change['password_nueva'] = $password;
        $change['password_confirmacion'] = $password;

        self::assertArrayHasKey('password_nueva', $this->validator->validateChange($change));
    }

    public static function weakPasswordProvider(): array
    {
        return [
            'shorter than eight characters' => ['Ab1#'],
            'without a symbol' => ['Clave1234'],
            'without an uppercase letter' => ['clave123#'],
            'without a number' => ['Clavesegura#'],
        ];
    }

    public function testRejectsANewPasswordEqualToTheCurrentOne(): void
    {
        $change = $this->validChange();
        $change['password_nueva'] = $change['password_actual'];
        $change['password_confirmacion'] = $change['password_actual'];

        self::assertArrayHasKey('password_nueva', $this->validator->validateChange($change));
    }

    public function testRejectsAConfirmationThatDoesNotMatch(): void
    {
        $change = $this->validChange();
        $change['password_confirmacion'] = 'Otra456#';

        self::assertArrayHasKey('password_confirmacion', $this->validator->validateChange($change));
    }

    public function testRejectsUnsupportedFieldsInAPasswordChange(): void
    {
        $change = $this->validChange();
        $change['usuario_id'] = 3;

        self::assertArrayHasKey('usuario_id', $this->validator->validateChange($change));
    }

    public function testAcceptsAValidPasswordReset(): void
    {
        self::assertSame([], $this->validator->validateReset(['password' => 'Temporal1#']));
    }

    #[DataProvider('weakPasswordProvider')]
    public function testRejectsAWeakTemporaryPassword(string $password): void
    {
        self::assertArrayHasKey('password', $this->validator->validateReset(['password' => $password]));
    }

    public function testRequiresTheTemporaryPassword(): void
    {
        self::assertArrayHasKey('password', $this->validator->validateReset([]));
    }

    public function testRejectsUnsupportedFieldsInAPasswordReset(): void
    {
        self::assertArrayHasKey('rol_id', $this->validator->validateReset([
            'password' => 'Temporal1#',
            'rol_id' => 1,
        ]));
    }

    private function validChange(): array
    {
        return [
            'password_actual' => 'Medico123!',
            'password_nueva' => 'Medico456#',
            'password_confirmacion' => 'Medico456#',
        ];
    }
}
