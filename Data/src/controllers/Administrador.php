<?php

namespace App\controllers;

use App\Models\Administrador as AdministradorModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Administrador {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $query = AdministradorModel::query()
            ->select(['administradores.id', 'administradores.usuario_id', 'administradores.nombre_completo', 'usuarios.username'])
            ->join('usuarios', 'administradores.usuario_id', '=', 'usuarios.id');

        if (isset($args['id'])) {
            $administrador = $query->find($args['id']);
            if ($administrador === null) {
                return $this->json($response, ['error' => 'Administrativo no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $administrador->toArray()], 200);
        }

        $administradores = $query
            ->orderBy('administradores.nombre_completo')
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $administradores], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
           return $this->json($response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite deber estar entre 1 y 100'],
                422);
        }
        $params = $request->getQueryParams();
        $name = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));

        $query = AdministradorModel::query()
            ->select([
                'administradores.id',
                'administradores.usuario_id',
                'administradores.nombre_completo',
                'usuarios.username'
            ])
            ->join('usuarios', 'administradores.usuario_id', '=', 'usuarios.id');

        if ($name !== '') {
            $query->where('administradores.nombre_completo', 'like', "%{$name}%");
        }

        $total = (clone $query)->count('administradores.id');

        $administradores = $query
            ->orderBy('administradores.nombre_completo')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $administradores,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $fullName = trim((string) ($data['nombre_completo'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        if ($username === '' || mb_strlen($username) > 50) {
            $errors['username'] = 'Es obligatorio y debe tener máximo 50 caracteres.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Debe tener al menos 8 caracteres.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $eloquent = $this->container->get('eloquent');
            $administrador = $eloquent->connection()->transaction(
                static function () use ($fullName, $username, $password): AdministradorModel {
                    $roleId = User::query()
                        ->from('roles')
                        ->where('nombre', 'Administrador')
                        ->value('id');

                    if ($roleId === null) {
                        throw new \RuntimeException('El rol Administrador no está configurado.');
                    }

                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                    ]);

                    return AdministradorModel::create([
                        'usuario_id' => $user->id,
                        'nombre_completo' => $fullName,
                    ]);
                }
            );
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $administrador->toArray() + ['username' => $username]], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $administrador = AdministradorModel::find($args['id'] ?? null);

        if ($administrador === null) {
            return $this->json($response, ['error' => 'Administrativo no encontrado.'], 404);
        }
        $usuario = User::find($administrador->usuario_id);

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['nombre_completo'])) {
            $fullName = trim((string) $data['nombre_completo']);
            if ($fullName === '' || mb_strlen($fullName) > 150) {
                return $this->json($response, ['error' => 'Nombre completo inválido.'], 422);
            }
            $administrador->nombre_completo = $fullName;
        }
        if (isset($data['username']) && $usuario !== null) {
            $username = trim((string) $data['username']);
            if ($username === '' || mb_strlen($username) > 50) {
                return $this->json($response, ['error' => 'Nombre de usuario inválido.'], 422);
            }
            $usuario->username = $username;
        }

        try {
            $eloquent->connection()->transaction(static function () use ($administrador, $usuario): void {
                $administrador->save();
                $usuario?->save();
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $administrador->toArray() + ['username' => $usuario?->username]], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $administrador = AdministradorModel::find($args['id'] ?? null);

        if ($administrador === null) {
            return $this->json($response, ['error' => 'Administrativo no encontrado.'], 404);
        }

        $eloquent->connection()->transaction(static function () use ($administrador): void {
            $usuarioId = $administrador->usuario_id;

            $administrador->delete();

            if ($usuarioId !== null) {
                $usuario = User::find($usuarioId);
                if ($usuario !== null) {
                    $usuario->delete();
                }
            }
        });

        return $this->json($response, ['message' => 'Administrativo eliminado exitosamente'], 200);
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
