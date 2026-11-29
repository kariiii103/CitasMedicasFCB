<?php
namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\PasswordValidator;


class Usuario {

    public function __construct(private ContainerInterface $container) {}

    public function changePassword(Request $request, Response $response, array $args): Response {
        try {
            $data = $this->readJson($request);
            if ($data === null) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
            }

            $errors = (new PasswordValidator())->validateChange($data);
            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $userId = (int) (((array) $request->getAttribute('token', []))['sub'] ?? 0);
            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->patch('usuarios/password/' . $userId, json_encode([
                'password_actual' => $data['password_actual'],
                'password_nueva' => $data['password_nueva'],
            ], JSON_THROW_ON_ERROR));
            return $this->proxy($response, $upstream);
        } catch (ConnectException){
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException){
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function resetPassword(Request $request, Response $response, array $args): Response {
        try {
            $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                return $this->json($response, ['errors' => ['id' => 'Debe ser un entero positivo.']], 422);
            }
            if ($id === (int) (((array) $request->getAttribute('token', []))['sub'] ?? 0)) {
                return $this->json($response, ['error' => 'Para cambiar su propia contraseña use la opción Cambiar contraseña.'], 403);
            }

            $data = $this->readJson($request);
            if ($data === null) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
            }

            $errors = (new PasswordValidator())->validateReset($data);
            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->patch('usuarios/reset-password/' . $id, json_encode($data, JSON_THROW_ON_ERROR));
            return $this->proxy($response, $upstream);
        } catch (ConnectException){
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException){
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    private function readJson(Request $request): ?array {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);

        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    private function proxy(Response $response, Response $upstream): Response {
        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
            ->withStatus($upstream->getStatusCode());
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
