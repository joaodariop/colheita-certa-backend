<section class="position-relative {{ !$showHeader ? 'mt-5' : '' }} {{ $showFooter ? 'mb-5' : 'mb-0' }} {{ $break ? 'page-break' : '' }}">
    @includeWhen($showHeader, 'report::pdf.partials.page-header')

    <div>
        {{ $slot }}
    </div>

    @includeWhen($showFooter, 'report::pdf.partials.page-footer')
</section>
