<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi4Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi4-klaster', now()->addHour(), fn () => $this->analytics->klasterStok());
        // Narasi AI di-cache SELAMANYA (bukan berdasar waktu) karena memanggil API eksternal
        // berbayar/berkuota. Cache ini HANYA dihapus otomatis saat ada data baru diupload
        // (lihat ImportController::bersihkanCacheDashboard), bukan berdasar expiry waktu.
        $data['narasiAI'] = Cache::rememberForever(
            'informasi4-narasi-ai',
            fn () => $this->narrativeAgent->narasiKlaster($data['ringkasan'])
        );

        return view('informasi4', $data);
    }
}
