<?php

namespace App\Logging;

use App\Support\PiiMask;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

/** `tap` for every file log channel: personal data is masked before the line is written. */
class MaskPersonalData
{
    public function __invoke(Logger $logger): void
    {
        $logger->getLogger()->pushProcessor(fn (LogRecord $record) => $record->with(
            message: PiiMask::text($record->message),
            context: PiiMask::value($record->context),
            extra: PiiMask::value($record->extra),
        ));
    }
}
