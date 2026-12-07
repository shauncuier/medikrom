<?php

namespace App\Domain\Notifications\Logs;

use App\Domain\Notifications\MedikromNotification;
use App\Domain\Tenancy\Workspace;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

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

    /**
     * A notification that is not queued is never retried, so its first failure is final.
     */
    public function recordFailure(string $errorCode, ?Notification $notification = null): void
    {
        $attempts = $this->attempts + 1;
        $allowed = $notification instanceof ShouldQueue ? (int) ($notification->tries ?? MedikromNotification::TRIES) : 1;

        $this->forceFill([
            'status' => $attempts >= $allowed ? DeliveryStatus::Failed : DeliveryStatus::Queued,
            'error_code' => substr(preg_replace('/[^A-Za-z0-9_.:-]/', '', $errorCode) ?? '', 0, 64) ?: 'unknown',
            'attempts' => $attempts,
        ])->save();
    }

    /** Marks rows still queued since before the cutoff as failed (the worker died or the job was lost). */
    public static function failStale(CarbonInterface $before): int
    {
        return self::query()
            ->where('status', DeliveryStatus::Queued->value)
            ->where('updated_at', '<', $before)
            ->update(['status' => DeliveryStatus::Failed->value, 'error_code' => 'stale']);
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
