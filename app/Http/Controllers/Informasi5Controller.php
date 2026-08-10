<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi5Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi5-produkmix', now()->addHour(), fn () => $this->analytics->produkMix());

        $data['narasiAI'] = Cache::rememberForever(
            'informasi5-narasi-ai',
            fn () => $this->narrativeAgent->narasiProdukMix($data)
        );

        return view('informasi5', $data);
    }
}
