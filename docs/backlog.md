# Product Backlog

Revisión del 11/12/2026. Se conservan las 16 historias y las 12 tareas. P1 indica trabajo obligatorio o de núcleo, P2 un complemento de producto y P3 una ampliación opcional. La planificación sigue el [calendario docente](https://aulavirtual.iescierva.net/mod/page/view.php?id=28709) y el estado de Mythos se documenta en el [calendario del proyecto](calendario.md).

## Plan de nueve sprints

| Sprint | Periodo | Incremento y tarjetas |
|---|---|---|
| 1 | 21/09–04/10/2026 | Propuesta, repositorio y tablero. T-01 a T-06. |
| 2 | 05/10–18/10/2026 | Modelo, migraciones, relaciones y datos de prueba. T-07. |
| 3 | 19/10–01/11/2026 | Acceso, roles, rutas, dos policies y validación. HU-01, T-08. |
| 4 | 02/11–15/11/2026 | Cinco policies, siete scopes, cuatro comandos y servicios de catálogo, agenda y reservas. HU-02 a HU-05, T-08 y T-09. |
| 5 | 16/11–29/11/2026 | Siete comandos acumulados, eventos, jobs, correos y primera clase Livewire. HU-06, HU-08, HU-09, HU-11 y T-09. |
| 6 | 30/11–13/12/2026 | Cuatro clases Livewire acumuladas, dos CRUD, dos PDF y un primer recorrido ES/EN. HU-06, HU-08, HU-12, HU-13 y T-08. |
| 7 | 14/12/2026–10/01/2027 | Completar siete clases Livewire, cinco CRUD, cinco PDF (tres complejos) y los dos idiomas en la interfaz funcional. HU-06, HU-08, HU-09, HU-12 y HU-13. |
| 8 | 11/01–24/01/2027 | API versionada con siete recursos preparados, tres CRUD y al menos uno de los recursos reservados a acceso autenticado. HU-10. |
| 9 | 25/01–07/02/2027 | Cinco CRUD de API, tres recursos autenticados, contrato completo, cobertura medida del 85 % y versión candidata. HU-10, T-10 y T-11. |

Del 08/02 al 14/02/2027 se reserva la [semana de consolidación](calendario.md) para integrar, corregir, verificar y preparar la defensa y la entrega. Se planifica fuera de los nueve sprints.

## Tareas del sprint 1

| ID | Prioridad | Entregable | Criterio de aceptación |
|---|---|---|---|
| T-01 | P1 | Tema y alcance | Mythos como nombre definitivo; reglas académicas y exclusiones diferenciadas de las condiciones reales del negocio. EscapeHub solo como origen del material. |
| T-02 | P1 | Propuesta formal | PDF breve revisado con siete recursos API, cinco CRUD/policies, siete scopes/Livewire/comandos, cinco pares evento-listener/jobs/correos, cinco PDF funcionales de los que tres son complejos, ES/EN y 85 % obligatorio. |
| T-03 | P1 | Git local | Rama main, historial conservado y exclusión de secretos, dependencias y temporales. |
| T-04 | P1 | Backlog | 28 elementos sin duplicados, criterios comprobables y dependencias actualizadas con las correcciones. |
| T-05 | P1 | Tablero local | Seis estados, límites y separación entre planificación e implementación. |
| T-06 | P1 | GitHub y Projects | Repositorio y tablero existentes, enlaces públicos, rama main y criterios de las tarjetas coherentes con la revisión; no crear otro proyecto. |

## Historias de usuario

### HU-01 · Acceso y permisos

**P1 · Sprint 3 · Depende de T-07. Implementada el 26/10/2026 según el nuevo enunciado.** Como cliente o personal, quiero acceder a mi área con las operaciones de mi perfil.

- Registro, inicio y cierre de sesión; sesiones renovadas, recordar acceso y límite de intentos.
- Cinco roles efectivos con Laravel-permission: cliente, recepción, game master, mantenimiento y administrador.
- Rutas nombradas por área con middleware; anónimo redirigido a acceso (401 si solicita JSON), autenticado sin permiso recibe 403.
- ReservationPolicy para reservas propias/personal autorizado y GameSessionPolicy para partidas asignadas/personal autorizado, aplicadas en consultas reales.
- Registro siempre como cliente; perfil propio validado sin permitir cambio de rol, identidad o activación. Cuentas desactivadas sin acceso.
- FormRequest y componentes en los cuatro formularios existentes; errores junto al campo y datos válidos conservados.
- Pruebas y flujo de demostración: [evidencia S3](sprint-3-verificacion.md). API y métodos de escritura futuros se desarrollan en sus historias, sin darse por implementados aquí.

### HU-02 · Catálogo de experiencias

**P1 · Sprint 4 · Depende de HU-01.** Como visitante, quiero elegir una experiencia y conocer sus tarifas.

- Listado/detalle con duración, capacidad, ubicación y tarifas de grupo vigentes; scopes published y effectiveForGroup.
- CRUD completo de experiencias con ExperiencePolicy: escrituras administrativas e histórico conservado.
- ES/EN de la ficha e idioma disponible para jugar tratados por separado; datos demo sin clientes reales.
- Editar Rate no recalcula el precio ni los participantes de reservas confirmadas.

Estado S4. Núcleo del catálogo web implementado y verificado. La traducción completa de la ficha pública se cierra con HU-13 en S7.

### HU-03 · Salas y sesiones

**P1 · Sprint 4 · Depende de HU-02.** Como administrador, quiero ofrecer sesiones que podamos atender.

- CRUD completos de salas y sesiones con experiencia, horario, game master y estado; RoomPolicy y autorización de agenda.
- Preparación académica de 30 minutos antes del inicio: ocupación de sala y responsable en [inicio - 30 minutos, fin).
- Rechazar intersecciones de sala o game master incluso con dos altas/cambios concurrentes; permitir límites contiguos.
- No ofrecer sesiones canceladas, en preparación ya iniciada o afectadas por bloqueos/incidencias críticas.

Estado S4 del 13/11: implementada y verificada con `ScheduleSession` y `CatalogService`. Las sesiones con historial no se reprograman y el archivo conserva las relaciones.

### HU-04 · Reservar una partida

**P1 · Sprint 4 · Depende de HU-03.** Como cliente, quiero reservar una sesión exclusiva para mi grupo.

- Validar aforo y calcular el precio en servidor. Una reserva pending o confirmed por sesión como máximo.
- Pending bloquea 15 minutos, hasta el inicio de preparación si llega antes; guardar expires_at. Tras vencer no se confirma.
- Reservar/caducar/confirmar dentro de transacción con bloqueo de escritura y restricción única; dos peticiones concurrentes dejan una sola activa.
- Aplicar los estados pending, confirmed, completed, cancelled y expired y sus transiciones según la revisión.
- Al confirmar conservar players, total_cents, currency, tarifa y fecha; posteriores cambios de Rate no recalculan el histórico.
- Scopes upcoming y activeAt usados en consultas funcionales. La limpieza al reservar no depende solo del comando periódico.

Estado S4 del 13/11: creación, caducidad, modificación pendiente y confirmación implementadas. El cierre de la partida y el estado completed pertenecen al flujo HU-08 de S5.

### HU-05 · Consultar y cancelar reservas

**P1 · Sprint 4 · Depende de HU-04.** Como cliente, quiero consultar mi reserva y cancelarla según las condiciones.

- Historial y detalle del titular o personal autorizado mediante ReservationPolicy.
- Validar estado y antelación acordada antes de cancelar; conservar la reserva y registrar la transición.
- Liberar la sesión solo si no persisten bloqueos y sigue siendo ofertable; cancelación y confirmación concurrentes no producen estados contradictorios.
- Cambios de grupo/importe por operación autorizada y con antes/después; no aplicar cambios de catálogo a reservas confirmadas automáticamente.
- Plazo académico aprobado el 13/11: al menos 24 horas antes del inicio para confirmadas; pendientes mientras su bloqueo siga vigente. Conservar versión de condiciones; no aplicarlas retroactivamente a reservas sin condiciones conocidas.

Estado S4 del 13/11: implementada y verificada. Los cambios de grupo solo se permiten en pendientes, por personal autorizado y con registro del antes/después.

### HU-06 · Gestión interactiva

**P1 · Sprints 5 a 7 · Depende de HU-02 a HU-05 y HU-09 para su CRUD.** Como personal, quiero gestionar la actividad sin recargas completas.

- Siete clases Livewire: ExperiencesManager, RoomsManager, SessionsManager, ReservationsManager, IncidentsManager, AgendaBrowser y PreparationPanel.
- Cinco CRUD completos en los cinco gestores; agenda filtrable y panel de preparación usados en pantallas reales.
- Aplicar las cinco policies; siete scopes del inventario utilizados. Disponibilidad e incidencias incluyen relaciones y condiciones complejas.
- FormRequest y componentes Blade de T-08 reutilizados; no contar componentes Blade como clases Livewire.

Estado S6. La agenda, `ExperiencesManager`, `RoomsManager` y `PreparationPanel` funcionan. En S7 se completan `SessionsManager`, `ReservationsManager` e `IncidentsManager`. [Evidencia S6](sprint-6-verificacion.md)

### HU-07 · Equipos

**P2 · Tras completar los mínimos · Depende de HU-04.** Como cliente, quiero asociar reservas y resultados a mi equipo.

- N:N equipos-usuarios con función y fecha de incorporación en el pivote.
- Solo usuarios autorizados gestionan el equipo; participantes sin cuenta cuentan para el aforo.
- Cambiar la composición de un equipo no modifica los participantes históricos de una reserva.

### HU-08 · Preparación y resultados

**P1 · Sprints 5 a 7 · Depende de HU-03 y HU-04.** Como game master, quiero preparar y cerrar mis partidas.

- Llegada y lista de preparación y comprobaciones obligatorias. GameSessionPolicy ya limita consultas en S3; en esta historia se amplía a las acciones de la partida asignada o administración.
- Pistas N:N con momento y penalización; resultado final único con tiempo y éxito.
- `PreparationPanel` registra las comprobaciones y el detalle de sesión registra el resultado. La operación de inicio debe exigir las comprobaciones obligatorias y la disponibilidad de la sala.
- Al registrar la finalización se emite `GameSessionCompleted`. El comando recupera resultados ya guardados que tengan una reserva completada.

Estado S6. El detalle permite registrar el resultado y el panel guarda comprobaciones en sesiones con plantilla. La llegada, las pistas y el flujo de inicio siguen pendientes.

### HU-09 · Incidencias y mantenimiento

**P1 · Sprints 5 y 7 · Depende de HU-03.** Como técnico, quiero resolver averías y registrar el trabajo realizado.

- CRUD completo de incidencias y gestión de actuaciones con técnico, gravedad, estado y minutos reales de intervención.
- Incorporar duration_minutes nullable mediante nueva migración, sin inventar tiempos de registros anteriores; base para el informe de mantenimiento.
- IncidentPolicy limita acceso y cambios; scopes requiringAttention y performedBetween usados por consultas e informe.
- Incidencia crítica bloquea reservas e inicio; confirmadas afectadas marcadas para revisión; resolver una no elimina otros bloqueos.

Estado S5. El alta de incidencias activa el aviso interno y la revisión de reservas afectadas. La gestión de actuaciones y el resto del CRUD quedan pendientes.

### HU-10 · API para clientes externos

**P1 · Sprints 8 y 9 · Depende de HU-02 a HU-05 y HU-09.** Como cliente externo, quiero consultar oferta y gestionar reservas con autorización.

- Siete recursos: User, Experience, Room, GameSession, Reservation, Rate e Incident.
- Cinco CRUD completos: Experience, Room, GameSession, Reservation e Incident; User y Rate ofrecen consultas según la matriz.
- S8 prepara las siete representaciones e implementa Experience, Room y Reservation. S9 añade los CRUD de GameSession e Incident y completa la protección de los recursos User e Incident.
- User, Reservation e Incident siempre autenticados con Sanctum. Experiencias y salas con escrituras administrativas; sesiones gestionadas por personal autorizado.
- Mismas policies/reglas que en web; sin reservas ajenas ni datos personales en disponibilidad pública; errores 401/403 comprobables.
- Contrato con operaciones, filtros, paginación, ejemplos, errores, autenticación y bajas/cancelaciones; Team y MaintenanceAction quedan como modelos internos.

### HU-11 · Avisos y trabajo en segundo plano

**P1 · Sprint 5 · Depende de HU-04, HU-05 y de los disparadores de HU-08 y HU-09.** Como cliente o personal, quiero recibir los avisos del flujo de reservas y partidas.

- Cinco pares evento-listener: ReservationConfirmed/QueueReservationConfirmation; ReservationCancelled/QueueReservationCancellation; IncidentReported/HandleIncidentImpact; GameSessionCompleted/QueueSessionResult; DocumentRequested/QueueDocumentGeneration.
- Cinco jobs: SendCustomerEmail, SendIncidentAlert y GenerateDocument en cola; ExpirePendingReservations y ReviewAffectedReservations síncronos.
- Cinco correos: confirmación, recordatorio, cancelación, incidencia interna y resultado. El correo de resultado funciona de forma independiente de la emisión del diploma.
- Eventos después del commit, registro de envíos y claves para evitar duplicados; comprobar errores y reintentos. Sin recordatorios de canceladas/vencidas.
- Desde S6 la cola genera el justificante y la aplicación controla su descarga. La [guía de operación](operacion-colas.md) explica el planificador, el worker y la recuperación tras agotar los intentos.

Estado S5. Flujos y pruebas recogidos en la [verificación de automatizaciones](sprint-5-verificacion.md).

### HU-12 · Documentos e informes

**P1 · Sprints 6 y 7 · Depende de HU-04, HU-08, HU-09 y HU-11.** Como cliente o personal, quiero descargar documentos e informes verificables.

El inventario obligatorio comprende cinco PDF. Cada estado corresponde a la generación y descarga en la aplicación.

| PDF | Complejidad | Sprint | Estado y evidencia |
|---|---|---|---|
| Justificante de reserva | Simple | 6 | Implementado. Se genera en cola con los datos históricos de la reserva. |
| Informe mensual de actividad | Complejo | 6 | Implementado. Incluye filtros, ocupación, importes y detalle. |
| Informe diario de operaciones | Complejo | 7 | Pendiente. Verifica sesiones, participantes y carga del personal. |
| Informe de mantenimiento | Complejo | 7 | Pendiente. Verifica incidencias, actuaciones y tiempos. |
| Diploma de participación | Simple | 7 | Pendiente. Se emite para una partida finalizada con resultado registrado y se vincula a su reserva. |

- Justificante: referencia, sala, fecha, participantes, precio histórico y moneda.
- Diploma: experiencia, fecha, resultado y referencia de la partida. Una solicitud repetida reutiliza el documento asociado y el acceso se limita al titular o personal autorizado.
- Mensual: mes/local/experiencia/sala/estado; sesiones ofertadas y ocupadas, porcentaje, participantes, reservado, cobrado, devoluciones y neto por día y experiencia.
- Diario: día/local/sala/experiencia/game master/estado; detalle de sesiones y participantes; sesiones y minutos de juego/preparación por sala y responsable.
- Mantenimiento: periodo/sala/gravedad/estado/técnico; incidencias y actuaciones; recuentos únicos, minutos de intervención y media de resolución.
- Aplicar filtros y agregados de la revisión sin multiplicar totales por joins; comprobar casos vacíos y varias filas relacionadas, paginación y subtotales.
- Informes para personal autorizado; justificante y diploma para el titular o personal autorizado. Ampliar previamente el CHECK de documentos con `daily_report` y `maintenance_report`, conservando los registros.
- Los dos PDF del sprint 6 están descritos en su [guía de verificación](sprint-6-verificacion.md).

### HU-13 · Dos idiomas

**P1 · Sprints 6 y 7 · Depende de HU-06.** Como usuario, quiero usar la interfaz en español o inglés.

- Selector ES/EN; navegación, formularios, validación, pantallas y correos traducidos; elección conservada durante la sesión.
- Cambiar idioma no modifica datos ni permisos; mantener fallback para contenido sin traducción.
- Separar idioma de interfaz de idioma de juego; no dar por ofrecida una partida en inglés por traducir su ficha.
- S6 incluye el primer recorrido ES/EN en administración y sus gestores. S7 completa la interfaz funcional.

### HU-14 · Valoración de la partida

**P3 · Tras completar los mínimos · Depende de HU-08.** Como cliente, quiero valorar la partida.

- Una valoración por reserva completada, solo del titular y con moderación administrativa.

### HU-15 · Bono regalo

**P3 · Tras completar los mínimos · Depende de HU-04.** Como cliente, quiero canjear una experiencia regalada.

- Código con vigencia y uso único; dos solicitudes simultáneas no lo consumen dos veces.
- Validar importe o grupo cubierto según condiciones acordadas; pago online y logística física excluidos.

### HU-16 · Exportación de actividad

**P3 · Tras completar los mínimos · Depende de HU-12.** Como administrador, quiero analizar la actividad fuera de la aplicación.

- Excel con los mismos filtros y totales que el informe; acceso administrativo y sin datos personales innecesarios.

## Tareas técnicas posteriores

| ID | Prioridad / sprint | Trabajo | Criterio de aceptación |
|---|---|---|---|
| T-07 | P1 / 2 | Modelo de datos | E-R justificado, claves/índices, al menos siete modelos preparados, relaciones y pivote desde código, factories, seeders, pruebas iniciales y reconstrucción. Evidencia del 18/10 conservada; impactos de la corrección de S1 anotados, no presentados como corrección docente de S2. |
| T-08 | P1 / 3 a 7 | Validación y componentes | FormRequest en los formularios de más de dos campos y componentes reutilizados. El sprint 6 deja un inventario de formularios auditados para extenderlo a las pantallas nuevas. |
| T-09 | P1 / 4 y 5 | Siete comandos Artisan | S4 aporta los cuatro primeros y tres invocaciones autorizadas desde administración. S5 completa reservations:remind, reports:maintenance y sessions:send-results. Los informes de este tramo se consultan en JSON. |
| T-10 | P1 / 9 | Pest y cobertura obligatoria | Medir al menos el 85 % del código de aplicación. Comprobar permisos, aforo, caducidad, concurrencia, preparación, precio histórico, cinco correos, colas, cinco PDF e interfaz ES/EN. |
| T-11 | P1 / 9 | Cierre técnico | Contrato API final, auditoría M0–M19 y versión candidata reproducible con historial, enlaces y evidencia. |
| T-12 | P1 / Consolidación | Demo y entrega | Integración, recorridos de permisos, reservas, informes e idiomas y guion de defensa. Consultar el plazo de entrega en el aula y comprobar el nombre Mythos en el registro docente. |

## Definición de terminado

Una tarjeta funcional pasa a Hecho cuando cumple sus criterios con código y evidencia, sin defectos que impidan usarla. Documentar una función no la implementa. En las tareas documentales se revisan contenido, enlaces y maquetación. Las ampliaciones esperan a los mínimos y las correcciones no crean tarjetas duplicadas.

El enunciado de S3 del 26/10 prevalece sobre la previsión de una sola policy y validación/componentes en S4. Se conserva la evidencia de S2 y no se completan otras historias por disponer de sus páginas de consulta.

La revisión docente de S4 pide alinear los hitos y el inventario de PDF con el calendario vigente. La de S5 añade la comprobación de recuperación tras agotar los intentos y la guía de operación.
