<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Geo\Actions\GetGeoCatalogVersion;

class CatalogVersionController extends Controller
{
    /**
     * Mobile-facing endpoint that exposes the current dataset version of every
     * catalog the app caches locally. Mobile compares with its locally stored
     * version (AsyncStorage:lastGeoVersion) and decides whether to expect a
     * fresh catalog payload on the next /sync/pull.
     */
    public function __invoke(GetGeoCatalogVersion $geoVersion)
    {
        return response()->json([
            'geo' => (string) $geoVersion(),
        ]);
    }
}
