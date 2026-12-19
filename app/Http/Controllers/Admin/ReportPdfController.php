<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\CompanyReportService;
use App\Services\Reports\PostReportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportPdfController extends Controller
{
    public function posts(Request $request, PostReportService $service): Response
    {
        $report = $service->build(
            (int) $request->query('period', 30),
            (string) $request->query('type', 'all'),
            (string) $request->query('status', 'all')
        );

        return $this->download(
            'reports.pdf.posts',
            ['report' => $report, 'generatedAt' => now()],
            'relatorio-posts-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    public function companies(Request $request, CompanyReportService $service): Response
    {
        $report = $service->build(
            (int) $request->query('period', 30),
            (string) $request->query('status', 'all'),
            (string) $request->query('plan', 'all')
        );

        return $this->download(
            'reports.pdf.companies',
            ['report' => $report, 'generatedAt' => now()],
            'relatorio-empresas-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    private function download(string $view, array $data, string $filename): Response
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
