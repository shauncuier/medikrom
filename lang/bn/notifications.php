<?php

/*
| Message templates per event, keyed by the event id (otp.code → events.otp.code).
| SMS templates may use only the event's SMS-safe variables and must fit the event's segment limit
| (SmsContentGuard): one Bangla segment is 70 characters. Never put clinical details in any template.
*/

return [

    'events' => [
        'otp' => [
            'code' => [
                'sms' => 'আপনার মেডিক্রম কোড :code। :minutes মিনিট বৈধ। কাউকে জানাবেন না।',
                'mail' => [
                    'subject' => 'আপনার মেডিক্রম কোড',
                    'body' => 'আপনার মেডিক্রম কোড :code। কোডটি :minutes মিনিট বৈধ। কাউকে জানাবেন না।',
                ],
                'inbox' => [
                    'title' => 'সাইন-ইন কোড পাঠানো হয়েছে',
                    'body' => 'আপনাকে একটি সাইন-ইন কোড পাঠানো হয়েছে। কোডটি :minutes মিনিট বৈধ।',
                ],
            ],
        ],

        'invitation' => [
            'sent' => [
                'sms' => ':workspace আপনাকে মেডিক্রমে আমন্ত্রণ জানিয়েছে: :link',
                'mail' => [
                    'subject' => 'মেডিক্রমে :workspace-এ আপনার আমন্ত্রণ',
                    'body' => ':inviter আপনাকে মেডিক্রমে :workspace-এ যোগ দিতে আমন্ত্রণ জানিয়েছেন।',
                    'action' => 'আমন্ত্রণ গ্রহণ করুন',
                ],
                'inbox' => [
                    'title' => ':workspace-এ আমন্ত্রণ',
                    'body' => ':inviter আপনাকে :workspace-এ যোগ দিতে আমন্ত্রণ জানিয়েছেন।',
                ],
            ],
        ],
    ],

    'fallback' => [
        'title' => 'নোটিফিকেশন',
        'body' => 'বিস্তারিত দেখতে মেডিক্রম খুলুন।',
    ],

];
