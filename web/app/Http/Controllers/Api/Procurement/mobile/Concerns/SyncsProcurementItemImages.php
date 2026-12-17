<?php

namespace App\Http\Controllers\Api\Procurement\mobile\Concerns;

use App\Services\Procurement\ProcurementItemImageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait SyncsProcurementItemImages
{
    protected function syncProcurementItemImages(
        Request $request,
        Model $model,
        callable $serializeDetail,
    ): JsonResponse {
        $images = app(ProcurementItemImageService::class);
        $request->validate($images->validationRules());
        $model->image_paths = $images->mergeFromRequest($request, $model->image_paths);
        $model->save();

        return response()->json($serializeDetail($model->fresh()));
    }
}