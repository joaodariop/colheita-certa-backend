<?php

namespace Modules\Report\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Report\Report;

class Page extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        public Report $report,
        public bool   $showHeader = true,
        public bool   $showFooter = true,
        public bool   $break = true,
    )
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('report::pdf.components.page');
    }
}
