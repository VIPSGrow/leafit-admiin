<?php

namespace App\Services\Payments;

class PayOnServicePaymentService
{
    public const TIMING = 'pay_on_service';

    public function __construct()
    {
        helper('function');
    }

    public function isDeferred(array $order): bool
    {
        return ($order['payment_timing'] ?? '') === self::TIMING;
    }

    public function prepareGatewayAttempt(int $orderId, int $userId, string $gateway): ?string
    {
        $order = \Config\Database::connect()->table('orders')
            ->where('id', $orderId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (empty($order)) {
            return labels(ORDER_NOT_FOUND, 'Order not found');
        }

        if (!$this->isDeferred($order)) {
            return null;
        }

        if (($order['status'] ?? '') !== 'booking_ended') {
            return labels('payment_available_after_service', 'Payment is available after the service is finished.');
        }

        if ((int) ($order['payment_status'] ?? 0) === 1) {
            return labels('order_already_paid', 'This booking has already been paid.');
        }

        if ((float) ($order['final_total'] ?? 0) <= 0) {
            return labels(DETAILS_NOT_FOUND, 'Invalid booking amount');
        }

        if (!update_details([
            'payment_method' => strtolower($gateway),
            'payment_status' => 0,
        ], ['id' => $orderId], 'orders')) {
            return labels(SOMETHING_WENT_WRONG, 'Unable to start online payment');
        }

        return null;
    }

    public function markGatewaySuccess(int $orderId, string $gateway): bool
    {
        $order = \Config\Database::connect()->table('orders')
            ->where('id', $orderId)
            ->get()
            ->getRowArray();

        if (empty($order) || !$this->isDeferred($order)) {
            return false;
        }

        $updates = [
            'payment_method' => strtolower($gateway),
            'payment_status' => 1,
        ];

        if ((float) ($order['total_additional_charge'] ?? 0) > 0) {
            $updates['payment_status_of_additional_charge'] = '1';
            $updates['payment_method_of_additional_charge'] = strtolower($gateway);
        }

        if (!update_details($updates, ['id' => $orderId], 'orders')) {
            throw new \RuntimeException('Unable to mark the Pay on Service booking as paid.');
        }
        return true;
    }

    public function markGatewayFailure(int $orderId, string $gateway): bool
    {
        $order = \Config\Database::connect()->table('orders')
            ->where('id', $orderId)
            ->get()
            ->getRowArray();

        if (empty($order) || !$this->isDeferred($order)) {
            return false;
        }

        if ((int) ($order['payment_status'] ?? 0) !== 1) {
            if (!update_details([
                'payment_method' => strtolower($gateway),
                'payment_status' => 2,
            ], ['id' => $orderId], 'orders')) {
                throw new \RuntimeException('Unable to record the failed Pay on Service payment.');
            }
        }

        return true;
    }
}
