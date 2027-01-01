<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Support\CertificatePdf;
use App\Support\MockCertificate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** The PDF certificate of a strict mock closed without failing, and its public check by number. */
class MockCertificateController extends Controller
{
    public function download(Request $request, PracticeSession $session): Response
    {
        abort_unless($session->user_id === $request->user()?->id, 403);
        $anchor = MockCertificate::anchor($session);
        abort_unless(MockCertificate::eligible($anchor), 404);
        $data = MockCertificate::data($anchor);

        return response(CertificatePdf::render($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="mrcp-world-certificate-'.$data['code'].'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Anyone holding a certificate number can check it is real (no index: it shows the student's name). */
    public function verify(Request $request, string $code): SymfonyResponse
    {
        $session = MockCertificate::find($code);
        $data = $session === null ? null : MockCertificate::data($session);

        return Inertia::render('CertificateVerify', [
            'appName' => (string) config('app.name'),
            'code' => strtoupper(mb_substr($code, 0, 40)),
            'certificate' => $data === null ? null : collect($data)->except(['verify_url'])->all(),
        ])->toResponse($request)->setStatusCode($data === null ? 404 : 200);
    }
}
