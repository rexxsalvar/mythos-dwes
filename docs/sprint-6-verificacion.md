# Sprint 6 · Livewire e informes

Periodo del 30 de noviembre al 13 de diciembre de 2026. La [ficha de la tarea](https://aulavirtual.iescierva.net/mod/assign/view.php?id=36486) publica el plazo. El [calendario del aula](https://aulavirtual.iescierva.net/mod/page/view.php?id=28709) fija los criterios técnicos.

| Criterio | Implementación |
|---|---|
| Tres clases Livewire nuevas, cuatro acumuladas | `ExperiencesManager`, `RoomsManager` y `PreparationPanel`; se conserva `AgendaBrowser` de S5. |
| Dos CRUD completos | Listar, crear, editar y archivar experiencias y salas en administración. Comparten validación con los FormRequests existentes y hacen las escrituras mediante `CatalogService` con las policies de cada modelo. |
| Tercera clase de operación | Los operadores autorizados registran comprobaciones de la plantilla de una sesión y pueden rectificarlas antes de iniciar la partida. Se guarda quién comprobó el punto y cuándo. Las sesiones con una plantilla asignada conservan esa versión. |
| Dos PDF | Justificante privado de reserva e informe mensual de actividad. Los dos se generan a partir de registros de Mythos. |
| Primera versión en español e inglés | Selector ES/EN conservado en la sesión, navegación de la zona de trabajo, panel de administración, CRUD, panel de preparación y textos de los documentos. Las etiquetas definidas en registros, como el nombre de una sala, conservan su propio texto. El idioma de juego se conserva en cada sesión. |
| Estados de interfaz | Los cambios muestran el estado de carga, errores de campo, confirmación de archivo y resultado de la operación. |

## Comprobación en navegador

1. Desde **Administración**, abre **Experiencias** y **Salas**. Crea un registro, edítalo y archívalo. Prueba un formulario incompleto y comprueba el error junto al campo. La restricción de archivar con reservas futuras sigue aplicándose.
2. Desde **Agenda**, abre una sesión asignada con plantilla de preparación. Marca o desmarca un punto. Recepción puede consultar el detalle autorizado y el game master solo accede a sus sesiones.
3. En una reserva confirmada de tu cuenta, solicita el justificante. Con la cola de base de datos, procesa el trabajo mediante `php artisan queue:work database --stop-when-empty`. Vuelve a abrir la reserva y descarga el PDF. El trabajo almacena el archivo en el disco privado, con su huella SHA-256. Una solicitud preparada en S5 admite generación a partir de sus datos ya guardados.
4. En **Administración**, elige mes y filtros en **Informe mensual de actividad** y descarga el PDF. Para los seeders históricos hay sesiones en octubre de 2026.
5. Cambia a **EN**, vuelve a abrir uno de los gestores y envía un formulario incompleto. Comprueba los textos y los mensajes de validación.

## Cómo se calcula el informe

El mes se interpreta en Europe/Madrid y filtra por inicio de la sesión. Los filtros de local, sala y experiencia determinan el conjunto de sesiones. El estado de reserva acota las reservas incluidas. La ocupación divide las sesiones con reserva seleccionada confirmada o completada entre las ofertadas, excluyendo las sesiones canceladas. Con cero sesiones ofertadas se muestra un guion.

El importe reservado y los participantes proceden de las confirmadas y completadas. Cobros y devoluciones cuentan las transacciones liquidadas de las reservas incluidas hasta la generación del documento. El neto es la resta de ambos y las monedas se agregan por separado. El PDF muestra el resumen, los subtotales por día y experiencia y el detalle paginado. La consulta JSON del sprint anterior conserva su ruta.

## Auditoría de formularios

| Formulario con más de dos campos | Validación |
|---|---|
| Registro y perfil | `RegisterRequest` y `UpdateProfileRequest`. |
| Experiencias y salas | `ExperienceRequest` y `RoomRequest` en HTTP. Livewire usa los mismos conjuntos de reglas mediante `rulesFor`. |
| Programación y edición de sesión | `ScheduleSessionRequest`. |
| Reserva con cliente indicado por personal | `HoldReservationRequest`. |
| Alta de incidencia | `ReportIncidentRequest`. |
| Filtros de agenda | `AgendaFilterRequest` y su conjunto compartido `filterRules` desde Livewire. |
| Filtros del informe mensual PDF | `MonthlyActivityPdfRequest`, con autorización de administración. |

Los formularios usan los componentes Blade de entrada, fecha, selector, etiqueta y casilla según el tipo de dato.

## Pruebas

La suite completa pasa con 154 pruebas y 866 comprobaciones. Se verificaron en Chrome el cambio de idioma, los mensajes de validación, el guardado desde Livewire y una comprobación de preparación. Se renderizaron visualmente el justificante y el informe de varias páginas.

```powershell
php vendor/pestphp/pest/bin/pest tests/Feature/SprintSixTest.php
php vendor/pestphp/pest/bin/pest
```

La suite comprueba los CRUD, límites de aforo e historial, permisos en acciones Livewire, asignación de la sesión, cambio de idioma, mensajes de validación, descarga de los PDF, conservación del precio histórico y totales con varias transacciones por reserva. La prueba de S5 sigue verificando la ejecución del justificante desde la cola de SQLite.
