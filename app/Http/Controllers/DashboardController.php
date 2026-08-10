<?php

namespace App\Http\Controllers;

use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function __construct(private SangerAnalyticsService $analytics)
    {
    }

    public function index()
    {
        $data = Cache::remember('dashboard-ringkasan-v2', now()->addHour(), function () {
            return array_merge(
                $this->analytics->rataRataLokasi(),
                $this->analytics->rasioProduk(),
                ['produktivitas' => $this->analytics->produktivitasBarista()['produktivitas']],
                (function () {
                    $k = $this->analytics->klasterStok();
                    return ['ringkasanKlaster4' => $k['ringkasan'], 'iterasiKlaster4' => $k['iterasi']];
                })(),
                ['datasetsMix' => $this->analytics->produkMix()['datasetsMix']],
                ['labaRugiData' => $this->analytics->labaRugi()['labaRugiData']],
            );
        });

        return view('dashboard', $data);
    }
}
