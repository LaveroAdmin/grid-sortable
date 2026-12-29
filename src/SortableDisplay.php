<?php

namespace LaveroAdmin\Admin\GridSortable;

use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Grid\Displayers\AbstractDisplayer;

class SortableDisplay extends AbstractDisplayer
{
    protected function script()
    {
        $id = $this->getGrid()->tableID;

        $route = route('lavero-admin-grid-sortable');
        $modelClass = get_class($this->getGrid()->model()->getOriginalModel());
        $modelJson = json_encode($modelClass, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $modelSig = class_exists(\LaveroAdmin\Admin\Support\HandleSignature::class)
            ? \LaveroAdmin\Admin\Support\HandleSignature::sign('grid-sortable', ['model' => $modelClass])
            : '';
        $sigJson = json_encode($modelSig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $script = <<<SCRIPT


    let sortableSettings = {
        animation: 150,
        fallbackOnBody: false,
        swapThreshold: 0.65,
        handle : '.grid-sortable-handle',
        onUpdate: function (evt) {
            document.querySelector(".grid-save-order-btn").classList.remove("d-none");
        },
    }
    let setSortable = new Sortable(document.querySelector("#{$id} tbody"), sortableSettings);

    document.querySelector(".grid-save-order-btn").addEventListener("click",function () {

        let sorts = [];
        document.querySelectorAll('.grid-sortable-handle').forEach(elm => {
            sorts.push(elm.dataset);
        });

        admin.ajax.post('{$route}', {
            _model: {$modelJson},
            _model_sig: {$sigJson},
            _sort: sorts,
        },
        function(result){
            if (result.data.status) {
                admin.toastr.success(result.data.message);
                admin.ajax.reload();
            } else {
                admin.toastr.error(result.data.message);
            }
        });
    });

SCRIPT;

        Admin::script($script);
    }

    protected function getRowSort()
    {
        $column = data_get($this->row->sortable, 'order_column_name', 'order_column');

        return $this->row->{$column};
    }

    public function display()
    {
        $this->script();

        $key = $this->getKey();
        $sort = $this->getRowSort();

        return <<<HTML
<a class="grid-sortable-handle d-inline-flex align-items-center text-muted" style="cursor: grab;" data-key="{$key}" data-sort="{$sort}">
    <span class="dd-grip" aria-hidden="true">
        <svg width="12" height="16" viewBox="0 0 12 16" fill="currentColor">
            <circle cx="3.5" cy="3" r="1.25"/><circle cx="8.5" cy="3" r="1.25"/>
            <circle cx="3.5" cy="8" r="1.25"/><circle cx="8.5" cy="8" r="1.25"/>
            <circle cx="3.5" cy="13" r="1.25"/><circle cx="8.5" cy="13" r="1.25"/>
        </svg>
    </span>
</a>
HTML;
    }
}
