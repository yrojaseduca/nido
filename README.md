# Nido

Nido ayuda a organizar tareas, calendario y colaboración dentro de hogares compartidos. El backend usa PHP 8.5 con Fat-Free Framework y MariaDB; el frontend usa Vue 3 y se ejecuta con Docker Compose.

Consulta [AGENTS.md](AGENTS.md) para las convenciones y comandos del proyecto, y [DEPLOYMENT.md](DEPLOYMENT.md) para el despliegue.

## Roadmap y criterios de aceptación

Las fases siguientes describen el estado del código observado; una fase se considera cerrada cuando cumple sus criterios y estos se pueden verificar.

### Fase 1: Base de cuenta y hogares — implementada

- Una persona puede registrarse, verificar su correo e iniciar/cerrar sesión.
- Una persona autenticada puede crear hogares y ver solo aquellos donde es miembro.
- Las peticiones sin sesión reciben una respuesta de autenticación coherente.

### Fase 2: Organización compartida — implementada parcialmente

- Backend y frontend permiten crear y listar tareas/eventos, completar tareas, asignarlas, invitar miembros, aceptar/revocar invitaciones y administrar roles.
- Backend y frontend permiten consultar detalles de tareas, añadir/actualizar elementos de lista y publicar comentarios.
- No hay feed de actividad persistido; la interfaz informa que esa sección todavía no está disponible.
- Hay cobertura automatizada insuficiente para dar por cerrados estos flujos.

### Fase 3: Balance y recurrencias — balance backend implementado; recurrencias pendientes

- El balance consulta tiempo estimado/real, esfuerzo y tareas por miembro desde el backend; no ofrece filtros de periodo.
- El esquema reserva tablas de recurrencias y ocurrencias, pero no hay servicio, endpoints ni UI para gestionarlas.
- Criterio de cierre pendiente: definir y verificar reglas de creación de ocurrencias y periodos del balance.

### Fase 4: Administración de plataforma — backend parcial, interfaz pendiente

- Solo administradores de plataforma pueden consultar usuarios y hogares o cambiar estados de cuenta.
- El backend expone consulta de usuarios/hogares y activación/suspensión de usuarios; hay tabla de auditoría para cambios de estado.
- No hay interfaz de administración ni flujo de MFA; la comprobación de admin excluye cuentas con MFA habilitado.

### Fase 5: Preparación de producción — guía disponible, validación operativa pendiente

- El despliegue sirve el dominio por HTTPS y no expone MariaDB públicamente.
- Migraciones, health check, copias y restauración se verifican en el entorno de producción.
- La guía describe despliegue y health checks HTTP; HTTPS y verificación de restauración siguen pendientes.
- Criterio de cierre: validar HTTPS, aislamiento de base de datos, migración, backup/restauración y build en el servidor real.

## Desarrollo

Revisa primero el `Makefile` raíz. Los comandos principales son `make dev-up`, `make dev-watch`, `make test` y `make frontend-build`.
