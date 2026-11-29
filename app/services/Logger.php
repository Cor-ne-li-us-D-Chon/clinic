<?php
/**
 * Logger Service
 * PSR-3 inspired file-based logger with level filtering and daily rotation
 */
class Logger
{
    private static string $logPath  = '';
    private static string $logLevel = 'debug';

    private static array $levels = [
        'debug'    => 0,
        'info'     => 1,
        'warning'  => 2,
        'error'    => 3,
        'critical' => 4,
    ];

    public static function init(string $logPath, string $level = 'debug'): void
    {
        self::$logPath  = rtrim($logPath, '/\\');
        self::$logLevel = strtolower($level);

        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0775, true);
        }
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('debug', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function critical(string $message, array $context = []): void
    {
        self::log('critical', $message, $context);
    }

    private static function log(string $level, string $message, array $context = []): void
    {
        // Filter by minimum level
        $minLevel = self::$levels[self::$logLevel] ?? 0;
        $curLevel = self::$levels[$level] ?? 0;

        if ($curLevel < $minLevel) {
            return;
        }

        if (empty(self::$logPath)) {
            self::$logPath = ROOT_PATH . '/storage/logs';
        }

        $date     = date('Y-m-d');
        $time     = date('Y-m-d H:i:s');
        $logFile  = self::$logPath . "/clinic-{$date}.log";

        $contextStr = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_SLASHES);
        $entry      = "[{$time}] " . strtoupper($level) . ": {$message}{$contextStr}" . PHP_EOL;

        // Rotate old log files (keep 30 days)
        self::rotate();

        file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Delete log files older than LOG_MAX_FILES days
     */
    private static function rotate(): void
    {
        static $rotated = false;
        if ($rotated || empty(self::$logPath)) {
            return;
        }
        $rotated = true;

        $maxFiles = (int) env('LOG_MAX_FILES', 30);
        $files    = glob(self::$logPath . '/clinic-*.log');

        if (!$files || count($files) <= $maxFiles) {
            return;
        }

        sort($files);
        $toDelete = array_slice($files, 0, count($files) - $maxFiles);
        foreach ($toDelete as $file) {
            @unlink($file);
        }
    }

    /**
     * Read the most recent log entries
     */
    public static function recent(int $lines = 100): array
    {
        $date    = date('Y-m-d');
        $logFile = self::$logPath . "/clinic-{$date}.log";

        if (!file_exists($logFile)) {
            return [];
        }

        $content = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_slice(array_reverse($content), 0, $lines);
    }
}
