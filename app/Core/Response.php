<?php
declare(strict_types=1);

namespace OviLink\Core;

final class Response
{
    public array $headers = [];
    /** @var array<int, array{0:string,1:string,2:array}> */
    public array $cookies = [];
    public ?string $file = null;

    public function __construct(public string $body = '', public int $status = 200, array $headers = [])
    {
        $this->headers = array_change_key_case($headers, CASE_LOWER) + ['content-type' => 'text/html; charset=utf-8'];
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $status, ['content-type' => 'application/json; charset=utf-8', 'cache-control' => 'no-store']);
    }

    public static function redirect(string $to, int $status = 303): self
    {
        // Only same-site relative redirects or absolute http(s) URLs built by us.
        return new self('', $status, ['location' => $to]);
    }

    public static function text(string $body, int $status = 200, string $type = 'text/plain; charset=utf-8'): self
    {
        return new self($body, $status, ['content-type' => $type]);
    }

    public static function download(string $body, string $filename, string $type): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'download';
        return new self($body, 200, [
            'content-type' => $type,
            'content-disposition' => 'attachment; filename="' . $safe . '"',
            'cache-control' => 'no-store',
        ]);
    }

    public function header(string $name, string $value): self
    {
        $this->headers[strtolower($name)] = $value;
        return $this;
    }

    public function cookie(string $name, string $value, array $opts = []): self
    {
        $this->cookies[] = [$name, $value, $opts];
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $k => $v) {
                header(ucwords($k, '-') . ': ' . str_replace(["\r", "\n"], '', $v));
            }
            foreach ($this->cookies as [$n, $v, $o]) {
                setcookie($n, $v, $o);
            }
        }
        if ($this->file !== null) {
            readfile($this->file);
            return;
        }
        echo $this->body;
    }
}
