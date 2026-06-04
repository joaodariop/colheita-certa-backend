<div class="position-absolute"
    style="background-color: #33571E; width: 100%; height: 100%; background-image: url('{{ public_path('images/flower.png') }}'); background-position: bottom right; background-repeat: no-repeat; background-size: 50%;">
    <div class="mt-5">
        <div class="bg-white text-center" style="width: 45%; float:left; height: 100%; border-radius: 0 16px 0 0;">
            <div class="position-relative"
                style="top: 50%; left: 50%; transform: translate(-50%, -50%); color: #3B5626;">
                <div class="mb-5">
                    @include('report::pdf.partials.side-by-side-image')
                </div>
                <h1>{{ $report->farm?->name ?? 'Fazenda não informada' }}</h1>
                <p class="my-5" style="font-weight: 300;">Relatório de Colheita de Campo</p>
                <ul class="list-unstyled">
                    <li>Alvo: {{ $report->category?->name ?? 'Sem categoria' }}</li>
                    <li>Plantio: {{ $report->planting_date?->format('d/m/Y') ?? 'N/A' }}</li>
                    <li>Colheita: {{ $report->harvest_date?->format('d/m/Y') ?? 'N/A' }}</li>
                </ul>
                <p style="margin-top: 150px;">
                    Sincronizado em {{ $report->synced_at->timezone(config('app.timezone', 'America/Sao_Paulo'))->translatedFormat('d \d\e F \d\e Y') }}
                </p>
            </div>
        </div>

        <div class="text-white mt-5" style="width: 55%; float:right; height: 100%;">
            <div class="p-5 text-right mr-3 mt-5">
                <img src="{{ public_path('images/logo-colheita-certa.png') }}" alt="Colheita Certa" style="width: 55%;">
                <div class="mt-5">
                    <h1 style="font-size: 47.78px; font-weight: 200;">
                        Suas colheitas<br />com <span style="color: #A4D189;">precisão e<br />facilidade</span>
                    </h1>
                </div>
            </div>
        </div>
    </div>
</div>
