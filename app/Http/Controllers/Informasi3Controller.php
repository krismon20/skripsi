<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi3Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi3-barista', now()->addHour(), fn () => $this->analytics->produktivitasBarista());

        $data['narasiAI'] = Cache::rememberForever(
            'informasi3-narasi-ai',
            fn () => $this->narrativeAgent->narasiProduktivitas($data)
        );

        return view('informasi3', $data);
    }
}
