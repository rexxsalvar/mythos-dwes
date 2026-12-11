<?php

namespace App\Console\Commands;

use App\Services\ActivityReportService;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

class MaintenanceActivityReport extends Command
{
    protected $signature = 'reports:maintenance {from : Primer día YYYY-MM-DD} {until : Último día YYYY-MM-DD} {--room= : Identificador de sala}';

    protected $description = 'Resume incidencias y actuaciones de mantenimiento en JSON';

    public function handle(ActivityReportService $reports): int
    {
        $room = $this->option('room');
        $roomId = $room === null ? null : filter_var($room, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($roomId === false) {
            $this->error('La opción --room debe ser un entero positivo.');

            return self::INVALID;
        }

        try {
            $summary = $reports->maintenance($this->argument('from'), $this->argument('until'), $roomId);
            $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        } catch (QueryException $exception) {
            report($exception);
            $this->error('No se pudo consultar la actividad de mantenimiento.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
