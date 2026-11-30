<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Support\HometownNumbers;
use Illuminate\Contracts\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** Hometown in numbers: the page in the panel, and the one-page sheet to print or save as a PDF for the accelerator. */
final class NumbersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('numbers/index', ['numbers' => (new HometownNumbers)->all()]);
    }

    public function sheet(): View
    {
        return view('admin.numbers-sheet', ['n' => (new HometownNumbers)->all()]);
    }
}
