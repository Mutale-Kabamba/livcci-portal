<?php

// Route names printed into public pages by @routes (Ziggy). Admin-panel, payment, webhook and
// private-file routes are left out: the Vue pages don't use them, and there's no need to publish them.
return [
    'except' => [
        'filament.*',
        'livewire.*',
        'job-module.*',
        'storage.*',
        'files.*',
        'webhooks.*',
        'payments.*',
        'events.admin.*',
        'events.order*',
        'sitemap',
        'robots',
    ],
];
