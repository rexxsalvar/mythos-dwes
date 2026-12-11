<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthlyActivityPdfRequest;
use App\Http\Requests\MonthlyActivityRequest;
use App\Services\MonthlyActivityPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OperationalCommandController extends Controller
{
    public function expire(): RedirectResponse
    {
        Gate::authorize('administration.view');
        $output = $this->run('reservations:expire');

        return redirect()->route('administration.index')->with('status', trim($output));
    }

    public function review(): RedirectResponse
    {
        Gate::authorize('administration.view');
        $output = $this->run('incidents:review-reservations');

        return redirect()->route('administration.index')->with('status', trim($output));
    }

    public function monthly(MonthlyActivityRequest $request): Response
    {
        $data = $request->validated();
        $arguments = ['month' => $data['month']];
        if (! empty($data['room_id'])) {
            $arguments['--room'] = (int) $data['room_id'];
        }
        $output = $this->run('reports:monthly', $arguments);

        return response($output, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="actividad-mensual-'.$data['month'].'.json"',
        ]);
    }

    public function monthlyPdf(MonthlyActivityPdfRequest $request, MonthlyActivityPdf $report): Response
    {
        $data = $report->data($request->validated());
        $pdf = Pdf::loadView('pdf.monthly-activity', $data)->setPaper('a4', 'landscape');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 115, $canvas->get_height() - 22,
            __('office.report.page').' {PAGE_NUM} / {PAGE_COUNT}', $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 8);

        return $pdf->download('mythos-actividad-'.$data['month'].'.pdf')->header('Cache-Control', 'private, no-store');
    }

    private function run(string $command, array $arguments = []): string
    {
        if (Artisan::call($command, $arguments) !== 0) {
            throw ValidationException::withMessages(['operations' => 'No se pudo completar la operación. Vuelve a intentarlo.']);
        }

        return Artisan::output();
    }
}
