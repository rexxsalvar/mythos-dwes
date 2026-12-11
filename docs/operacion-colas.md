# Operación de la cola de Mythos

## Arranque local

La configuración de ejemplo usa SQLite, `QUEUE_CONNECTION=database` y la cola `default`. Ejecuta los comandos de Artisan desde la raíz del proyecto con la base migrada. Para demostrar correos localmente, `MAIL_MAILER=log` deja el mensaje en `storage/logs/laravel.log`. Las pruebas usan el transporte en memoria.

```powershell
php artisan schedule:list
php artisan queue:work database --queue=default --timeout=60
```

En otra terminal, inicia el planificador.

```powershell
php artisan schedule:work
```

El planificador caduca reservas pendientes cada minuto y busca recordatorios cada 15 minutos. El worker procesa los trabajos encolados de correo y justificantes. Ambos procesos usan la misma base que la aplicación.

Para procesar los trabajos disponibles y salir, usa `php artisan queue:work database --queue=default --stop-when-empty`. Si el siguiente intento tiene un retraso y el worker ya salió, vuelve a ejecutarlo cuando el trabajo esté disponible.

En despliegue, el planificador puede invocarse cada minuto con `php artisan schedule:run` mediante el planificador del sistema. El worker debe mantenerse activo con un gestor de procesos. Reinícialo al publicar código con `php artisan queue:restart` y comprueba que el gestor lo vuelve a iniciar. El timeout de ejemplo de 60 segundos queda por debajo de los 90 segundos de `retry_after` en la conexión de base de datos. [Planificador de Laravel](https://laravel.com/docs/13.x/scheduling#running-the-scheduler) · [Worker de Laravel](https://laravel.com/docs/13.x/queues#running-the-queue-worker)

## Diagnóstico y recuperación

```powershell
php artisan queue:failed
```

El listado muestra el UUID, la conexión, la cola y la clase de trabajo. Consulta la excepción en los logs y los estados de negocio en `notification_deliveries` para correos y `generated_documents` para justificantes. Cada job admite tres intentos antes de pasar a fallido, con 30 segundos de espera tras los errores reintentables. Al agotarse, el trabajo sale de `jobs` y su UUID queda registrado en `failed_jobs`.

| Trabajo | Estado al agotar los intentos | Recuperación tras resolver la causa |
|---|---|---|
| Correo a un cliente o aviso interno | Un fallo de envío deja la notificación en `failed`. `attempts` conserva el número acumulado de envíos intentados y `sent_at` queda vacío hasta completar el envío. | Ejecuta `php artisan queue:retry UUID` con el UUID concreto y deja que el worker lo procese. El trabajo vuelve a usar la misma notificación, comprueba su vigencia y actualiza el estado. Un correo ya marcado como enviado se omite. |
| Justificante de reserva | El documento pasa a `failed` y queda visible la acción **Volver a solicitar justificante** para quien tiene permiso. | Usa esa acción desde la reserva. Se crea un trabajo sobre la misma solicitud y se conserva la copia de datos. Tras el éxito aparece la descarga y el fallo anterior queda disponible para diagnóstico. |

`queue:retry` devuelve el trabajo de correo a la cola y reinicia el contador de intentos de Laravel para ese trabajo. El contador de `notification_deliveries` sigue acumulando intentos de envío. [Reintento de trabajos fallidos en Laravel](https://laravel.com/docs/13.x/queues#retrying-failed-jobs)

## Comprobación para la defensa

```powershell
php vendor/pestphp/pest/bin/pest tests/Feature/SprintFiveAutomationTest.php --filter=exhausted
```

Las dos pruebas ejecutan el worker con SQLite y fuerzan tres fallos. El caso del correo comprueba el UUID con `queue:failed`, recupera el trabajo con `queue:retry` y observa un solo correo en memoria. El caso del justificante comprueba el error en la reserva, lo vuelve a solicitar y verifica la descarga sobre la misma copia de datos. La prueba anterior de fallo temporal sigue cubriendo la recuperación automática.

La suite completa pasó el 11/12/2026 con 156 pruebas y 918 comprobaciones.
