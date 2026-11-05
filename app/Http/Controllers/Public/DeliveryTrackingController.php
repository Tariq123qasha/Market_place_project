<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Delivery\DeliveryTrackingService;
use Illuminate\View\View;

class DeliveryTrackingController extends Controller
{
    public function __construct(protected DeliveryTrackingService $service) {}

    public function show(string $token): View
    {
        $task = $this->service->getByToken($token);

        if (!$task) {
            abort(404, 'رابط التتبع غير صالح أو منتهي.');
        }

        $live = $this->service->getLiveData($task);

        return view('public.delivery.track', compact('task', 'live', 'token'));
    }

    /**
     * JSON endpoint للتحديث الدوري (AJAX).
     */
    public function live(string $token): \Illuminate\Http\JsonResponse
    {
        $task = $this->service->getByToken($token);

        if (!$task) {
            return response()->json(['error' => 'Invalid token'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->service->getLiveData($task),
        ]);
    }
}