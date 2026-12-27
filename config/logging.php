<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    | Debug trail of every mobile-app API call (storage/logs/mobile-api.log).
    | Off by default — see App\Http\Middleware\LogMobileApiRequests.
    */
    'mobile_api_debug' => (bool) env('MOBILE_API_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            // `failures_errors` is always added: a LOG_STACK in .env must not stop errors reaching failures.log.
            'channels' => array_values(array_unique([...explode(',', (string) env('LOG_STACK', 'single')), 'failures_errors'])),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 1),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', 'Laravel Log'),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        /*
         * Everything one facility-migration import does — the browser's steps
         * as well as this server's — under a shared trace id. laravel.log is
         * far too noisy to follow a single upload through.
         */
        /*
         * The PERMANENT failure file: every API answer of 400+ (LogApiFailures),
         * every app/website crash report (ClientErrorController) and — through
         * `failures_errors` in the stack — every error-level line from anywhere.
         * One file a day, kept 30 days, personal data masked;
         * read it with `php artisan logs:failures`. One JSON object per line.
         */
        'failures' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'daily',
            'days' => 30,
            'path' => storage_path('logs/failures.log'),
            'level' => 'debug',
            'formatter' => \Monolog\Formatter\JsonFormatter::class,
        ],

        'mobile_api' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'daily',
            'days' => 7,
            'path' => storage_path('logs/mobile-api.log'),
            'level' => 'info',
        ],

        'failures_errors' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'driver' => 'daily',
            'days' => 30,
            'path' => storage_path('logs/failures.log'),
            'level' => 'error',
            'formatter' => \Monolog\Formatter\JsonFormatter::class,
        ],

        'migration' => [
            'driver' => 'daily',
            'path' => storage_path('logs/facility-migration.log'),
            'level' => 'debug',
            'days' => 7,
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'tap' => [\App\Logging\MaskPersonalData::class],
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
