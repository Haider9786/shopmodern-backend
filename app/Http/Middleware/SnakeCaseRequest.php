<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SnakeCaseRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isJson()) {
            $converted = $this->convertKeys($request->json()->all());
            $request->getContent();
            $request->json()->replace($converted);
            $request->replace($converted);
        }

        return $next($request);
    }

    private function convertKeys($data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $result = [];

        foreach ($data as $key => $value) {
            $newKey = is_string($key) ? $this->toSnakeCase($key) : $key;
            $result[$newKey] = is_array($value) ? $this->convertKeys($value) : $value;
        }

        return $result;
    }

    private function toSnakeCase(string $key): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
    }
}