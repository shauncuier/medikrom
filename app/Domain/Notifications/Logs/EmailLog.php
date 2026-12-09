<?php

namespace App\Domain\Notifications\Logs;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Platform-level email delivery log: no body, no raw address (hash + domain). Not BelongsToTenant:
 * rows may have no workspace, so read it only through Tenancy::system().
 *
 * @property string $id
 * @property string $notification_id
 * @property string $event
 * @property string $recipient_hash
 * @property string $recipient_domain
 * @property string $locale
 * @property string|null $provider_message_id
 * @property DeliveryStatus $status
 * @property string|null $error_code
 * @property int $attempts
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class EmailLog extends Model
{
    use HasUuids, RecordsDelivery;

    protected $guarded = [];

    protected function casts(): array
    {
        return $this->deliveryCasts();
    }

    public static function open(string $notificationId, string $event, string $email, string $locale, ?string $workspace): self
    {
        return self::query()->firstOrCreate(
            ['notification_id' => $notificationId, 'recipient_hash' => self::hashRecipient($email)],
            [
                'event' => $event,
                'recipient_domain' => Str::lower(Str::afterLast($email, '@')),
                'locale' => $locale,
                'status' => DeliveryStatus::Queued,
                ...self::workspaceColumns($workspace),
            ],
        );
    }
}
