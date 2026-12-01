<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public function createSnapToken(Reservation $reservation): array
    {
        $reservation->loadMissing(['user', 'room.roomType']);

        $serverKey = config('midtrans.server_key');
        if (empty($serverKey)) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        // Order ID unik per percobaan bayar agar tidak ditolak Midtrans saat tamu mengulang pembayaran
        $orderId = $reservation->booking_code . '-' . now()->format('His');
        $grossAmount = (int) $reservation->total_price;

        $roomNumber = $reservation->room?->room_number ?? '-';
        $roomTypeName = $reservation->room?->roomType?->name ?? 'Kamar Hotel';

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => 'ROOM-' . ($reservation->room_id ?? '0'),
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr("Kamar {$roomNumber} - {$roomTypeName} ({$reservation->total_nights} Malam)", 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $reservation->user?->name ?? 'Tamu Hotel',
                'email' => $reservation->user?->email ?? 'guest@example.com',
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->post(config('midtrans.snap_url'), $payload);

        if (!$response->successful()) {
            $message = $response->json('error_messages.0') ?? 'Gagal membuat transaksi Midtrans.';
            throw new RuntimeException($message);
        }

        $snapToken = $response->json('token');

        $reservation->update([
            'midtrans_order_id' => $orderId,
            'snap_token' => $snapToken,
            'payment_status' => $reservation->payment_status === 'paid' ? 'paid' : 'pending',
        ]);

        return [
            'snap_token' => $snapToken,
            'order_id' => $orderId,
        ];
    }

    public function verifySignature(array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $secretKey = trim((string) config('midtrans.signature_key'));

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $secretKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $secretKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    public function applyTransactionStatus(Reservation $reservation, array $payload): Reservation
    {
        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';
        $paymentType = $payload['payment_type'] ?? $reservation->payment_type;

        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'accept') {
                $this->markAsPaid($reservation, $paymentType);
            }
        } elseif ($transactionStatus === 'settlement') {
            $this->markAsPaid($reservation, $paymentType);
        } elseif ($transactionStatus === 'pending') {
            if ($reservation->payment_status !== 'paid') {
                $reservation->update([
                    'payment_status' => 'pending',
                    'payment_type' => $paymentType,
                ]);
            }
        } elseif (in_array($transactionStatus, ['deny', 'cancel'], true)) {
            if ($reservation->payment_status !== 'paid') {
                $reservation->update([
                    'payment_status' => 'failed',
                    'payment_type' => $paymentType,
                ]);
            }
        } elseif ($transactionStatus === 'expire') {
            if ($reservation->payment_status !== 'paid') {
                $reservation->update([
                    'payment_status' => 'expired',
                    'payment_type' => $paymentType,
                ]);
            }
        }

        return $reservation->fresh();
    }

    public function syncStatusFromMidtrans(Reservation $reservation): Reservation
    {
        if (empty($reservation->midtrans_order_id)) {
            return $reservation;
        }

        $serverKey = config('midtrans.server_key');
        $url = rtrim(config('midtrans.api_url'), '/') . '/' . urlencode($reservation->midtrans_order_id) . '/status';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->get($url);

        if ($response->successful()) {
            return $this->applyTransactionStatus($reservation, $response->json());
        }

        return $reservation;
    }

    protected function markAsPaid(Reservation $reservation, ?string $paymentType): void
    {
        $updates = [
            'payment_status' => 'paid',
            'payment_type' => $paymentType,
            'paid_at' => $reservation->paid_at ?? now(),
        ];

        // Otomatis konfirmasi reservasi yang masih pending setelah pembayaran lunas
        if ($reservation->status === 'pending') {
            $updates['status'] = 'confirmed';
        }

        $reservation->update($updates);
    }
}