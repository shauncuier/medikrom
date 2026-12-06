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

        'passkey' => [
            'sign_in' => 'Sign in with a passkey',
            'authenticating' => 'Authenticating...',
            'or_email' => 'Or continue with email',
        ],

        'login' => [
            'head' => 'Log in',
            'title' => 'Log in to your account',
            'description' => 'Enter your email and password below to log in',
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
        ],

        'forgot_password' => [
            'title' => 'Forgot password',
            'description' => 'Enter your email to receive a password reset link',
            'submit' => 'Email password reset link',
            'return_to' => 'Or, return to',
            'log_in' => 'log in',
        ],

        'reset_password' => [
            'title' => 'Reset password',
            'description' => 'Please enter your new password below',
            'submit' => 'Reset password',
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
        ],

        'security' => [
            'title' => 'Security settings',
            'password_heading' => 'Update password',
            'password_description' => 'Ensure your account is using a long, random password to stay secure',
            'current_password' => 'Current password',
            'new_password' => 'New password',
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

    'dev_components' => [
        'title' => 'Component sheet',
        'description' => 'Every shared component in one place. Local development only.',
        'appearance' => 'Appearance',
        'light' => 'Light',
        'dark' => 'Dark',
        'sections' => [
            'buttons' => 'Buttons',
            'inputs' => 'Inputs',
            'otp' => 'One-time code',
            'checkbox' => 'Checkbox',
            'select' => 'Select',
            'toggle_group' => 'Toggle group',
            'badges' => 'Badges',
            'queue' => 'Queue statuses',
            'card' => 'Card',
            'alerts' => 'Alerts',
            'toasts' => 'Toasts',
            'skeleton' => 'Skeleton',
            'empty' => 'Empty state',
            'switchers' => 'Switchers',
            'typography' => 'Type scale',
            'colours' => 'Colour tokens',
        ],
        'buttons' => [
            'primary' => 'Primary',
            'secondary' => 'Secondary',
            'outline' => 'Outline',
            'ghost' => 'Ghost',
            'destructive' => 'Delete',
            'link' => 'Link',
            'small' => 'Small',
            'default' => 'Default',
            'large' => 'Large, 48 px',
            'saving' => 'Saving…',
        ],
        'inputs' => [
            'label' => 'Patient name',
            'helper' => 'As on the national ID card.',
            'error_label' => 'Phone number',
            'error' => 'Enter an 11-digit mobile number.',
            'placeholder' => 'Type here',
        ],
        'otp' => [
            'label' => 'Six-digit code',
        ],
        'checkbox' => [
            'label' => 'Send the serial by SMS',
        ],
        'select' => [
            'label' => 'Visit type',
            'placeholder' => 'Choose a visit type',
            'new' => 'New patient',
            'follow_up' => 'Follow-up',
            'report' => 'Report review',
        ],
        'toggle' => [
            'label' => 'Source',
            'walk_in' => 'Walk-in',
            'phone' => 'Phone',
            'online' => 'Online',
        ],
        'badges' => [
            'default' => 'Default',
            'secondary' => 'Secondary',
            'outline' => 'Outline',
            'info' => 'Info',
            'success' => 'Success',
            'warning' => 'Warning',
            'destructive' => 'Error',
            'muted' => 'Muted',
        ],
        'card' => [
            'title' => 'Today\'s chamber',
            'description' => 'Evening session, 5 PM to 9 PM',
            'body' => 'Twelve serials booked, three patients waiting.',
            'action' => 'Open queue',
        ],
        'alerts' => [
            'default_title' => 'Heads up',
            'default_body' => 'Your changes are saved on this device until you are back online.',
            'destructive_title' => 'Could not save',
            'destructive_body' => 'Check your connection and try again.',
        ],
        'toasts' => [
            'success' => 'Show success',
            'error' => 'Show error',
            'undo' => 'Show undo',
            'success_message' => 'Serial added.',
            'error_message' => 'Could not add the serial.',
            'undo_message' => 'Serial cancelled.',
            'undo_action' => 'Undo',
        ],
        'empty' => [
            'title' => 'No serials yet',
            'body' => 'Add the first walk-in to start today\'s queue.',
            'action' => 'Add walk-in',
        ],
        'switchers' => [
            'workspace' => 'Workspace switcher',
            'language' => 'Language switcher',
        ],
        'typography' => [
            'sample' => 'Serial 18, নাম ও সিরিয়াল',
            'display' => 'Display',
            'h1' => 'Heading 1',
            'h2' => 'Heading 2',
            'h3' => 'Heading 3',
            'body' => 'Body',
            'small' => 'Small',
            'caption' => 'Caption',
            'serial' => 'Serial',
        ],
    ],

];
