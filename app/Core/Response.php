<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function json(mixed $data, int $status = 200, array $headers = []): never
    {
        http_response_code($status);
        foreach ($headers as $key => $value) {
            header($key . ': ' . $value);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        if (!headers_sent()) {
            header('Location: ' . url($path), true, $status);
        }
        if (defined('TESTING_MODE') && TESTING_MODE) {
            throw new \RuntimeException('REDIRECT:' . $path);
        }
        exit;
    }

    public static function back(string $fallback = '/'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && str_starts_with($referer, app_url())) {
            if (!headers_sent()) {
                header('Location: ' . $referer, true, 302);
            }
            if (defined('TESTING_MODE') && TESTING_MODE) {
                throw new \RuntimeException('REDIRECT:' . $referer);
            }
            exit;
        }

        self::redirect($fallback);
    }

    public static function abort(int $code, string $message = ''): never
    {
        http_response_code($code);

        if ($code === 404) {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>404</title></head><body style="font-family:sans-serif;text-align:center;padding-top:4rem;"><h1>404</h1><p>' . e($message ?: 'Page not found') . '</p><p><a href="' . e(url('/')) . '">Go home</a></p></body></html>';
            exit;
        }

        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . $code . '</title></head><body style="font-family:sans-serif;text-align:center;padding-top:4rem;"><h1>' . $code . '</h1><p>' . e($message ?: 'Something went wrong') . '</p></body></html>';
        exit;
    }

    /**
     * Stream a file download. $callback writes the file body to php://output.
     */
    public static function download(string $filename, callable $callback, array $headers = []): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        foreach ($headers as $key => $value) {
            header($key . ': ' . $value);
        }
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $callback();

        exit;
    }

    /** Stream CSV rows to the browser as a download. */
    public static function csv(string $filename, array $rows, ?array $header = null): never
    {
        self::download($filename, static function () use ($rows, $header): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads it correctly

            if ($header !== null) {
                fputcsv($handle, $header, ',', '"', "\\");
            }

            foreach ($rows as $row) {
                fputcsv($handle, array_values($row), ',', '"', "\\");
            }

            fclose($handle);
        }, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
