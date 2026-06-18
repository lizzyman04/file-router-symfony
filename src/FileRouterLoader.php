<?php

namespace FileRouter\Symfony;

use FileRouter\Extractor\CommentMethodExtractor;
use FileRouter\FileRouter;
use FileRouter\MethodExtractor;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Symfony route loader that turns a directory of route files into a RouteCollection.
 *
 * Register it as a custom loader and reference it from your routing config:
 *
 *     # config/routes.yaml
 *     file_router:
 *         resource: '%kernel.project_dir%/routes/pages'
 *         type: file_router
 *
 * The produced RouteCollection plugs straight into Symfony's routing — it is
 * cached by Symfony's router like any other route source, and coexists with
 * attribute/annotation and YAML routes. A DirectoryResource is attached so the
 * cache is invalidated when route files change.
 */
final class FileRouterLoader extends Loader
{
    private ?string $routesPath;
    private MethodExtractor $methodExtractor;
    private ?string $cacheDir;

    /**
     * @param array{methodExtractor?:MethodExtractor,cacheDir?:?string} $options
     */
    public function __construct(?string $routesPath = null, array $options = [], ?string $env = null)
    {
        parent::__construct($env);
        $this->routesPath = $routesPath;
        $this->methodExtractor = $options['methodExtractor'] ?? new CommentMethodExtractor();
        $this->cacheDir = $options['cacheDir'] ?? null;
    }

    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $dir = \is_string($resource) && \is_dir($resource) ? $resource : (string) $this->routesPath;

        $collection = new RouteCollection();

        if ($dir === '' || !\is_dir($dir)) {
            return $collection;
        }

        $fileRouter = new FileRouter($dir, [
            'methodExtractor' => $this->methodExtractor,
            // Default off: let Symfony's router cache the compiled collection
            // (the DirectoryResource below handles invalidation) to avoid double caching.
            'cacheDir' => $this->cacheDir,
        ]);

        foreach ($fileRouter->routeTable() as $route) {
            [$path, $requirements] = PatternTranslator::translate($route['pattern']);

            $symfonyRoute = new Route(
                path: $path,
                defaults: [
                    '_controller' => RouteFileController::class,
                    '_file_router_file' => $route['file'],
                ],
                requirements: $requirements,
                methods: $route['methods'],
            );

            $collection->add($this->routeName($route), $symfonyRoute);
        }

        $collection->addResource(new DirectoryResource($dir, '/\.php$/'));

        return $collection;
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return $type === 'file_router';
    }

    /**
     * @param array{methods:string[],pattern:string,file:string} $route
     */
    private function routeName(array $route): string
    {
        return 'file_router_' . \md5($route['pattern'] . '|' . $route['file']);
    }
}
