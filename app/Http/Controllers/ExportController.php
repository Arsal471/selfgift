<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\UserExport;
use Illuminate\Container\Attributes\CurrentUser;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, string $format): StreamedResponse
    {
        $export = new UserExport($user);
        $name = 'selfgift-'.today()->toDateString().'.'.$format;

        return response()->streamDownload(
            fn () => print ($format === 'csv' ? $export->csv() : $export->json()),
            $name,
            ['Content-Type' => $format === 'csv' ? 'text/csv; charset=utf-8' : 'application/json', 'Cache-Control' => 'no-store, private'],
        );
    }
}
