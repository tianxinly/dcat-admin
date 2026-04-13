<?php

namespace Dcat\Admin\LogViewer;

use Dcat\Admin\Exception\RuntimeException;

class LogViewer
{
    /**
     * The log file name.
     *
     * @var string|null
     */
    public $file;

    /**
     * The path of log file.
     *
     * @var string|null
     */
    protected $filePath;

    /**
     * Start and end offset in current page.
     *
     * @var array
     */
    protected $pageOffset = [];

    /**
     * @var array
     */
    public static $levelColors = [
        'EMERGENCY' => 'black',
        'ALERT' => 'navy',
        'CRITICAL' => 'maroon',
        'ERROR' => 'red',
        'WARNING' => 'orange',
        'NOTICE' => 'blue',
        'INFO' => 'tear-1',
        'DEBUG' => 'green',
    ];

    /**
     * LogViewer constructor.
     *
     * @param  string|null  $file
     */
    public function __construct(?string $file = null)
    {
        if ($file === null) {
            $file = $this->getLastModifiedLog();
        } else {
            $file = basename($file);
        }

        if (! $file) {
            $this->file = null;
            $this->filePath = null;

            return;
        }

        $this->file = $this->validateFile($file);
        $this->filePath = $this->resolveFilePath($this->file);
    }

    /**
     * Get file path by giving log file name.
     *
     * @return string|null
     */
    public function getFilePath()
    {
        return $this->filePath;
    }

    /**
     * Get size of log file.
     *
     * @return int
     */
    public function getFileSize()
    {
        if (! $this->filePath || ! is_file($this->filePath)) {
            return 0;
        }

        return filesize($this->filePath);
    }

    /**
     * Get log file list in storage.
     *
     * @param  int|null  $count
     *
     * @return array
     */
    public function getLogFiles(?int $count = null)
    {
        $logPath = $this->getLogPath();

        if (! is_dir($logPath)) {
            return [];
        }

        $prefix = (string) config('admin.log_viewer.log_file_prefix', 'laravel');
        $count = $count ?? (int) config('admin.log_viewer.max_files', 20);

        $files = glob($logPath.'/'.ltrim($prefix, '/').'*') ?: [];

        $files = array_combine($files, array_map('filemtime', $files));
        arsort($files);

        $files = array_map('basename', array_keys($files));

        if ($count <= 0) {
            return $files;
        }

        return array_slice($files, 0, $count);
    }

    /**
     * Get the last modified log file.
     *
     * @return string|null
     */
    public function getLastModifiedLog()
    {
        $logs = $this->getLogFiles(1);

        return $logs ? current($logs) : null;
    }

    /**
     * Get previous page url.
     *
     * @return bool|string
     */
    public function getPrevPageUrl()
    {
        if (! $this->filePath) {
            return false;
        }

        if (($this->pageOffset['end'] ?? 0) >= $this->getFileSize() - 1) {
            return false;
        }

        return admin_route('log-viewer.file', [
            'file' => $this->file, 'offset' => $this->pageOffset['end'],
        ]);
    }

    /**
     * Get Next page url.
     *
     * @return bool|string
     */
    public function getNextPageUrl()
    {
        if (! $this->filePath) {
            return false;
        }

        if (($this->pageOffset['start'] ?? 0) === 0) {
            return false;
        }

        return admin_route('log-viewer.file', [
            'file' => $this->file, 'offset' => -$this->pageOffset['start'],
        ]);
    }

    /**
     * Get file updated time.
     *
     * @return int|null
     */
    public function getFileUpdatedAt()
    {
        if (! $this->filePath || ! is_file($this->filePath)) {
            return null;
        }

        return filemtime($this->filePath);
    }

    /**
     * Fetch logs by giving offset.
     *
     * @param  int  $seek
     * @param  int  $lines
     * @param  int  $buffer
     *
     * @return array
     *
     * @see http://www.geekality.net/2011/05/28/php-tail-tackling-large-files/
     */
    public function fetch($seek = 0, $lines = 20, $buffer = 4096)
    {
        if (! $this->filePath || ! is_file($this->filePath)) {
            return [];
        }

        if ($this->getFileSize() === 0) {
            return [];
        }

        $f = fopen($this->filePath, 'rb');

        if ($seek) {
            fseek($f, abs($seek));
        } else {
            fseek($f, 0, SEEK_END);
        }

        if (fread($f, 1) != "\n") {
            $lines -= 1;
        }
        fseek($f, -1, SEEK_CUR);

        // 从前往后读,上一页
        // Start reading
        if ($seek > 0) {
            $output = '';

            $this->pageOffset['start'] = ftell($f);

            while (! feof($f) && $lines >= 0) {
                $output = $output.($chunk = fread($f, $buffer));
                $lines -= substr_count($chunk, "\n[20");
            }

            $this->pageOffset['end'] = ftell($f);

            while ($lines++ < 0) {
                $strpos = strrpos($output, "\n[20") + 1;
                $_ = mb_strlen($output, '8bit') - $strpos;
                $output = substr($output, 0, $strpos);
                $this->pageOffset['end'] -= $_;
            }

            // 从后往前读,下一页
        } else {
            $output = '';

            $this->pageOffset['end'] = ftell($f);

            while (ftell($f) > 0 && $lines >= 0) {
                $offset = min(ftell($f), $buffer);
                fseek($f, -$offset, SEEK_CUR);
                $output = ($chunk = fread($f, $offset)).$output;
                fseek($f, -mb_strlen($chunk, '8bit'), SEEK_CUR);
                $lines -= substr_count($chunk, "\n[20");
            }

            $this->pageOffset['start'] = ftell($f);

            while ($lines++ < 0) {
                $strpos = strpos($output, "\n[20") + 1;
                $output = substr($output, $strpos);
                $this->pageOffset['start'] += $strpos;
            }
        }

        fclose($f);

        return $this->parseLog($output);
    }

