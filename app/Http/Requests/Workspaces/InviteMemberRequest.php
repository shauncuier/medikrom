<?php

namespace App\Http\Requests\Workspaces;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Workspaces\Invitations\Recipient;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'contact' => ['required', 'string', 'max:254', function (string $attribute, mixed $value, Closure $fail) {
                if (! is_string($value) || Recipient::parse($value) === null) {
                    $fail('app.staff.errors.contact_invalid')->translate();
                }
            }],
            // V1 invites receptionists only (SPEC-workspaces assumption 3); owners are promoted afterwards.
            'role' => $this->routeIs('invitations.store') ? ['required', Rule::in([PracticeRole::Receptionist->value])] : ['prohibited'],
        ];
    }

    public function recipient(): Recipient
    {
        return Recipient::parse($this->string('contact')->value()) ?? abort(422);
    }

    public function attributes(): array
    {
        return ['contact' => __('app.staff.invite.contact'), 'role' => __('app.staff.invite.role')];
    }
}
