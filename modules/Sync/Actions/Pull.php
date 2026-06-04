<?php

namespace Modules\Sync\Actions;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\Request;
use Modules\Geo\Actions\GetGeoCatalogVersion;
use Modules\Report\{ReportLine, ReportLineMaterial};
use Modules\Sync\Infrastructure\Http\Resources\MongoResource;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;

class Pull
{
    /**
     * Catalog tables that the mobile only needs to download once per
     * dataset_version. Skipped from the payload when the client sends
     * an X-Geo-Version header matching the current backend version.
     */
    private const GEO_CATALOG_TABLES = ['states', 'cities'];

    protected array $data = [];

    protected ?Request $request = null;

    public function fromRequest(Request $request): self
    {
        $this->data = $request->validated();
        $this->request = $request;
        return $this;
    }

    public function execute(array $data = []): array
    {
        $this->data = array_merge($this->data, $data);
        $grouped = [];

        $skipGeoCatalog = $this->shouldSkipGeoCatalog();
        $currentGeoVersion = (string) (new GetGeoCatalogVersion())();

        foreach ($this->data['models'] as $model) {
            if ($skipGeoCatalog && in_array($model, self::GEO_CATALOG_TABLES, true)) {
                continue;
            }

            $modelClass = $this->resolveModels($model);
            $collection = app($modelClass);

            $query = $collection->newQuery()
                ->when(config('sync.scopes.pull.' . $model, []), function ($query, $scopes) {
                    foreach ($scopes as $scope) {
                        $query->withGlobalScope($scope['key'], app($scope['scope']));
                    }
                });

            // Apply syncedAt scope only when the model is a Mongo Synchronizable
            // (uses SynchronizableTrait → has scopeSyncedAt). MySQL catalog
            // tables (states/cities) are bulk-served on demand.
            if (!empty($this->data['from']) && method_exists($collection, 'scopeSyncedAt')) {
                $query->syncedAt($this->data['from']);
            }

            if ($collection instanceof ReportLineMaterial) {
                $query->with(['reportLine.report']);
            }

            if ($collection instanceof ReportLine) {
                $pipeline = [];
                if (!empty($this->data['from'])) {
                    $fromDate = \Illuminate\Support\Carbon::parse($this->data['from'])->toDateString();
                    $pipeline[] = ['$match' => ['synced_at' => ['$gte' => $fromDate]]];
                }
                $tenantIdStr = (string) auth()->user()->getAuthIdentifier();
                $pipeline = array_merge($pipeline, [
                    [
                        '$lookup' => [
                            'from' => 'reports',
                            'let' => ['rid' => '$report_id'],
                            'pipeline' => [
                                ['$match' => ['$expr' => ['$eq' => [['$toString' => '$_id'], ['$toString' => '$$rid']]]]],
                            ],
                            'as' => 'report',
                        ],
                    ],
                    ['$unwind' => '$report'],
                    ['$match' => [
                        '$expr' => ['$eq' => [['$toString' => '$report.tenant_id'], $tenantIdStr]],
                    ]],
                ]);
                $raw = $collection->raw(function ($coll) use ($pipeline) {
                    return $coll->aggregate($pipeline);
                });
                $grouped[$model] = collect($raw->toArray());
            } else {
                $grouped[$model] = $query->get();
            }
        }

        // Bucket each item under its own model key. Iterating $grouped directly
        // (instead of round-tripping through an id-keyed map) avoids collisions
        // between MySQL tables that share the integer id keyspace — namely
        // states (id 1..27) and cities (id 1..N), which previously caused the
        // states bucket to be overwritten and folded into cities.
        $data = [];

        foreach ($grouped as $model => $items) {
            foreach ($items as $item) {
                $arr = (new MongoResource($item))->toArray(request());

                if ($model === 'report_line_materials'
                    && is_object($item)
                    && $item->relationLoaded('reportLine')
                    && $item->reportLine?->relationLoaded('report')
                    && $item->reportLine->report !== null
                ) {
                    $arr['report'] = (new MongoResource($item->reportLine->report))->toArray(request());
                }

                $data[$model][] = $arr;
            }
        }

        return [
            'data' => $data,
            'meta' => [
                'geo_version' => $currentGeoVersion,
                'geo_catalog_skipped' => $skipGeoCatalog,
            ],
        ];
    }

    /**
     * The mobile sends X-Geo-Version with the version it has cached locally.
     * If it matches the current backend dataset_version, the geo catalog is
     * skipped from the response (already up-to-date on device).
     */
    private function shouldSkipGeoCatalog(): bool
    {
        if ($this->request === null) {
            return false;
        }

        $clientVersion = $this->request->header('X-Geo-Version');
        if (!is_string($clientVersion) || $clientVersion === '') {
            return false;
        }

        $serverVersion = (string) (new GetGeoCatalogVersion())();
        return $clientVersion === $serverVersion;
    }

    protected function resolveModels(?string $table = null): string|array
    {
        $all = array_filter(config('sync.models'), function ($table) {
            return in_array($table, config('sync.pull'));
        }, ARRAY_FILTER_USE_KEY);

        return !empty($all[$table]) ? $all[$table] : $all;
    }
}
