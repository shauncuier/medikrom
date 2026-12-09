<?php

return [

    'brand' => [
        'name' => 'Medikrom',
    ],

    'nav' => [
        'language' => 'Language',
        'platform' => 'Platform',
        'dashboard' => 'Dashboard',
        'settings' => 'Settings',
        'log_out' => 'Log out',
        'navigation_menu' => 'Navigation menu',
    ],

    'auth' => [
        'email' => 'Email address',
        'email_placeholder' => 'email@example.com',
        'password' => 'Password',
        'name' => 'Name',
        'full_name' => 'Full name',
        'confirm_password' => 'Confirm password',
        'login_field' => 'Mobile number or email',
        'login_placeholder' => '01XXXXXXXXX',
        'phone' => 'Mobile number',

        'passkey' => [
            'sign_in' => 'Sign in with a passkey',
            'authenticating' => 'Authenticating...',
            'or_email' => 'Or continue with email',
        ],

        'login' => [
            'head' => 'Log in',
            'title' => 'Log in to your account',
            'description' => 'Enter your mobile number or email and your password',
            'submit' => 'Log in',
            'forgot_password' => 'Forgot your password?',
            'remember' => 'Remember me',
            'no_account' => "Don't have an account?",
            'sign_up' => 'Sign up',
        ],

        'register' => [
            'head' => 'Register',
            'title' => 'Create an account',
            'description' => 'Enter your details below to create your account',
            'submit' => 'Create account',
            'have_account' => 'Already have an account?',
            'log_in' => 'Log in',
            'login_hint' => 'We will send a 6-digit code by SMS to verify a mobile number.',
        ],

        'forgot_password' => [
            'title' => 'Forgot password',
            'description' => 'Enter your mobile number or email. We will send a code by SMS or a link by email.',
            'submit' => 'Continue',
            'return_to' => 'Or, return to',
            'log_in' => 'log in',
        ],

        'reset_password' => [
            'title' => 'Reset password',
            'description' => 'Please enter your new password below',
            'submit' => 'Reset password',
        ],

        'verify_phone' => [
            'head' => 'Verify your number',
            'title' => 'Enter the code',
            'description' => 'We sent a 6-digit code by SMS. It is valid for 10 minutes.',
            'sent_to' => 'Code sent to :phone',
            'code' => 'SMS code',
            'submit' => 'Verify',
            'resend' => 'Send a new code',
            'resend_in' => 'Send a new code in :seconds s',
            'code_sent' => 'A new code is on its way.',
            'log_out' => 'Use a different account',
        ],

        'reset_password_phone' => [
            'head' => 'Reset password',
            'title' => 'Reset your password',
            'description' => 'Enter the code from the SMS and choose a new password.',
            'sent_to' => 'Code sent to :phone',
            'code' => 'SMS code',
            'submit' => 'Set new password',
            'start_over' => 'Use a different number',
        ],

        'confirm_password_page' => [
            'title' => 'Confirm password',
            'description' => 'This is a secure area of the application. Please confirm your password before continuing.',
            'passkey' => 'Confirm with passkey',
            'confirming' => 'Confirming...',
            'or_password' => 'Or confirm with password',
            'submit' => 'Confirm password',
        ],

        'verify_email' => [
            'title' => 'Email verification',
            'description' => 'Please verify your email address by clicking on the link we just emailed to you.',
            'link_sent' => 'A new verification link has been sent to the email address you provided during registration.',
            'resend' => 'Resend verification email',
            'log_out' => 'Log out',
        ],

        'two_factor_challenge' => [
            'head' => 'Two-factor authentication',
            'recovery_title' => 'Recovery code',
            'recovery_description' => 'Please confirm access to your account by entering one of your emergency recovery codes.',
            'recovery_placeholder' => 'Enter recovery code',
            'use_code' => 'login using an authentication code',
            'code_title' => 'Authentication code',
            'code_description' => 'Enter the authentication code provided by your authenticator application.',
            'use_recovery' => 'login using a recovery code',
            'continue' => 'Continue',
            'or_you_can' => 'or you can',
        ],
    ],

    'settings' => [
        'language' => 'Language',
        'title' => 'Settings',
        'description' => 'Manage your profile and account settings',

        'profile' => [
            'title' => 'Profile settings',
            'heading' => 'Profile',
            'description' => 'Update your name and email address',
            'unverified' => 'Your email address is unverified.',
            'resend' => 'Click here to re-send the verification email.',
            'link_sent' => 'A new verification link has been sent to your email address.',
            'phone' => 'Mobile number',
            'phone_help' => 'You sign in with this number. Changing it is not possible yet.',
        ],

        'security' => [
            'title' => 'Security settings',
            'password_heading' => 'Update password',
            'password_description' => 'Ensure your account is using a long, random password to stay secure',
            'current_password' => 'Current password',
            'new_password' => 'New password',
            'mfa_required' => 'Your account works with patient data. Turn on two-factor authentication or add a passkey to continue.',
        ],

        'sessions' => [
            'title' => 'Sessions',
            'heading' => 'Signed-in devices',
            'description' => 'Sign out of devices you do not recognise or no longer use.',
            'this_device' => 'This device',
            'unknown_device' => 'Unknown device',
            'device' => ':browser on :platform',
            'last_active' => 'Last active :time',
            'revoke' => 'Sign out',
            'revoke_label' => 'Sign out :device',
            'revoke_others' => 'Sign out all other devices',
            'no_others' => 'No other devices are signed in.',
            'not_tracked' => 'This server does not keep a list of sessions.',
        ],

        'appearance' => [
            'title' => 'Appearance settings',
            'description' => 'Update the appearance settings for your account',
            'light' => 'Light',
            'dark' => 'Dark',
            'system' => 'System',
        ],

        'delete_user' => [
            'heading' => 'Delete account',
            'description' => 'Delete your account and all of its resources',
            'warning' => 'Warning',
            'warning_text' => 'Please proceed with caution, this cannot be undone.',
            'button' => 'Delete account',
            'confirm_title' => 'Are you sure you want to delete your account?',
            'confirm_description' => 'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.',
        ],

        'two_factor' => [
            'title' => 'Two-factor authentication',
            'description' => 'Manage your two-factor authentication settings',
            'enabled_text' => 'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
            'disabled_text' => 'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
            'disable' => 'Disable 2FA',
            'enable' => 'Enable 2FA',
            'continue_setup' => 'Continue setup',
            'fetch_qr_failed' => 'Failed to fetch QR code',
            'fetch_setup_failed' => 'Failed to fetch a setup key',
            'fetch_codes_failed' => 'Failed to fetch recovery codes',

            'recovery' => [
                'title' => '2FA recovery codes',
                'description' => 'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.',
                'view' => 'View recovery codes',
                'hide' => 'Hide recovery codes',
                'regenerate' => 'Regenerate codes',
                'list_label' => 'Recovery codes',
                'loading' => 'Loading recovery codes',
                'warning' => 'Each recovery code can be used once to access your account and will be removed after use. If you need more, click ":action" above.',
            ],

            'modal' => [
                'enabled_title' => 'Two-factor authentication enabled',
                'enabled_description' => 'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
                'verify_title' => 'Verify authentication code',
                'verify_description' => 'Enter the 6-digit code from your authenticator app',
                'enable_title' => 'Enable two-factor authentication',
                'enable_description' => 'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app',
                'close' => 'Close',
                'continue' => 'Continue',
                'or_manual' => 'or, enter the code manually',
                'back' => 'Back',
                'confirm' => 'Confirm',
            ],
        ],

        'passkeys' => [
            'title' => 'Passkeys',
            'description' => 'Manage your passkeys for passwordless sign-in',
            'empty_title' => 'No passkeys yet',
            'empty_description' => 'Add a passkey to sign in without a password',
            'added' => 'Added :time',
            'last_used' => 'Last used :time',
            'remove' => 'Remove',
            'remove_title' => 'Remove passkey',
            'remove_confirm' => 'Are you sure you want to remove the ":name" passkey? You will no longer be able to use it to sign in.',
            'removing' => 'Removing...',
            'not_supported' => 'Passkeys are not supported in this browser.',
            'add' => 'Add passkey',
            'name' => 'Passkey name',
            'name_placeholder' => 'e.g., MacBook Pro, iPhone',
            'name_help' => 'A name helps you identify this passkey later.',
            'register' => 'Register passkey',
            'registering' => 'Registering...',
        ],
    ],

    'dashboard' => [
        'title' => 'Dashboard',
        'noWorkspace' => [
            'title' => 'No workspace yet',
            'body' => 'Your account is not part of a clinic or practice yet. Ask a clinic owner to invite you.',
        ],
    ],

    'welcome' => [
        'title' => 'Welcome',
        'log_in' => 'Log in',
        'benefits_heading' => 'What Medikrom gives you',
        'headline' => 'Your chamber, in order.',
        'subhead' => 'Serials, queue and prescriptions for Bangladeshi doctors and their assistants — in English and বাংলা.',
        'cta_doctor' => 'Start free',
        'cta_login' => 'Log in',
        'benefits' => [
            'serials' => [
                'title' => 'Serials without the crowd',
                'body' => 'Add walk-ins in seconds. Patients get their serial by SMS.',
            ],
            'prescriptions' => [
                'title' => 'Clear prescriptions',
                'body' => 'Printed with your BMDC number and a QR code anyone can check.',
            ],
            'phone' => [
                'title' => 'Works on a phone',
                'body' => 'Built for slow internet and busy evenings.',
            ],
        ],
        'trust' => 'Your patients\' data is never shared with drug companies.',
        'footer' => '© :year :name',
    ],

    'notifications' => [
        'title' => 'Notifications',
        'description' => 'Messages about your account and your clinics',
        'bell' => 'Notifications',
        'bell_unread' => 'Notifications, :count unread',
        'unread' => 'New',
        'mark_read' => 'Mark as read',
        'mark_all_read' => 'Mark all as read',
        'list_label' => 'Your notifications',
        'empty_title' => 'No notifications yet',
        'empty_body' => 'Messages about your account and your clinics will appear here.',
    ],

    'workspaces' => [
        'title' => 'Workspaces',
        'choose_title' => 'Choose a workspace',
        'choose_description' => 'Pick the clinic or practice you want to work in',
        'none' => 'You are not a member of any workspace yet.',
        'switch' => 'Switch workspace',
        'current' => 'Current workspace',
        'select' => 'Select workspace',
        'roles' => [
            'ORG_OWNER' => 'Owner',
            'ORG_ADMIN' => 'Admin',
            'DOCTOR' => 'Doctor',
            'RECEPTIONIST' => 'Receptionist',
            'ACCOUNTANT' => 'Accountant',
            'PRACTICE_OWNER' => 'Practice owner',
        ],
    ],

    'common' => [
        'language' => [
            'switch_to' => 'Switch language to :language',
            'en' => 'English',
            'bn' => 'বাংলা',
        ],
        'save' => 'Save',
        'cancel' => 'Cancel',
        'hide_password' => 'Hide password',
        'show_password' => 'Show password',
    ],

    'errors' => [
        'generic' => 'Something went wrong. Please try again.',
        'alert_title' => 'Something went wrong.',
    ],

    'queue' => [
        'status' => [
            'booked' => 'Booked',
            'waiting' => 'Waiting',
            'with_doctor' => 'With doctor',
            'done' => 'Done',
            'no_show' => 'No-show',
            'cancelled' => 'Cancelled',
        ],
    ],
];
