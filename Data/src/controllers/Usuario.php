<?php

namespace App\controllers;

use App\Models\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Usuario {

    public function __construct(private ContainerInterface $container) {}

    public function changePassword(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $usuario = User::find($args['id'] ?? null);

        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $currentPassword = (string) ($data['password_actual'] ?? '');
        $newPassword = (string) ($data['password_nueva'] ?? '');

        if (mb_strlen($newPassword) < 8) {
            return $this->json($response, ['errors' => ['password_nueva' => 'Debe tener al menos 8 caracteres.']], 422);
        }
        if (!password_verify($currentPassword, (string) $usuario->password)) {
            return $this->json($response, ['errors' => ['password_actual' => 'La contraseña actual es incorrecta.']], 422);
        }
        if (password_verify($newPassword, (string) $usuario->password)) {
            return $this->json($response, ['errors' => ['password_nueva' => 'La nueva contraseña debe ser distinta de la actual.']], 422);
        }

        $usuario->password = password_hash($newPassword, PASSWORD_DEFAULT);
        $usuario->save();

        return $this->json($response, ['message' => 'Contraseña actualizada exitosamente.'], 200);
    }

    public function resetPassword(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $usuario = User::find($args['id'] ?? null);

        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $password = (string) ($data['password'] ?? '');

        if (mb_strlen($password) < 8) {
            return $this->json($response, ['errors' => ['password' => 'Debe tener al menos 8 caracteres.']], 422);
        }

        $usuario->password = password_hash($password, PASSWORD_DEFAULT);
        $usuario->save();

        return $this->json($response, ['message' => 'Contraseña restablecida exitosamente.'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
