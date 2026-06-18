<?php

namespace FileRouter\Symfony;

use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller that dispatches a file-based route.
 *
 * Wired as the `_controller` for every route the loader produces. It reads the
 * route file path and matched parameters from the request attributes, requires
 * the file (which returns a callable handler), and invokes it:
 *
 *     <?php
 *     // @methods GET, PUT
 *     return function (\Symfony\Component\HttpFoundation\Request $request, array $params) {
 *         return new JsonResponse(['id' => $params['id']]);
 *     };
 *
 * The handler may return a Response (passed through), or an array/string which
 * is normalized to a JSON/text Response.
 */
final class RouteFileController
{
    /** @var array<string,callable> */
    private array $handlers = [];

    public function __invoke(Request $request): Response
    {
        $file = $request->attributes->get('_file_router_file');

        if (!\is_string($file)) {
            throw new RuntimeException('No file-router route file bound to this request.');
        }

        $handler = $this->load($file);
        $result = $handler($request, $this->params($request));

        return $this->normalize($result);
    }

    /**
     * @return array<string,mixed>
     */
    private function params(Request $request): array
    {
        $params = [];
        foreach ($request->attributes->all() as $key => $value) {
            if (!\str_starts_with($key, '_')) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    private function load(string $file): callable
    {
        if (isset($this->handlers[$file])) {
            return $this->handlers[$file];
        }

        $handler = (static function (string $__file) {
            return require $__file;
        })($file);

        if (!\is_callable($handler)) {
            throw new RuntimeException("Route file [{$file}] must return a callable handler.");
        }

        return $this->handlers[$file] = $handler;
    }

    private function normalize(mixed $result): Response
    {
        return match (true) {
            $result instanceof Response => $result,
            \is_array($result) => new JsonResponse($result),
            \is_string($result) => new Response($result),
            $result === null => new Response(),
            default => throw new RuntimeException('Route handler must return a Response, array, string, or null.'),
        };
    }
}
