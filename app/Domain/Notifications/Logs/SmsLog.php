<?php

namespace App\Domain\Notifications\Logs;

use App\Support\Phone;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Platform-level SMS delivery log: no body, no raw number. Not BelongsToTenant: rows may have no
 * workspace, so read it only through Tenancy::system().
 *
 * @property string $id
 * @property string $notification_id
 * @property string $event
 * @property string $recipient_hash
 * @property string $recipient_last4
 * @property string $locale
 * @property int $segments
 * @property string|null $provider
 * @property string|null $provider_message_id
 * @property DeliveryStatus $status
 * @property string|null $error_code
 * @property int $attempts
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class SmsLog extends Model
{
    use HasUuids, RecordsDelivery;

    protected $guarded = [];

    protected function casts(): array
    {
        return [...$this->deliveryCasts(), 'segments' => 'integer'];
    }

    public static function open(string $notificationId, string $event, string $phone, string $locale, int $segments, string $provider, ?string $workspace): self
    {
        return self::query()->firstOrCreate(
            ['notification_id' => $notificationId, 'recipient_hash' => self::hashRecipient($phone)],
            [
                'event' => $event,
                'recipient_last4' => Phone::lastFour($phone),
                'locale' => $locale,
                'segments' => $segments,
                'provider' => $provider,
                'status' => DeliveryStatus::Queued,
                ...self::workspaceColumns($workspace),
            ],
        );
    }
}
