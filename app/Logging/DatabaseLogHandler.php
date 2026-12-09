<?php

namespace App\Logging;

use Illuminate\Support\Facades\DB;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class DatabaseLogHandler extends AbstractProcessingHandler
{
    public function __construct(int|string|Level $level = Level::Debug, bool $bubble = true)
    {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        try {
            DB::table('system_logs')->insert([
                'level'     => strtolower($record->level->name),
                'message'   => $record->message,
                'context'   => json_encode($record->context ?: null),
                'channel'   => $record->channel,
                'logged_at' => $record->datetime->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Never let logging crash the app
        }
    }
}
