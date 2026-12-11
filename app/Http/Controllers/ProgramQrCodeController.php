<?php

namespace App\Http\Controllers;

use App\Enums\QrImageFormat;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class ProgramQrCodeController extends Controller
{
    /**
     * Download the program's join QR code as a PNG or SVG image.
     */
    public function show(Request $request, Program $program, QrImageFormat $format): Response
    {
        $this->ensureProgramOfCurrentBusiness($request, $program);

        Gate::authorize('update', $program);

        return response($format->render($program->joinUrl()), headers: [
            'Content-Type' => $format->contentType(),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                "{$program->slug}-qr.{$format->value}",
            ),
        ]);
    }
}
