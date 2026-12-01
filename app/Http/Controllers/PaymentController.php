<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class PaymentController extends Controller
{
    public function createToken(Reservation $reservation, MidtransService $midtrans): JsonResponse
    {
        Gate::authorize('view', $reservation);

        if ($reservation->status === 'cancelled') {
            return response()->json([
                'message' => 'Reservasi yang sudah dibatalkan tidak dapat dibayar.',
            ], 422);
        }

        if ($reservation->payment_status === 'paid') {
            return response()->json([
                'message' => 'Reservasi ini sudah lunas.',
            ], 422);
        }

        try {
            $result = $midtrans->createSnapToken($reservation);

            return response()->json($result);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function sync(Reservation $reservation, MidtransService $midtrans): JsonResponse
    {
        Gate::authorize('view', $reservation);

        $updated = $midtrans->syncStatusFromMidtrans($reservation);

        return response()->json([
            'payment_status' => $updated->payment_status,
            'status' => $updated->status,
            'payment_type' => $updated->payment_type,
        ]);
    }

    public function callback(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        if (!$midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orderId = $payload['order_id'] ?? null;
        $reservation = Reservation::where('midtrans_order_id', $orderId)->first();

        if (!$reservation) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $midtrans->applyTransactionStatus($reservation, $payload);

        return response()->json(['message' => 'OK']);
    }
}