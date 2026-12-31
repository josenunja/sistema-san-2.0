<?php

return [
    'installed' => (bool) env('DESKTOP_INSTALLED', false),
    'setup_token' => env('DESKTOP_SETUP_TOKEN', ''),
    'installation_demo' => (bool) env('DESKTOP_INSTALLATION_DEMO', false),
    'instance' => env('DESKTOP_INSTANCE', ''),
    'demo' => (bool) env('DESKTOP_DEMO', false),
    'nonce' => env('DESKTOP_DEMO_NONCE', ''),
];
