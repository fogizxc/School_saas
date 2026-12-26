<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    /**
     * Get the active document storage disk.
     * In production with Cloudflare credentials: 'r2'.
     * In staging/development: 'documents' (local private disk).
     */
    public static function getDisk()
    {
        $configuredDisk = config('filesystems.documents_disk', 'documents');
        return Storage::disk($configuredDisk);
    }

    /**
     * Get disk name.
     */
    public static function getDiskName(): string
    {
        return (string) config('filesystems.documents_disk', 'documents');
    }

    /**
     * Render a print-grade A4 DomPDF instance with Unicode font support and screen toolbars disabled.
     */
    public static function makePdf(string $view, array $data = [], string $paper = 'a4', string $orientation = 'portrait')
    {
        $pdf = PDF::loadView($view, array_merge($data, ['isPdf' => true]))
            ->setPaper($paper, $orientation);

        $dompdf = $pdf->getDomPDF();
        $dompdf->set_option('isFontSubsettingEnabled', true);
        $dompdf->set_option('isHtml5ParserEnabled', true);
        $dompdf->set_option('defaultFont', 'DejaVu Sans');
        $dompdf->set_option('dpi', 96);

        return $pdf;
    }

    /**
     * Render a view directly as a downloadable A4 PDF response.
     */
    public static function downloadPdf(string $view, array $data, string $filename, string $paper = 'a4', string $orientation = 'portrait')
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
        return self::makePdf($view, $data, $paper, $orientation)->download($safeFilename);
    }

    /**
     * Sanitize and validate path to prevent directory traversal attacks (e.g. ../../)
     */
    protected static function sanitizePath(string $path): string
    {
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            throw new \InvalidArgumentException('SECURITY VIOLATION: Directory traversal detected in document path.');
        }
        return ltrim($path, '/');
    }

    /**
     * Determine if a document exists in object storage.
     */
    public static function exists(string $path): bool
    {
        $path = self::sanitizePath($path);
        return self::getDisk()->exists($path);
    }

    /**
     * Store raw PDF binary bytes in object storage.
     *
     * @param string $path Target relative path on the disk
     * @param string $binaryContent Raw PDF string
     * @param array $meta Optional metadata to log
     * @return array [path, size, sha256]
     */
    public static function putPdf(string $path, string $binaryContent, array $meta = []): array
    {
        $path = self::sanitizePath($path);
        $disk = self::getDisk();
        $disk->put($path, $binaryContent);

        $sha256 = hash('sha256', $binaryContent);
        $size = strlen($binaryContent);

        Log::info('DocumentStorageService: Stored PDF', [
            'disk' => self::getDiskName(),
            'path' => $path,
            'size_bytes' => $size,
            'sha256' => $sha256,
            'meta' => $meta,
        ]);

        return [
            'path' => $path,
            'size' => $size,
            'sha256' => $sha256,
        ];
    }

    /**
     * Retrieve or dynamically generate a PDF.
     * If the PDF already exists in object storage, returns cached stream.
     * If not, invokes $generatorCallable(), stores result in object storage, and returns stream.
     *
     * @param string $path Storage path (e.g. "schools/1/receipts/REC-1002.pdf")
     * @param string $downloadFilename User-facing filename (e.g. "Official_Receipt_REC-1002.pdf")
     * @param callable $generatorCallable Closure that generates the PDF content string
     * @return \Illuminate\Http\Response|StreamedResponse
     */
    public static function serveOrGenerate(string $path, string $downloadFilename, callable $generatorCallable)
    {
        $path = self::sanitizePath($path);
        $downloadFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $downloadFilename);
        $disk = self::getDisk();

        // 1. If already rendered and stored in Object Storage, stream directly (ZERO CPU / ZERO DomPDF load!)
        if ($disk->exists($path)) {
            Log::info("DocumentStorageService: Cache HIT for {$path}. Streaming directly from object storage.");
            $content = $disk->get($path);
            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $downloadFilename . '"',
                'X-Document-Source' => 'object-storage-cached',
            ]);
        }

        // 2. Cache MISS: Generate PDF, store in object storage, and return
        Log::info("DocumentStorageService: Cache MISS for {$path}. Generating and caching to object storage.");
        $binaryPdf = $generatorCallable();

        self::putPdf($path, $binaryPdf, ['generated_for' => $downloadFilename]);

        return response($binaryPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $downloadFilename . '"',
            'X-Document-Source' => 'object-storage-generated',
        ]);
    }

    /**
     * Compute a canonical storage path for a student marksheet.
     */
    public static function marksheetPath(int $schoolId, int $studentId, string $term): string
    {
        $cleanTerm = preg_replace('/[^A-Za-z0-9_-]/', '_', strtolower($term));
        return "schools/{$schoolId}/marksheets/student_{$studentId}_{$cleanTerm}.pdf";
    }

    /**
     * Compute a canonical storage path for a payment receipt.
     */
    public static function receiptPath(int $schoolId, string $canonicalRef): string
    {
        $cleanRef = preg_replace('/[^A-Za-z0-9_-]/', '_', $canonicalRef);
        return "schools/{$schoolId}/receipts/receipt_{$cleanRef}.pdf";
    }

    /**
     * Invalidate (delete) cached PDF when marks or fee amounts are updated.
     */
    public static function invalidate(string $path): bool
    {
        $path = self::sanitizePath($path);
        $disk = self::getDisk();
        if ($disk->exists($path)) {
            Log::info("DocumentStorageService: Invalidated cached document at {$path}");
            return $disk->delete($path);
        }
        return false;
    }
}
