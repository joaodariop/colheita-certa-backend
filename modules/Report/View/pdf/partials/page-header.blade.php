<table class="w-100 mt-4">
    <tr>
        <td class="w-50 text-left">
            <h2 class="mb-2" style="font-size: 16px; color: #47523F;">{{ $report->farm?->name ?? 'Fazenda não informada' }}</h2>
            <div style="color: #676E76;">
                <p class="mb-0" style="font-size: 14px;">
                    Safra de {{ $report->planting_date?->format('d/m/Y') ?? 'N/A' }} a {{ $report->harvest_date?->format('d/m/Y') ?? 'N/A' }}
                </p>
                <p class="mb-0" style="font-size: 14px;">Adubação: {{ $report->fertilization }}</p>
            </div>
        </td>
        <td class="w-50 text-right">
            @include('report::pdf.partials.side-by-side-image')
        </td>
    </tr>
</table>
