<?php

namespace App\Domain\Notifications\Logs;

use App\Domain\Notifications\MedikromNotification;
use App\Domain\Tenancy\Workspace;

/**
 * One row per notification and recipient, kept across retries. The last allowed attempt that fails marks it failed.
 */
trait RecordsDelivery
{
    public static function hashRecipient(string $recipient): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($recipient)), (string) config('app.key'));
    }

    public function markSent(?string $providerMessageId): void
    {
        $this->forceFill([
            'status' => DeliveryStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'error_code' => null,
            'attempts' => $this->attempts + 1,
        ])->save();
    }

    public function recordFailure(string $errorCode): void
    {
        $attempts = $this->attempts + 1;

        $this->forceFill([
            'status' => $attempts >= MedikromNotification::TRIES ? DeliveryStatus::Failed : DeliveryStatus::Queued,
            'error_code' => substr(preg_replace('/[^A-Za-z0-9_.:-]/', '', $errorCode) ?? '', 0, 64) ?: 'unknown',
            'attempts' => $attempts,
        ])->save();
    }

    /** @return array<string, string> */
    protected static function workspaceColumns(?string $workspace): array
    {
        $parsed = Workspace::parse($workspace);

        return $parsed === null ? [] : [$parsed->type->column() => $parsed->id];
    }

    /** @return array<string, string> */
    protected function deliveryCasts(): array
    {
        return ['status' => DeliveryStatus::class, 'attempts' => 'integer'];
    }
}
