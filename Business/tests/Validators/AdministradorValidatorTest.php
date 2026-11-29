<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\AdministradorValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdministradorValidatorTest extends TestCase
{
    private AdministradorValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new AdministradorValidator();
    }

    public function testAcceptsAValidAdministrator(): void
    {
        self::assertSame([], $this->validator->validate($this->validAdministrator()));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $administrator = $this->validAdministrator();
        $administrator[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($administrator));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'short full name' => ['nombre_completo', 'Ana'],
            'full name with numbers' => ['nombre_completo', 'Ana Mora 123'],
            'empty username' => ['username', ''],
            'short username' => ['username', 'admin'],
            'invalid username characters' => ['username', 'admin_01'],
            'short password' => ['password', 'Cl1#'],
            'password without a symbol' => ['password', 'Clave123'],
        ];
    }

    #[DataProvider('requiredFieldProvider')]
    public function testRequiresMandatoryFields(string $field): void
    {
        $administrator = $this->validAdministrator();
        unset($administrator[$field]);

        self::assertArrayHasKey($field, $this->validator->validate($administrator));
    }

    public static function requiredFieldProvider(): array
    {
        return [
            'full name' => ['nombre_completo'],
            'username' => ['username'],
            'password' => ['password'],
        ];
    }

    public function testAcceptsAValidPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['nombre_completo' => 'Laura Solano Castro']));
        self::assertSame([], $this->validator->validateUpdate(['username' => 'lsolano01']));
    }

    public function testRejectsAnUpdateWithoutAllowedFields(): void
    {
        self::assertArrayHasKey('body', $this->validator->validateUpdate([]));
    }

    public function testRejectsChangingThePasswordInAnUpdate(): void
    {
        $errors = $this->validator->validateUpdate(['password' => 'Clave123#']);

        self::assertArrayHasKey('password', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    public function testRejectsAnInvalidUsernameInAnUpdate(): void
    {
        self::assertArrayHasKey('username', $this->validator->validateUpdate(['username' => 'Admin Uno']));
    }

    private function validAdministrator(): array
    {
        return [
            'nombre_completo' => 'Laura Solano Castro',
            'username' => 'lsolano01',
            'password' => 'Clave123#',
        ];
    }
}
