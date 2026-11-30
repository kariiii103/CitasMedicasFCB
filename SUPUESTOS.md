# Supuestos y ajustes

## Usuarios de prueba

Estos usuarios se cargan con `db_dump/scripts.sql`.

| Rol | Usuario | Contrasena | Nombre |
|-----|---------|------------|--------|
| Admin | admin | Admin123! | Ana Rodriguez Solis |
| Admin | admin2 | Admin123! | Carlos Vargas Mora |
| Medico | mperez | Medico123! | Mario Perez Castro, Cardiologia |
| Medico | dlopez | Medico123! | Diana Lopez Rojas, Dermatologia |
| Paciente | ajimenez | Paciente123! | Andrea Jimenez Brenes |
| Paciente | bmora | Paciente123! | Bryan Mora Quesada |

Hay dos usuarios por rol para poder probar que uno no ve los datos del otro y que un administrativo no se puede borrar a si mismo.

El script tambien trae 8 citas. Tres estan programadas para los proximos dias, una esta programada para dentro de menos de 24 horas (sirve para probar la regla de cancelacion), una quedo programada en el pasado (para marcarla como atendida), una esta completada y dos canceladas. Las fechas se calculan con la hora en que corre el script, por eso las citas futuras siguen siendo futuras sin importar el dia en que se levante la base.

Estas contrasenas se guardan en el script ya con hash. Las contrasenas que se crean desde la aplicacion si pasan por los validadores, que piden un simbolo entre #, $, @ o *.

## Supuestos

1. Los archivos `Business/.env`, `Data/.env` y `db_password.txt` tienen credenciales y no se suben. En su lugar estan los `.example` y el README explica como crearlos.
2. Solo el Admin crea y modifica citas. Asi lo indican la tabla de permisos y la tabla de endpoints del enunciado. El paciente ve y cancela sus citas, y el medico ve las suyas y las marca como atendidas.
3. Cuando un paciente intenta cancelar con menos horas de las que dice `CITAS_HORAS_MIN_CANCELACION`, la respuesta es 403. Se tomo como una operacion que su rol no puede hacer, porque el Admin si la puede hacer.
4. El Admin puede pasar una cita programada a Completada o a Cancelada con `PATCH /api/citas/estado/{id}`. El medico solo puede pasarla a Completada; si manda otro estado recibe 403.
5. En la base el estado sigue llamandose Completada, que es el valor que ya traia el ENUM. En la pantalla se muestra como "Atendida".
6. `GET /api/citas/mis-citas` devuelve todas las citas del medico o paciente que inicio sesion, y la paginacion de esa vista se hace en el navegador. El filtro paginado del servidor lo usa el Admin.
7. Data tiene dos endpoints que no aparecen en la tabla del enunciado: `GET /api/citas/{id}`, que trae una cita, y `GET /api/citas/perfil/{id}`, que devuelve el id de medico o de paciente que corresponde a un usuario. Business los usa para revisar el estado de una cita y para comprobar que los datos pertenecen a quien los pide.
8. Las reglas RN-01 a RN-08 se validan en Business. Las de estado (RN-04, RN-05 y RN-07), las de agenda (RN-02 y RN-03) y el largo del motivo (RN-06) tambien se revisan en Data. Ademas, la base tiene indices unicos de agenda para medico y para paciente, por si llegan dos peticiones al mismo tiempo.
9. Business y Data usan la zona horaria America/Costa_Rica para comparar fechas.
10. Un paciente con citas programadas no se puede eliminar y se responde 409. Tampoco se elimina si tiene citas completadas, porque esas son su historial y RN-07 no permite borrarlas. Si solo tiene citas canceladas, se borran junto con el paciente y su usuario dentro de una transaccion.
11. Un administrativo no puede eliminarse a si mismo (403). Al modificar un administrativo solo se cambian el nombre y el usuario; la contrasena se cambia con el reseteo.
12. El Admin tampoco puede resetear su propia contrasena por la opcion de reseteo (403). Para eso esta "Cambiar contrasena". Como el reseteo se hace sobre el usuario, se agrego la columna `usuario_id` al filtro de medicos y de pacientes en Data.
13. Toda contrasena nueva, ya sea al crear un usuario, al cambiarla o al resetearla, usa la misma regla de `MedicoValidator`: de 8 a 64 caracteres, con mayuscula, minuscula, numero y simbolo.

## Ajustes al codigo base

1. En `db_dump/scripts.sql` el motivo paso de TEXT a VARCHAR(500) por RN-06. Se agrego el indice unico `uq_cita_paciente_horario` para RN-03, `sp_crear_cita` ahora tambien revisa el horario del paciente y se agregaron los datos de prueba.
2. En Data, `routes.php` ya declaraba las rutas de cancelar, cambiar estado y eliminar citas, pero el controlador no tenia esos metodos. Se hicieron, junto con el filtro, mis citas y perfil. El metodo `update` ahora rechaza citas que no esten programadas y revisa el horario del paciente.
3. En Data, eliminar un paciente estaba bloqueado si tenia cualquier cita. Se cambio a lo que se explica en el supuesto 10. Ademas `update` no dejaba cambiar la cedula; ahora si la cambia y responde 409 si ya existe.
4. En Business, `update` de pacientes mandaba el cuerpo a Data sin validar. Ahora pasa por `PacienteValidator::validateUpdate`.
5. En `PacienteValidator` la expresion regular de la contrasena cortaba en 16 caracteres aunque el largo permitido era 64. Se dejo en 64, igual que en `MedicoValidator`, y se agrego que la fecha de nacimiento no puede ser futura.
6. En Presentation la ruta de pacientes dejaba entrar al medico y ahora es solo para Admin. No existia la ruta `/changePassw` que el menu de usuario ya tenia. "Nueva Cita" y "Cancelar Cita" (esta ultima no tenia ruta) se cambiaron por una sola opcion, "Citas".
7. El boton de restablecer contrasena en el catalogo de medicos solo hacia `console.log`. Ahora abre el dialogo de reseteo.
8. La pagina de inicio mostraba el texto "home works!" de la plantilla. Ahora muestra el usuario, su rol y accesos segun el rol.
9. En `CitasValidatorTest` la fecha de la cita valida ya habia pasado y la prueba fallaba con RN-01. Se cambio por una fecha futura.
10. Se agregaron `**/.env` y `db_password.txt` al `.gitignore` para que no se suban credenciales.
