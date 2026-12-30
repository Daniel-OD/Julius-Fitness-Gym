<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\Invoices\InvoiceDocument;
use App\Support\Invoices\InvoiceDocumentNotRenderable;
use App\Support\Invoices\InvoicePdfRenderer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    use AuthorizesRequests;

    public function preview(Invoice $invoice, InvoicePdfRenderer $renderer): Response
    {
        $this->authorize('view', $invoice);

        return $this->renderPdf($invoice, $renderer, 'inline');
    }

    public function download(Invoice $invoice, InvoicePdfRenderer $renderer): Response
    {
        $this->authorize('view', $invoice);

        return $this->renderPdf($invoice, $renderer, 'attachment');
    }

    private function renderPdf(Invoice $invoice, InvoicePdfRenderer $renderer, string $disposition): Response
    {
        $invoice = InvoiceDocument::loadForRendering($invoice);

        try {
            $pdfBytes = $renderer->render($invoice);
        } catch (InvoiceDocumentNotRenderable $exception) {
            return response()->view('invoices.error', $exception->viewData, 422);
        }

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.InvoiceDocument::pdfFilename($invoice).'"',
        ]);
    }
}
