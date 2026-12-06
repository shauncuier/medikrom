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
    ],

    'fallback' => [
        'title' => 'Notification',
        'body' => 'Open Medikrom for the details.',
    ],

];
