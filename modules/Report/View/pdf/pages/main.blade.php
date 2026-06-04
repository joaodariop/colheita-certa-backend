<div class="container-fluid">
    @foreach ($report->lines->chunk(config('report.export_chunks.field_harvest', 8)) as $chunkedLines)
        @php $break = !$loop->last; @endphp
        <x-report::page :report="$report" :show-header="true" :show-footer="true" :break="$break">
            @include('report::pdf.partials.data-table', ['lines' => $chunkedLines])
        </x-report::page>
    @endforeach
</div>
