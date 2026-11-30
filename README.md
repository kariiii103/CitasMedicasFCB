# CitasMedicasFCB

Sistema de citas medicas hecho en tres capas que corren como servicios separados:

| Capa | Tecnologia | Puerto |
|------|------------|--------|
| Base de datos | MySQL 9.7 | 3307 |
| Data | PHP 8 con Slim 4 y Eloquent | 8080 |
| Business | PHP 8 con Slim 4, Respect/Validation y JWT | 9090 |
| Presentation | Angular con Angular Material | 4200 |

Para correrlo hace falta Docker Desktop, y Node.js con pnpm para el frontend.

## Configuracion

Los archivos que tienen claves no estan en el repositorio, asi que antes de levantar el proyecto hay que crearlos a partir de los ejemplos. En PowerShell:

```powershell
copy Business\.env.example Business\.env
copy Data\.env.example Data\.env
copy db_password.txt.example db_password.txt
```

En Git Bash o Linux es lo mismo pero con `cp`.

Despues de copiarlos hay que revisar tres cosas. La contrasena de `DB_PASSW` en `Data/.env` tiene que ser la misma que esta en `db_password.txt`. En `Business/.env`, `KEY` y `KEY_REF` tienen que ser dos claves distintas de al menos 32 caracteres. `CITAS_HORAS_MIN_CANCELACION` indica con cuantas horas de anticipacion puede cancelar un paciente; si no se cambia, son 24.

## Levantar el backend

```bash
docker compose up --build
```

La primera vez MySQL ejecuta `db_dump/scripts.sql`, que crea las tablas, los procedimientos almacenados y los datos de prueba. Para comprobar que todo esta arriba, http://localhost:8080 debe mostrar "Hola Slim" y http://localhost:9090/api/medicos debe responder 401, porque se esta entrando sin token.

El script solo corre cuando no existe la carpeta `mysql/`. Si se quiere cargar la base otra vez desde cero, hay que bajar los contenedores con `docker compose down`, borrar esa carpeta y volver a levantar con `docker compose up --build`.

## Levantar el frontend

```bash
cd Presentation
pnpm install
pnpm start
```

La aplicacion queda en http://localhost:4200.

## Pruebas

Con los contenedores levantados:

```bash
docker exec -it web_negocio vendor/bin/phpunit
```

Los usuarios para probar cada rol estan en [SUPUESTOS.md](SUPUESTOS.md).
