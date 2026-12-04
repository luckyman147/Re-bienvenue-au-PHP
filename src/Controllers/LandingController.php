<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Views\View;

final class LandingController
{
    public function show(Request $request): Response
    {
        return Response::html(View::render('public/landing', [], null));
    }
}
