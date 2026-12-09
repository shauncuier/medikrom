<?php

namespace Database\Factories;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\Recipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Create inside Tenancy::system() (or a tenant context) with ->for($practice, 'practice').
 *
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        $recipient = Recipient::phone('+88018'.fake()->unique()->numerify('########'));

        return [
            'role' => PracticeRole::Receptionist->value,
            'channel' => $recipient->channel,
            'recipient_hash' => $recipient->hash(),
            'recipient_hint' => $recipient->hint(),
            'token_hash' => Invitation::hashToken(Invitation::newToken()),
            'expires_at' => now()->addDays(Invitation::TTL_DAYS),
        ];
    }

    public function recipient(string $contact): static
    {
        $recipient = Recipient::parse($contact) ?? throw new \InvalidArgumentException('Not a phone or email.');

        return $this->state([
            'channel' => $recipient->channel,
            'recipient_hash' => $recipient->hash(),
            'recipient_hint' => $recipient->hint(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }
}
