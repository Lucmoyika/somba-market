<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SetPlatformSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Schema::hasTable('platform_settings')
            ? PlatformSetting::values()
            : PlatformSetting::DEFAULTS;

        config([
            'app.name' => $settings['platform_name'],
            'somba.platform' => $settings,
        ]);
        view()->share('platformSettings', $settings);

        return $next($request);
    }
}
