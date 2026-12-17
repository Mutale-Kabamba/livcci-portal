<div class="livcci-fin livcci-fin__statements">
    @include('finance.agm-figures', ['f' => app(\App\Services\Finance\YearEndService::class)->agmFigures($getRecord()->financialYear), 'tableClass' => 'livcci-fin__table'])
</div>
<style>.livcci-fin__statements h3 { font-weight: 700; font-size: 1rem; margin: .75rem 0 .25rem; }</style>
@include('filament.admin.finance.partials.report-styles')
