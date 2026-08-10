<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi6Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi6-labarugi', now()->addHour(), fn () => $this->analytics->labaRugi());

        $data['narasiAI'] = Cache::rememberForever(
            'informasi6-narasi-ai',
            fn () => $this->narrativeAgent->narasiLabaRugi($data)
        );

        return view('informasi6', $data);
    }
}
