<?php

namespace FileRouter\Symfony\Tests\Unit;

use FileRouter\Symfony\FileRouterLoader;
use FileRouter\Symfony\RouteFileController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class FileRouterLoaderTest extends TestCase
{
    private function load(): RouteCollection
    {
        return (new FileRouterLoader())->load(__DIR__ . '/../fixtures/routes', 'file_router');
    }

    public function testLoadProducesARouteCollection(): void
    {
        $collection = $this->load();

        $this->assertInstanceOf(RouteCollection::class, $collection);
        $this->assertCount(4, $collection);
    }

    public function testSupportsOnlyFileRouterType(): void
    {
        $loader = new FileRouterLoader();

        $this->assertTrue($loader->supports('whatever', 'file_router'));
        $this->assertFalse($loader->supports('whatever', 'yaml'));
        $this->assertFalse($loader->supports('whatever', null));
    }

    public function testDynamicRouteHasControllerAndMethods(): void
    {
        $matcher = new UrlMatcher($this->load(), new RequestContext());

        $params = $matcher->match('/users/42');

        $this->assertSame(RouteFileController::class, $params['_controller']);
        $this->assertStringEndsWith('[id].php', $params['_file_router_file']);
        $this->assertSame('42', $params['id']);
    }

    public function testCatchAllResolvesToDotPlusRequirement(): void
    {
        $collection = $this->load();

        $catchAll = null;
        foreach ($collection as $route) {
            if (\str_contains($route->getPath(), '{path}')) {
                $catchAll = $route;
                break;
            }
        }

        $this->assertNotNull($catchAll);
        $this->assertSame('/files/{path}', $catchAll->getPath());
        $this->assertSame('.+', $catchAll->getRequirement('path'));

        // ...and it actually captures slashes.
        $matcher = new UrlMatcher($collection, new RequestContext());
        $this->assertSame('a/b/c.txt', $matcher->match('/files/a/b/c.txt')['path']);
    }

    public function testMultiMethodFileExposesAllMethods(): void
    {
        $matcher = new UrlMatcher($this->load(), new RequestContext('', 'PUT'));

        $params = $matcher->match('/users/42');
        $this->assertSame('42', $params['id']);
    }

    public function testUnknownPathThrowsResourceNotFound(): void
    {
        $matcher = new UrlMatcher($this->load(), new RequestContext());

        $this->expectException(ResourceNotFoundException::class);
        $matcher->match('/nope');
    }

    public function testWrongMethodThrowsMethodNotAllowed(): void
    {
        // users/[id].php declares GET, PUT — POST is not allowed.
        $matcher = new UrlMatcher($this->load(), new RequestContext('', 'POST'));

        $this->expectException(MethodNotAllowedException::class);
        $matcher->match('/users/42');
    }

    public function testCoexistsWithOtherRouteSources(): void
    {
        // Simulate YAML/attribute routes (also RouteCollections) merged with ours.
        $all = new RouteCollection();
        $all->add('native', new Route('/native'));
        $all->addCollection($this->load());

        $matcher = new UrlMatcher($all, new RequestContext());

        $this->assertSame('native', $matcher->match('/native')['_route']);
        $this->assertStringEndsWith('about.php', $matcher->match('/about')['_file_router_file']);
    }
}
