<?php

namespace LaveroAdmin\Admin\GridSortable\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GridSortableController extends Controller
{
    public function sort(Request $request)
    {
        $sorts = $request->get('_sort');

        if (empty($sorts)) {
            return response()->json(['status' => false, 'message' => 'No sort data provided.']);
        }

        $status = true;
        $message = trans('admin.save_succeeded');
        $modelClass = (string) $request->get('model', $request->get('_model', ''));
        $modelSig = $request->get('_model_sig');

        if ($modelClass === '' || !class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
            return response()->json(['status' => false, 'message' => 'Invalid model class.'], 400);
        }

        if (class_exists(\LaveroAdmin\Admin\Support\HandleSignature::class)) {
            if (!\LaveroAdmin\Admin\Support\HandleSignature::verify('grid-sortable', ['model' => $modelClass], is_string($modelSig) ? $modelSig : null)) {
                return response()->json(['status' => false, 'message' => 'Invalid signature.'], 403);
            }
        }

        if (!is_subclass_of($modelClass, \Spatie\EloquentSortable\Sortable::class)) {
            return response()->json(['status' => false, 'message' => 'Model must implement Sortable interface.'], 403);
        }

        if (!is_array($sorts)) {
            return response()->json(['status' => false, 'message' => 'Invalid sort payload.'], 400);
        }

        $keys = [];
        $sortValues = [];
        foreach ($sorts as $entry) {
            if (!is_array($entry) || !isset($entry['key'], $entry['sort'])) {
                continue;
            }
            if (!is_scalar($entry['key']) || !is_numeric($entry['sort'])) {
                continue;
            }
            $keys[] = $entry['key'];
            $sortValues[] = (int) $entry['sort'];
        }

        if (empty($keys)) {
            return response()->json(['status' => false, 'message' => 'No valid sort entries provided.'], 400);
        }

        sort($sortValues);
        $sortMap = collect($keys)->combine($sortValues);

        try {
            /** @var \Illuminate\Database\Eloquent\Collection $models */
            $models = $modelClass::find($sortMap->keys());

            foreach ($models as $model) {
                $column = data_get($model->sortable, 'order_column_name', 'order_column');

                $model->{$column} = $sortMap->get($model->getKey());
                $model->save();
            }
        } catch (\Throwable $exception) {
            $status = false;
            $message = config('app.debug') ? $exception->getMessage() : 'Failed to update sort order.';
        }

        return response()->json(compact('status', 'message'));
    }
}
