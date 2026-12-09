<?php

namespace App\Domain\Workspaces\Invitations;

use App\Domain\Notifications\Logs\SmsLog;
use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * Who an invitation is for: a Bangladeshi mobile number (normalised) or an email (lower-cased).
 * Only the hash and a display hint are ever stored.
 */
final readonly class Recipient
{
    private function __construct(
        public InvitationChannel $channel,
        public string $address,
    ) {}

    public static function parse(string $input): ?self
    {
        $input = trim($input);

        if (str_contains($input, '@')) {
            $email = Str::lower($input);

            return filter_var($email, FILTER_VALIDATE_EMAIL) === false ? null : new self(InvitationChannel::Email, $email);
        }

        $phone = Phone::normalize($input);

        return $phone === null ? null : new self(InvitationChannel::Phone, $phone);
    }

    public static function phone(string $phone): self
    {
        return new self(InvitationChannel::Phone, $phone);
    }

    public static function email(string $email): self
    {
        return new self(InvitationChannel::Email, Str::lower(trim($email)));
    }

    /** Same keyed hash as the delivery logs, prefixed by channel so a phone can never match an email. */
    public function hash(): string
    {
        return SmsLog::hashRecipient($this->channel->value.':'.$this->address);
    }

    /** "5678" for a phone, "a•••@example.com" for an email. */
    public function hint(): string
    {
        if ($this->channel === InvitationChannel::Phone) {
            return Phone::lastFour($this->address);
        }

        [$local, $domain] = explode('@', $this->address, 2);

        return mb_substr($local, 0, 1).'•••@'.$domain;
    }
}
