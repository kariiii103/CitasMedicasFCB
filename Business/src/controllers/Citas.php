<?php

declare(strict_types=1);

namespace App\controllers;

use App\Middleware\RoleMiddleware;
use App\Services\DataService;
use App\Validators\CitasValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Citas
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $params = $request->getQueryParams();
        $errors = (new CitasValidator())->validateFilter($params);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $path = 'citas/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            $upstream = $this->container->get(DataService::class)->get($path, $params);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function misCitas(Request $request, Response $response, array $args): Response
    {
        $usuario = $this->usuario($request);

        try {
            $upstream = $this->container->get(DataService::class)->get('citas/mis-citas/' . $usuario['id']);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function readPaciente(Request $request, Response $response, array $args): Response
    {
        return $this->readById($request, $response, $args['id'] ?? null, 'paciente_id', 'citas/paciente/', RoleMiddleware::PACIENTE);
    }

    public function readMedico(Request $request, Response $response, array $args): Response
    {
        return $this->readById($request, $response, $args['id'] ?? null, 'medico_id', 'citas/medico/', RoleMiddleware::MEDICO);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $body = $this->readBody($request);
        $data = json_decode($body, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new CitasValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        try {
            $upstream = $this->container->get(DataService::class)->post('citas', $body);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $validator = new CitasValidator();
        $id = $args['id'] ?? null;
        $idErrors = $validator->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $body = $this->readBody($request);
        $data = json_decode($body, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $validator->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        try {
            $cita = $this->findCita($id);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se pueden modificar citas en estado Programada.'], 409);
            }

            $upstream = $this->container->get(DataService::class)->put('citas/' . rawurlencode((string) $id), $body);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        $idErrors = (new CitasValidator())->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }
        $usuario = $this->usuario($request);

        try {
            $cita = $this->findCita($id);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }

            if ($usuario['rol_id'] === RoleMiddleware::PACIENTE) {
                if ($this->perfil($usuario['id'])['paciente_id'] !== (int) $cita['paciente_id']) {
                    return $this->json($response, ['error' => 'Solo puede cancelar sus propias citas.'], 403);
                }
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se pueden cancelar citas en estado Programada.'], 409);
            }
            if ($usuario['rol_id'] === RoleMiddleware::PACIENTE) {
                $minHours = $this->container->get('config')->horas_min_cancelacion;
                $hoursLeft = ((new \DateTimeImmutable((string) $cita['fecha_hora']))->getTimestamp() - time()) / 3600;
                if ($hoursLeft < $minHours) {
                    return $this->json($response, [
                        'error' => "Solo puede cancelar una cita con al menos {$minHours} horas de anticipación.",
                    ], 403);
                }
            }

            $upstream = $this->container->get(DataService::class)->patch('citas/cancel/' . rawurlencode((string) $id), '{}');
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function updateEstado(Request $request, Response $response, array $args): Response
    {
        $validator = new CitasValidator();
        $id = $args['id'] ?? null;
        $idErrors = $validator->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $body = $this->readBody($request);
        $data = json_decode($body, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $validator->validateEstado($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $usuario = $this->usuario($request);

        try {
            $cita = $this->findCita($id);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }

            if ($usuario['rol_id'] === RoleMiddleware::MEDICO) {
                if ($this->perfil($usuario['id'])['medico_id'] !== (int) $cita['medico_id']) {
                    return $this->json($response, ['error' => 'Solo puede cambiar el estado de sus propias citas.'], 403);
                }
                if ($data['estado'] !== 'Completada') {
                    return $this->json($response, ['error' => 'El médico solo puede marcar citas como Completada.'], 403);
                }
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo las citas en estado Programada pueden cambiar de estado.'], 409);
            }
            if ($data['estado'] === 'Completada' && new \DateTimeImmutable((string) $cita['fecha_hora']) > new \DateTimeImmutable()) {
                return $this->json($response, ['error' => 'La cita no se puede marcar como atendida antes de su fecha y hora.'], 409);
            }

            $upstream = $this->container->get(DataService::class)->patch(
                'citas/estado/' . rawurlencode((string) $id),
                json_encode(['estado' => $data['estado']], JSON_THROW_ON_ERROR)
            );
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        $idErrors = (new CitasValidator())->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        try {
            $cita = $this->findCita($id);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($cita['estado'] !== 'Cancelada') {
                return $this->json($response, ['error' => 'Solo se pueden eliminar citas en estado Cancelada.'], 409);
            }

            $upstream = $this->container->get(DataService::class)->delete('citas/' . rawurlencode((string) $id));
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    private function readById(Request $request, Response $response, mixed $id, string $field, string $path, int $ownerRole): Response
    {
        $errors = (new CitasValidator())->validateId($id, $field);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $usuario = $this->usuario($request);

        try {
            if ($usuario['rol_id'] === $ownerRole && $this->perfil($usuario['id'])[$field] !== (int) $id) {
                return $this->json($response, ['error' => 'No tiene permisos para consultar estas citas.'], 403);
            }

            $upstream = $this->container->get(DataService::class)->get($path . rawurlencode((string) $id));
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    private function usuario(Request $request): array
    {
        $token = (array) $request->getAttribute('token', []);

        return [
            'id' => (int) ($token['sub'] ?? 0),
            'rol_id' => (int) ($token['rol_id'] ?? 0),
        ];
    }

    private function findCita(mixed $id): ?array
    {
        $upstream = $this->container->get(DataService::class)->get('citas/' . rawurlencode((string) $id));
        if ($upstream->getStatusCode() !== 200) {
            return null;
        }
        $body = json_decode((string) $upstream->getBody(), true);

        return is_array($body['data'] ?? null) ? $body['data'] : null;
    }

    private function perfil(int $userId): array
    {
        $upstream = $this->container->get(DataService::class)->get('citas/perfil/' . $userId);
        $body = json_decode((string) $upstream->getBody(), true);
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];

        return [
            'medico_id' => isset($data['medico_id']) ? (int) $data['medico_id'] : null,
            'paciente_id' => isset($data['paciente_id']) ? (int) $data['paciente_id'] : null,
        ];
    }

    private function readBody(Request $request): string
    {
        $request->getBody()->rewind();
        return (string) $request->getBody();
    }

    private function normalize(array $data): array
    {
        foreach (['paciente_id', 'medico_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = (int) $data[$field];
            }
        }

        if (array_key_exists('fecha_hora', $data)) {
            $data['fecha_hora'] = trim($data['fecha_hora']);
        }
        if (isset($data['motivo'])) {
            $data['motivo'] = trim($data['motivo']);
            if ($data['motivo'] === '') {
                $data['motivo'] = null;
            }
        }

        return $data;
    }

    private function proxyResponse(Response $response, Response $upstream): Response
    {
        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
            ->withStatus($upstream->getStatusCode());
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