    /**
     * Get tail logs in log file.
     *
     * @param  int  $seek
     *
     * @return array
     */
    public function tail($seek)
    {
        if (! $this->filePath || ! is_file($this->filePath)) {
            return [0, []];
        }

        $maxBytes = (int) config('admin.log_viewer.max_tail_bytes', 1048576);
        $size = $this->getFileSize();

        // Open the file
        $f = fopen($this->filePath, 'rb');

        if (! $seek) {
            $start = max($size - $maxBytes, 0);
            fseek($f, $start, SEEK_SET);
        } else {
            fseek($f, abs($seek));
        }

        $output = '';

        while (! feof($f) && strlen($output) < $maxBytes) {
            $chunkSize = min(4096, $maxBytes - strlen($output));
            $output .= fread($f, $chunkSize);
        }

        $pos = ftell($f);

        fclose($f);

        $logs = [];

        foreach ($this->parseLog(trim($output)) as $log) {
            $logs[] = $this->renderTableRow($log);
        }

        return [$pos, $logs];
    }

    /**
     * Render table row.
     *
     * @param  array  $log
     *
     * @return string
     */
    protected function renderTableRow(array $log)
    {
        $color = self::$levelColors[$log['level']] ?? 'black';

        $index = uniqid('', true);

        $button = '';

        if (! empty($log['trace'])) {
            $button = "<a class=\"btn btn-primary btn-xs\" data-toggle=\"collapse\" data-target=\".trace-{$index}\"><i class=\"fa fa-info\"></i>&nbsp;&nbsp;Exception</a>";
        }

        $trace = '';

        if (! empty($log['trace'])) {
            $safeTrace = htmlspecialchars($log['trace'], ENT_QUOTES, 'UTF-8');
            $trace = "<tr class=\"collapse trace-{$index}\">\n    <td colspan=\"5\"><div style=\"white-space: pre-wrap;background: #333;color: #fff; padding: 10px;\">{$safeTrace}</div></td>\n</tr>";
        }

        $safeLevel = htmlspecialchars($log['level'], ENT_QUOTES, 'UTF-8');
        $safeEnv = htmlspecialchars($log['env'], ENT_QUOTES, 'UTF-8');
        $safeTime = htmlspecialchars($log['time'], ENT_QUOTES, 'UTF-8');
        $safeInfo = htmlspecialchars($log['info'], ENT_QUOTES, 'UTF-8');

        return <<<TPL
<tr style="background-color: rgb(255, 255, 213);">
    <td><span class="label bg-{$color}">{$safeLevel}</span></td>
    <td><strong>{$safeEnv}</strong></td>
    <td  style="width:150px;">{$safeTime}</td>
    <td><code>{$safeInfo}</code></td>
    <td>$button</td>
</tr>
$trace
TPL;
    }

    /**
     * Parse raw log text to array.
     *
     * @param  string  $raw
     *
     * @return array
     */
    protected function parseLog($raw)
    {
        $logs = preg_split('/\[(\d{4}(?:-\d{2}){2} \d{2}(?::\d{2}){2})\] (\w+)\.(\w+):((?:(?!{"exception").)*)?/',
            trim($raw), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        foreach ($logs as $index => $log) {
            if (preg_match('/^\d{4}/', $log)) {
                break;
            }

            unset($logs[$index]);
        }

        if (empty($logs)) {
            return [];
        }

        $parsed = [];

        foreach (array_chunk($logs, 5) as $log) {
            $parsed[] = [
                'time' => $log[0] ?? '',
                'env' => $log[1] ?? '',
                'level' => $log[2] ?? '',
                'info' => $log[3] ?? '',
                'trace' => trim($log[4] ?? ''),
            ];
        }

        unset($logs);

        rsort($parsed);

        return $parsed;
    }

    protected function validateFile(string $file)
    {
        if (! in_array($file, $this->getLogFiles(0), true)) {
            throw new RuntimeException('Invalid log file.');
        }

        return $file;
    }

    protected function resolveFilePath(string $file)
    {
        $path = $this->getLogPath().'/'.$file;

        if (! is_file($path)) {
            throw new RuntimeException('Log file not exists.');
        }

        return $path;
    }

    protected function getLogPath()
    {
        return rtrim((string) (config('admin.log_viewer.log_path') ?: storage_path('logs')), '/');
    }
}
