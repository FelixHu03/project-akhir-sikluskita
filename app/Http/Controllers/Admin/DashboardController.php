<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class DashboardController extends Controller
{
    private function getStatistics(): array
    {
        $counts = User::query()
            ->where('role', 'user')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total_users' => (int) $counts->sum(),

            'approved_users' =>
                (int) $counts->get('approved', 0),

            'pending_users' =>
                (int) $counts->get('pending', 0),

            'rejected_users' =>
                (int) $counts->get('rejected', 0),
        ];
    }

    // Menampilkan halaman dashboard
    public function index()
    {
        return view('admin.dashboard', [
            'statistics' => $this->getStatistics(),
        ]);
    }

    // Mengirim statistik terbaru dalam format JSON
    public function statistics()
    {
        return response()->json(
            $this->getStatistics()
        );
    }
}
