# Calendario de sprints

Plan de nueve sprints y una semana de consolidación, alineado con el [calendario publicado en el aula](https://aulavirtual.iescierva.net/mod/page/view.php?id=28709) tras la revisión docente de S4. Los criterios de cada tarjeta se detallan en el [backlog](backlog.md).

| Sprint | Fechas | Resultado y criterio de aceptación | Elementos |
|---|---|---|---|
| 1 | 21/09/2026 - 04/10/2026 | Propuesta, nombre Mythos, exclusiones, Git y tablero. Revisión del 20/10: cantidades corregidas y criterios coherentes en propuesta y backlog. | T-01 a T-06 |
| 2 | 05/10/2026 - 18/10/2026 | E-R, modelos, relaciones 1:N/N:N, pivote con datos propios, migraciones, factories, seeders y reconstrucción. Evidencia publicada; corrección docente aún no recibida. | T-07 |
| 3 | 19/10/2026 - 01/11/2026 | Implementado el 26/10: acceso web, cinco roles, rutas, ReservationPolicy y GameSessionPolicy de consulta, FormRequest, cinco componentes y pruebas. Flujo validado de perfil y consultas propias/asignadas. | HU-01 |
| 4 | 02/11/2026 - 15/11/2026 | Enunciado completo implementado el 13/11: cinco policies probadas, siete scopes con cuatro consultas complejas, cuatro comandos con invocación desde administración, servicios reutilizables y validación/componentes. Caducidad, preparación, cancelación, histórico y concurrencia verificados. | HU-02 a HU-05, T-08; parte de T-09 |
| 5 | 16/11/2026 - 29/11/2026 | Siete comandos acumulados, cinco pares evento-listener, cinco jobs con tres en cola y cinco correos. AgendaBrowser como primera clase Livewire de consulta y pruebas de flujo web, cola y correo. | HU-06, HU-11 y T-09 |
| 6 | 30/11/2026 - 13/12/2026 | Tres clases Livewire nuevas, dos CRUD completos, justificante e informe mensual PDF, primer recorrido ES/EN y auditoría de formularios y pruebas. | HU-06, HU-08, HU-12 y HU-13 |
| 7 | 14/12/2026 - 10/01/2027 | Tres gestores Livewire adicionales para sesiones, reservas e incidencias. Completar la interfaz ES/EN. Generar los informes diario y de mantenimiento y el diploma de participación. Al cierre habrá siete clases Livewire, cinco CRUD y cinco PDF, tres complejos. | HU-06, HU-08, HU-09, HU-12 y HU-13 |
| 8 | 11/01/2027 - 24/01/2027 | API versionada con siete recursos preparados, tres CRUD completos y al menos uno de los recursos reservados a acceso autenticado. Pruebas y documentación inicial. | HU-10 |
| 9 | 25/01/2027 - 07/02/2027 | Completar los dos CRUD y los dos recursos autenticados restantes. Documentar la API, medir al menos el 85 % de cobertura de Pest y preparar la versión candidata tras auditar M0–M19. | HU-10, T-10 y T-11 |
| Consolidación | 08/02/2027 - 14/02/2027 | Integrar, resolver defectos, reconstruir el proyecto, repetir pruebas y preparar demostración, defensa y entrega final según el plazo publicado en el aula. | T-12 |

El sprint 7 cubre el tramo navideño del calendario común. La consolidación es una semana de cierre fuera de los nueve sprints.

La revisión documental de S1 del 20/10 no modifica las fechas originales ni implica reimplementar S2. Los dos ajustes de esquema derivados de los nuevos informes están registrados en la [revisión](revision-sprint-1.md#8-impacto-sobre-el-sprint-2-ya-preparado) y tienen dependencia antes de sus funciones.

El enunciado de S3 recibido el 26/10 adelanta la segunda policy, validación y componentes de los formularios existentes. T-08 conserva la aplicación a futuros CRUD en S4; estos no se dan por completados con las consultas de S3.

Las evidencias de [S4](sprint-4-verificacion.md), [S5](sprint-5-verificacion.md) y [S6](sprint-6-verificacion.md) recogen lo comprobado en cada entrega.
