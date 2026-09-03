<?php
/**
 * =====================================================================
 *  DashboardController – Kontrol paneli
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Http\Controller;
use App\Repositories\ScheduleRepository;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $schedule = (new ScheduleRepository($this->db))->stats();

        $this->view('dashboard/index', [
            'title'    => 'Kontrol Paneli',
            'subtitle' => 'Hoş geldiniz, ' . (Auth::user()?->name ?? ''),

            'stats' => [
                ['label' => 'Etkin Görev',      'value' => $schedule['active'],    'icon' => 'calendar',
                 'hint'  => 'toplam ' . $schedule['total']],
                ['label' => 'Çalışma (24 saat)', 'value' => $schedule['runs24h'],   'icon' => 'activity'],
                ['label' => 'Hata (24 saat)',    'value' => $schedule['failed24h'], 'icon' => 'alert'],
            ],

            'activity' => $this->activity()->latest(8),
        ]);
    }
}
