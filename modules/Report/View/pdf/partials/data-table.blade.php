@use('Modules\Report\Enums\AreaUnitEnum')

<table class="mt-5 table table-bordered table-striped mt-4">
    <thead class="mt-5 thead-dark">
    <tr>
        <th>Material</th>
        <th>Área</th>
        <th>Largura</th>
        <th>Comprimento</th>
        <th>Peso</th>
        <th>Umidade</th>
        <th>Prod. Úmido</th>
        <th>Prod. Seco</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($lines as $line)
        <tr>
            <td>{{ $line->materials_names }}</td>
            <td>{{ $line->area }} {{ AreaUnitEnum::HECTARE->value }}</td>
            <td>{{ $line->width }}</td>
            <td>{{ $line->height }}</td>
            <td>{{ $line->weight }} kg</td>
            <td>{{ $line->humidity }}%</td>
            <td>{{ number_format($line->wet_yield, 2, '.', '') }}</td>
            <td>{{ number_format($line->dry_yield, 2, '.', '') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
