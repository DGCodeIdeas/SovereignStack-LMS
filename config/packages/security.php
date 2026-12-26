<?php

declare(strict_types=1);

use SovereignStack\Lms\Security\SpaAuthenticationEntryPoint;

return [
    'security' => [
        'password_hashers' => [
            'SovereignStack\Lms\Security\Identity\PasswordUser' => 'auto',
            'SovereignStack\Lms\Security\Identity\SecurityUser' => 'auto',
        ],
        'providers' => [
            'app_user_provider' => [
                'id' => 'SovereignStack\Lms\Security\Identity\DbalUserProvider',
            ],
        ],
        'firewalls' => [
            'dev' => [
                'pattern' => '^/(_(profiler|wdt)|css|images|js)/',
                'security' => false,
            ],
            'spa_api' => [
                'pattern' => '^/spa-api/',
                'lazy' => true,
                'provider' => 'app_user_provider',
                'context' => 'main',
                'entry_point' => SpaAuthenticationEntryPoint::class,
            ],
            'main' => [
                'lazy' => true,
                'provider' => 'app_user_provider',
                'form_login' => [
                    'login_path' => 'app_login',
                    'check_path' => 'app_login',
                    'enable_csrf' => true,
                    'username_parameter' => 'email',
                    'password_parameter' => 'password',
                    'default_target_path' => 'app_dashboard',
                ],
                'logout' => [
                    'path' => 'security_logout_post',
                    'enable_csrf' => true,
                    'csrf_parameter' => '_csrf_token',
                    'csrf_token_id' => 'logout',
                    'target' => 'app_login',
                ],
                'login_throttling' => [
                    'max_attempts' => 5,
                    'interval' => '15 minutes',
                ],
            ],
        ],
        'access_control' => [
            ['path' => '^/_test', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/health', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/ready', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/login', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/register', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/verify/email', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/reset-password', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/assets', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/spa-api/', 'roles' => 'ROLE_USER'],
            ['path' => '^/', 'roles' => 'ROLE_USER'],
        ],
    ],
];
