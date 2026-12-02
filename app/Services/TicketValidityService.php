<?php

namespace App\Services;

use App\Models\EventTicket;
use App\Models\Registration;
use Illuminate\Support\Carbon;

class TicketValidityService
{
    public function evaluate(EventTicket $ticket): array
    {
        $raw = $ticket->special_validity;

        // Tickets without special restrictions are always available.
        if ($raw === null || trim((string) $raw) === '') {
            return [
                'description' => null,
                'available' => true,
            ];
        }

        $validity = json_decode((string) $raw, true);

        // Invalid JSON cannot be treated as a valid ticket restriction.
        if (!is_array($validity)) {
            return [
                'description' => (string) $raw,
                'available' => false,
            ];
        }

        // Date-based ticket restriction.
        if (($validity['type'] ?? null) === 'date') {
            $validUntil = $validity['date'] ?? null;

            if (!is_string($validUntil) || trim($validUntil) === '') {
                return [
                    'description' => (string) $raw,
                    'available' => false,
                ];
            }

            $validUntil = trim($validUntil);

            try {
                $date = Carbon::createFromFormat('!Y-m-d', $validUntil);

                if (!$date || $date->format('Y-m-d') !== $validUntil) {
                    throw new \InvalidArgumentException('Invalid date format.');
                }

                return [
                    'description' => 'Available until ' . $date->format('F j, Y'),
                    'available' => Carbon::now()->lessThanOrEqualTo(
                        $date->copy()->endOfDay()
                    ),
                ];
            } catch (\Throwable) {
                return [
                    'description' => 'Available until ' . $validUntil,
                    'available' => false,
                ];
            }
        }

        // Quantity-based ticket restriction.
        if (($validity['type'] ?? null) === 'amount') {
            $amount = $validity['amount'] ?? null;

            if (
                !is_int($amount) &&
                !(is_string($amount) && ctype_digit($amount))
            ) {
                return [
                    'description' => (string) $raw,
                    'available' => false,
                ];
            }

            $maxAmount = (int) $amount;

            $soldCount = Registration::where(
                'ticket_id',
                $ticket->id
            )->count();

            return [
                'description' => $maxAmount . ' tickets available',
                'available' => $maxAmount > 0 && $soldCount < $maxAmount,
            ];
        }

        // Unknown restriction types are not considered available.
        return [
            'description' => (string) $raw,
            'available' => false,
        ];
    }
}