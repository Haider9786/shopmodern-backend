<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CamelCaseResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $converted = $this->convertKeys($data);
            $response->setData($converted);
        }

        return $response;
    }

    private function convertKeys($data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $result = [];

        foreach ($data as $key => $value) {
            $newKey = is_string($key) ? $this->toCamelCase($key) : $key;
            $result[$newKey] = is_array($value) ? $this->convertKeys($value) : $value;
        }

        return $result;
    }

    private function toCamelCase(string $key): string
    {
        return lcfirst(str_replace('_', '', ucwords($key, '_')));
    }
}