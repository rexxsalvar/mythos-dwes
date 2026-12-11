# Requisitos y alcance

Revisión del 11/12/2026. Las [correcciones de S1](revision-sprint-1.md) fijan las reglas de Mythos. El [calendario actualizado](calendario.md) reparte los mínimos entre nueve sprints y una semana de consolidación.

## Alcance obligatorio corregido

| Requisito | Aplicación en Mythos | Sprint / backlog |
|---|---|---|
| Propuesta, registro, Git y tablero coherentes | Nombre Mythos, exclusiones, enlaces y criterios de aceptación actualizados | 1 y revisión del 20/10; T-01 a T-06 |
| E-R, claves, índices, migraciones, factories, seeders y pruebas iniciales | Modelo publicado: 32 tablas de negocio; relaciones 1:N, N:N y pivotes con datos propios | 2; T-07 |
| Autenticación y roles con Laravel-permission | Cinco roles obligatorios de S3: cliente, administrador, recepción, game master y mantenimiento; implementados | 3; HU-01 |
| Cinco policies | ReservationPolicy, GameSessionPolicy, ExperiencePolicy, RoomPolicy e IncidentPolicy implementadas y probadas con casos permitidos y denegados | 3-4; HU-01 a HU-09 |
| Cinco CRUD | Experiencias, salas, sesiones, reservas e incidencias | Livewire 6-7 y API 8-9; HU-02 a HU-10 |
| FormRequest y componentes reutilizables | Validación de formularios con más de dos campos y componentes de entrada, fechas, select, etiquetas y casillas | 3-7; T-08 |
| Siete clases Livewire | Cinco gestores CRUD, agenda y preparación de partidas | 5-7; HU-06, HU-08 |
| Siete scopes | Catálogo, reservas futuras/afectadas, reservas activas, disponibilidad, incidencias, tarifas y mantenimiento por periodo; cuatro consultas complejas verificadas | 4; HU-02 a HU-09 |
| Siete recursos API | User, Experience, Room, GameSession, Reservation, Rate e Incident | 8-9; HU-10 |
| Autorización API | User, Reservation e Incident siempre autenticados. Las escrituras de experiencias y salas son administrativas y aplican las mismas reglas que la web. | 8-9; HU-10 |
| Siete comandos Artisan | Caducidad, revisión de afectadas, informes mensual y diario, recordatorios, resultados y mantenimiento. Tres se invocan desde administración. | 4-5; T-09 |
| Cinco pares evento-listener | Confirmación, cancelación, incidencia, finalización de partida y solicitud de documento | 5; HU-11 |
| Cinco jobs, tres en cola | Correo al cliente, aviso interno y documento en cola. Caducidad y revisión de reservas de forma síncrona. | 5; HU-11, T-09 |
| Cinco correos | Confirmación, recordatorio, cancelación, incidencia interna y resultado | 5; HU-11 |
| Cinco PDF, tres complejos | Informes complejos mensual de actividad, diario de operaciones y mantenimiento. Documentos simples justificante de reserva y diploma de participación. | 6-7; HU-12 |
| Interfaz bilingüe obligatoria | Español e inglés en navegación, formularios, validación, pantallas y correos. El idioma de juego se asigna a cada sesión. | 6-7; HU-13 |
| Pest y cobertura mínima del 85 % | Informe medido sobre el código de aplicación y pruebas de reglas, permisos, concurrencia y documentos | 9; T-10 |
| Documentación API y revisión de todos los mínimos | Contrato, errores, permisos, evidencia y versión candidata | 8-9; HU-10, T-11 |
| Demo, defensa y entrega | Semana de consolidación del 08/02 al 14/02/2027 | Consolidación; T-12 |

Los nombres de clases, informes y automatizaciones y sus criterios comprobables están en la [revisión del sprint 1](revision-sprint-1.md). Se conserva el [modelo implementado el 18/10](modelo-datos.md), con los ajustes posteriores identificados expresamente.

## Reglas académicas acordadas

- Una sesión es privada para un solo grupo: como máximo una reserva activa, pendiente o confirmada.
- Pendiente bloqueada durante **15 minutos**, con vencimiento anterior al comienzo de la preparación si este llega antes. No se aceptan nuevas reservas cuando ha comenzado la preparación.
- Preparación de **30 minutos antes del inicio**. Sala y game master se ocupan en `[inicio - 30 minutos, fin)`; se rechazan intersecciones incluso con escrituras concurrentes.
- Estados: pending, confirmed, completed, cancelled y expired. Caducidad cada minuto y comprobación transaccional al reservar o confirmar; no se depende solo del planificador.
- Al confirmar se conservan precio total del grupo, moneda y número de participantes. Editar Rate no altera el histórico de la reserva.
- Cancelación de confirmadas con al menos 24 horas de antelación. Las nuevas reservas conservan la versión de condiciones; no se aplica retroactivamente a registros sin condiciones conocidas.
- Las incidencias críticas bloquean nuevas reservas e inicio; las confirmadas afectadas se revisan. Resolver una incidencia no libera otros bloqueos activos.

Los 15 y 30 minutos fueron aprobados por el alumno el 20/10 y las 24 horas de cancelación el 13/11. Son decisiones académicas, no condiciones comerciales verificadas de Mythos. Están implementadas en los servicios de S4. La caducidad tiene entrada en el planificador; su ejecución periódica requiere mantener activo dicho proceso.

## Ampliaciones y exclusiones

La valoración de partidas (HU-14), los bonos regalo (HU-15) y la exportación a Excel (HU-16) son opcionales. El diploma de participación forma parte de HU-12. El correo de resultado es obligatorio y se procesa de forma independiente.

Pagos online, QR, pasaporte de escapista, logística física de bonos y publicación en producción quedan fuera de la entrega inicial. Se registran cobros manuales; no se implementa contabilidad ni facturación fiscal. El negocio real aporta contexto, pero la cobertura académica se demuestra mediante los criterios y evidencias del proyecto.

## Decisiones e impactos pendientes

- Condiciones definitivas de cobro, inventario inicial real y penalizaciones de pistas. Los cobros se acreditan con las transacciones registradas.
- Comprobar el nombre Mythos en el registro externo del centro; su cambio no se da por realizado desde este repositorio.
- Antes de HU-09/HU-12: nueva migración para minutos de intervención y tipos `daily_report` y `maintenance_report` en documentos. No se cambian datos ni migraciones de S2 con esta revisión documental.
