<?php
declare(strict_types=1);

namespace App\Core;

use Illuminate\Http\Request as LaravelRequest;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $post;
    private array $files;
    private array $server;
    private array $cookies;
    private ?array $json = null;
    private ?LaravelRequest $laravelRequest = null;

    public function __construct(?LaravelRequest $lReq = null)
    {
        if ($lReq !== null) {
            $this->laravelRequest = $lReq;
            $this->server = $lReq->server();
            $this->query = $lReq->query();
            $this->post = $lReq->post();
            $this->cookies = $lReq->cookie();
            if (empty($_FILES) && !empty($lReq->allFiles())) {
                foreach ($lReq->allFiles() as $key => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $_FILES[$key] = [
                            'name' => $file->getClientOriginalName(),
                            'type' => $file->getClientMimeType(),
                            'tmp_name' => $file->getPathname(),
                            'error' => $file->getError(),
                            'size' => $file->getSize(),
                        ];
                    }
                }
            }
            $this->files = $_FILES;
            $this->method = strtoupper($lReq->method());
            $this->path = '/' . trim($lReq->path(), '/');
            if ($this->path === '') {
                $this->path = '/';
            }
        } else {
            $this->server = $_SERVER;
            $this->query = $_GET;
            $this->post = $_POST;
            $this->cookies = $_COOKIE;
            $this->files = $_FILES;
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $this->method = ($method === 'HEAD') ? 'GET' : $method;

            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            $pos = strpos($uri, '?');
            if ($pos !== false) {
                $uri = substr($uri, 0, $pos);
            }
            $this->path = '/' . trim($uri, '/');
            if ($this->path === '') {
                $this->path = '/';
            }
        }
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->laravelRequest) {
            return $this->laravelRequest->input($key, $default);
        }
        return $this->query[$key] ?? $this->post[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->get($key, $default);
    }

    public function all(): array
    {
        if ($this->laravelRequest) {
            return $this->laravelRequest->all();
        }
        return array_merge($this->query, $this->post, $this->json() ?? []);
    }

    public function json(): ?array
    {
        if ($this->laravelRequest) {
            return $this->laravelRequest->json()->all();
        }
        if ($this->json === null) {
            $raw = file_get_contents('php://input');
            $this->json = json_decode($raw, true) ?? [];
        }
        return $this->json;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function isAjax(): bool
    {
        if ($this->laravelRequest) {
            return $this->laravelRequest->ajax();
        }
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
    }
}
