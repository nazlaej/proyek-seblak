<?php

namespace App\Http\Controllers\Api\V1\Internal;

use App\Http\Controllers\Controller;
use App\Services\OrderJournalStatusSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PesananStatusSnapshotController extends Controller
{
    public function __invoke(Request $request, OrderJournalStatusSnapshot $snapshot): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'after_order_id' => ['sometimes', 'integer', 'min:0'],
        ])->validate();

        return response()->json($snapshot->getPage(
            isset($validated['after_order_id']) ? (int) $validated['after_order_id'] : null,
            isset($validated['limit']) ? (int) $validated['limit'] : 100,
        ));
    }
}
