<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Core\Database;

final class HomeController extends Controller
{
    public function index(): void
    {
        $categories = Category::all();
        $plans = Database::fetchAll('SELECT * FROM plans WHERE is_active = 1 ORDER BY price ASC, id ASC');

        $this->view('home/index', [
            'title' => 'AstitvaHub - Digital Business Card & Smart Profile',
            'metaDescription' => 'Create one shareable digital identity profile with QR code, contact saving, portfolio sections, social links and analytics.',
            'categories' => $categories,
            'plans' => $plans,
        ]);
    }

    public function error(): void
    {
        $this->view('home/error', ['title' => 'Not found', 'message' => 'The page you requested does not exist.']);
    }

    public function terms(): void
    {
        $this->legalPage('Terms and Conditions', 'terms');
    }

    public function privacy(): void
    {
        $this->legalPage('Privacy Policy', 'privacy');
    }

    public function disclaimer(): void
    {
        $this->legalPage('Disclaimer', 'disclaimer');
    }

    public function refund(): void
    {
        $this->legalPage('Refund and Cancellation Policy', 'refund');
    }

    public function contact(): void
    {
        $this->legalPage('Contact Us', 'contact');
    }

    private function legalPage(string $title, string $page): void
    {
        $this->view('home/legal', [
            'title' => $title,
            'page' => $page,
            'metaDescription' => $title . ' for ' . config('app.name') . '.',
        ]);
    }
}
