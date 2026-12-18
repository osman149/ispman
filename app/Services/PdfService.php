<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\View;
use Dompdf\{Dompdf, Options};

/** Renders PDF documents with the bundled Dompdf. PDFs are English with "BDT" amounts: Dompdf cannot shape Bengali script. */
final class PdfService
{
    public static function available(): bool { return class_exists(Dompdf::class); }

    public static function render(string $view, array $data, string $paper = 'A4'): string
    {
        if (!self::available()) { throw new \RuntimeException('Dompdf is missing: expected lib/dompdf/autoload.inc.php'); }
        $opt = new Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isHtml5ParserEnabled', true);
        $opt->set('chroot', BASE_PATH);
        $opt->set('fontCache', BASE_PATH . '/storage/cache');
        $opt->set('tempDir', BASE_PATH . '/storage/cache');
        $opt->set('defaultFont', 'DejaVu Sans');
        $company = ['name' => SettingsService::get('company.name', 'Baizid Online (BOL)'), 'phone' => SettingsService::get('company.phone', ''), 'email' => SettingsService::get('company.email', ''),
            'address' => SettingsService::get('company.address', ''), 'footer' => SettingsService::get('billing.invoice_footer', ''), 'instructions' => SettingsService::get('billing.payment_instructions', '')];
        $html = View::render($view, $data + ['company' => $company], null);
        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper($paper, 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    public static function stream(string $pdf, string $filename): never
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0');
        echo $pdf;
        exit;
    }
}
