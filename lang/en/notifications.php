<?php

/*
| Message templates per event, keyed by the event id (otp.code → events.otp.code).
| SMS templates may use only the event's SMS-safe variables and must fit the event's segment limit
| (SmsContentGuard). Never put clinical details in any template.
*/

return [

    'events' => [
        'otp' => [
            'code' => [
                'sms' => 'Your Medikrom code is :code. Valid for :minutes minutes. Do not share it with anyone.',
                'mail' => [
                    'subject' => 'Your Medikrom code',
                    'body' => 'Your Medikrom code is :code. It is valid for :minutes minutes. Do not share it with anyone.',
                ],
                'inbox' => [
                    'title' => 'Sign-in code sent',
                    'body' => 'A sign-in code was sent to you. It is valid for :minutes minutes.',
                ],
            ],
        ],

        'invitation' => [
            'sent' => [
                'sms' => ':workspace invited you to Medikrom: :link',
                'mail' => [
                    'subject' => 'You are invited to :workspace on Medikrom',
                    'body' => ':inviter invited you to join :workspace on Medikrom.',
                    'action' => 'Accept invitation',
                ],
                'inbox' => [
                    'title' => 'Invitation to :workspace',
                    'body' => ':inviter invited you to join :workspace.',
                ],
            ],
        ],

        'doctor' => [
            'verification_submitted' => [
                'inbox' => [
                    'title' => 'Verification waiting for review',
                    'body' => ':doctor sent documents for verification.',
                ],
            ],
            'verification_approved' => [
                'sms' => 'Your Medikrom profile is verified.',
                'mail' => [
                    'subject' => 'Your Medikrom profile is verified',
                    'body' => 'Your Medikrom profile is verified.',
                ],
                'inbox' => [
                    'title' => 'Profile verified',
                    'body' => 'Your documents were approved. Your profile is verified.',
                ],
            ],
            'verification_needs_changes' => [
                'inbox' => [
                    'title' => 'Verification needs changes',
                    'body' => 'Open Settings, then Verification, to see what to change.',
                ],
            ],
        ],
    ],

    'fallback' => [
        'title' => 'Notification',
        'body' => 'Open Medikrom for the details.',
    ],

];
