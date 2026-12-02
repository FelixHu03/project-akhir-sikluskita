<?php

namespace App\Http\Controllers;

use App\View\Components\Announcements;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicContentController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, string $section): Response
    {
        $request->validate([
            'page' => ['nullable', 'in:home,about,service,product'],
        ]);

        $view = match ($section) {
            'announcements' => (new Announcements)->render(),
            'sponsors' => view('components.sponsors'),
            default => view('components.auto-slider'),
        };

        return response($view->render())->header('Cache-Control', 'no-store');
    }
}
