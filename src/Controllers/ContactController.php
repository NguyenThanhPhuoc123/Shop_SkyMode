<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class ContactController
{
    public function index(Request $request): Response
    {
        return View::render('shop/contact', $request);
    }
}
