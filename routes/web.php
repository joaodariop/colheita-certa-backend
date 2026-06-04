<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
//    return ['Laravel' => app()->version()];
//    return 'This action is unauthorized.';

//    $r = \Modules\Report\ReportLine::query()
//        ->with('report')
//        ->whereHas('report', function ($query) {
//            $query->where('tenant_id', '9e76fd37-f985-45bc-bc32-8c803fac4cbd');
//        });

//    $reportIds = \Modules\Report\Report::where('tenant_id', '9e76fd37-f985-45bc-bc32-8c803fac4cbd')
//        ->get()
//        ->pluck('_id') // Obtém os IDs dos reports
//        ->toArray();
//
//    $r = \Modules\Report\ReportLine::whereIn('report_id', $reportIds)
//        ->with('report')
//        ->get();

    $r = \Modules\Report\ReportLine::raw(function ($collection) {
        return $collection->aggregate([
            [
                '$lookup' => [
                    'from' => 'reports', // Nome da coleção no MongoDB
                    'localField' => 'report_id', // Campo que referencia o Report
                    'foreignField' => '_id',
                    'as' => 'report',
                ],
            ],
            [
                '$unwind' => '$report'
            ],
            [
                '$match' => [
                    'report.tenant_id' => '9e7adb5f-4597-4ddd-8a42-b8c05a18a6a9',
                ],
            ],
        ]);
    });

    dd($r->count());


    dd($r);


    dd($r->get());
});

Route::get('/revenuecat', function (\Illuminate\Http\Request $request) {
    $plans = \Modules\Plan\Plan::active()->paid()->get();

    $cleanupService = app(
        \Modules\Plan\Infrastructure\Services\PlanRevenueCatCleanupService::class
    );

    $action = $request->query('action'); // create | delete

    if ($action === 'create' || $action === 'delete') {
        foreach ($plans as $plan) {
            if ($action === 'create') {
                \Modules\Plan\Infrastructure\Facades\PlanRevenueCat::handlePlanCreated($plan);
            }

            if ($action === 'delete') {
                $cleanupService->deletePlanResources($plan);
            }
        }
    }

    // HTML direto na rota
    return response()->make('
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head>
            <meta charset="UTF-8">
            <title>RevenueCat - Planos</title>
            <style>
                body { font-family: Arial; padding: 40px; }
                a { display: inline-block; margin: 10px 0; }
                .danger { color: red; }
                .success { color: green; }
            </style>
        </head>
        <body>
            <h2>Ações RevenueCat</h2>

            <a href="./?action=create" class="success">
                ➕ Criar planos no RevenueCat
            </a>
            <br>

            <a href="./?action=delete" class="danger"
               onclick="return confirm(\'Tem certeza que deseja DELETAR os planos?\')">
                ❌ Deletar planos do RevenueCat
            </a>

            <hr>

            ' . ($action
            ? "<p><strong>Ação executada:</strong> {$action}</p>"
            : "<p>Nenhuma ação executada.</p>"
        ) . '
        </body>
        </html>
    ');
});

Route::post('/webhook', function (\Illuminate\Http\Request $request) {
    \Log::info('🔴 Webhook received', ['payload' => $request->all()]);
    return response()->json(['success' => true]);
});

