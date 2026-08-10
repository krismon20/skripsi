<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi1Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi1-lokasi', now()->addHour(), fn () => $this->analytics->rataRataLokasi());
        // Narasi AI di-cache SELAMANYA (bukan berdasar waktu) karena memanggil API eksternal
        // berbayar/berkuota. Cache ini HANYA dihapus otomatis saat ada data baru diupload
        // (lihat ImportController::bersihkanCacheDashboard), bukan berdasar expiry waktu.
        $data['narasiAI'] = Cache::rememberForever(
            'informasi1-narasi-ai',
            fn () => $this->narrativeAgent->narasiLokasi($data)
        );

        return view('informasi1', $data);
    }
}
