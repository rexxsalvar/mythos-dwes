# Sprint 5 · Automatización y primera clase Livewire

Periodo del 16 al 29 de noviembre de 2026. El cierre recoge los mínimos del [calendario del aula](https://aulavirtual.iescierva.net/mod/page/view.php?id=28709).

| Criterio | Implementación |
|---|---|
| Siete comandos de dominio | `reservations:expire`, `incidents:review-reservations`, `reports:monthly`, `reports:daily`, `reservations:remind`, `reports:maintenance` y `sessions:send-results`. |
| Tres invocaciones desde código | Las operaciones autorizadas de administración ejecutan caducidad, revisión e informe mensual desde `OperationalCommandController`. |
| Tres trabajos en cola | `SendCustomerEmail`, `SendIncidentAlert` y `GenerateDocument`. |
| Dos trabajos síncronos | `ExpirePendingReservations` se usa en su comando. `ReviewAffectedReservations` se usa en su comando y al registrar una incidencia crítica. |
| Cinco correos | Confirmación, recordatorio, cancelación, aviso interno y resultado. Cada tipo tiene asunto y contenido propios en español e inglés. |
| Una clase Livewire de consulta | `AgendaBrowser`, en `/personal/sesiones`. Filtra por fechas locales y sala, pagina y vuelve a validar acceso en cada interacción. Un game master conserva el acceso a sus partidas asignadas. |

## Disparadores

| Acción | Evento y listener | Efecto |
|---|---|---|
| El personal confirma la reserva | `ReservationConfirmed` → `QueueReservationConfirmation` | Avisa al contacto con la tarifa de grupo guardada. |
| Se cancela la reserva | `ReservationCancelled` → `QueueReservationCancellation` | Avisa al contacto. |
| El técnico o administración registra una incidencia | `IncidentReported` → `HandleIncidentImpact` | Avisa al técnico asignado o a administración si falta un técnico activo. Las incidencias críticas marcan reservas futuras que requieren revisión. |
| El operador autorizado registra el resultado | `GameSessionCompleted` → `QueueSessionResult` | Avisa al titular con el resultado y el tiempo registrado. |
| El titular o el personal con permiso solicita el justificante | `DocumentRequested` → `QueueDocumentGeneration` | Guarda una copia de los datos necesarios para emitir el justificante. |

Los eventos se publican después de confirmar su transacción. La tabla `notification_deliveries` registra el destino, los intentos y el resultado del envío. La clave única evita volver a programar la misma operación. Los jobs de correo tienen hasta tres intentos. El recordatorio se busca cada 15 minutos entre las confirmadas de las próximas 24 horas y se comprueba de nuevo al ejecutarlo.

El informe de mantenimiento usa días completos de Europe/Madrid y admite filtro de sala. Cuenta las incidencias registradas en el intervalo por gravedad y estado actual. Agrega las actuaciones por técnico según la fecha de la actuación, aunque la incidencia se abriera antes. El informe de este sprint se consulta en JSON. La cola prepara los datos del justificante y la emisión de PDF se desarrolla a partir del sprint 6.

## Verificación

La suite completa pasa con 147 pruebas y 747 comprobaciones. Las 10 pruebas del sprint aportan 101 comprobaciones. También pasan la reconstrucción y siembra en SQLite en memoria y la compilación de Vite.

```powershell
php vendor/pestphp/pest/bin/pest tests/Feature/SprintFiveAutomationTest.php
php vendor/pestphp/pest/bin/pest
php artisan event:list
php artisan schedule:list
php artisan reports:maintenance 2026-11-16 2026-11-29
```

La prueba de confirmación crea una reserva desde su ruta web, la confirma como personal, comprueba el registro de cola y ejecuta el worker de SQLite. El transporte `array` captura el correo para comprobar el destinatario, el asunto y el precio histórico. También hay pruebas de reversión de transacciones, duplicados, reintentos, los otros cuatro correos, el justificante y el acceso a la agenda.

Para repetirlo manualmente en el entorno local, procesa los trabajos con `php artisan queue:work database --stop-when-empty` y usa `MAIL_MAILER=log` para registrar los correos de prueba en `storage/logs/laravel.log`. El planificador local se puede ejecutar con `php artisan schedule:work`.
