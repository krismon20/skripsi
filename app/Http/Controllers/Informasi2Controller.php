<?php

namespace App\Http\Controllers;

use App\Services\NarrativeAgentService;
use App\Services\SangerAnalyticsService;
use Illuminate\Support\Facades\Cache;

class Informasi2Controller extends Controller
{
    public function __construct(
        private SangerAnalyticsService $analytics,
        private NarrativeAgentService $narrativeAgent
    ) {
    }

    public function index()
    {
        $data = Cache::remember('informasi2-rasio', now()->addHour(), fn () => $this->analytics->rasioProduk());

        $data['narasiAI'] = Cache::rememberForever(
            'informasi2-narasi-ai',
            fn () => $this->narrativeAgent->narasiRasio($data)
        );

        return view('informasi2', $data);
    }
}
