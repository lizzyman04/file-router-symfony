<?php

namespace FileRouter\Symfony\Tests\Functional;

use FileRouter\Symfony\FileRouterLoader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ControllerResolver;
use Symfony\Component\HttpKernel\EventListener\RouterListener;
use Symfony\Component\HttpKernel\HttpKernel;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

/**
 * Drives file-based routes through a real Symfony HttpKernel pipeline:
 * RouterListener matches, ControllerResolver resolves our RouteFileController,
 * the route file's handler runs, and a Response comes back.
 */
class KernelDispatchTest extends TestCase
{
    private function handle(Request $request): Response
    {
        $routes = (new FileRouterLoader())->load(__DIR__ . '/../fixtures/routes', 'file_router');

        $context = new RequestContext();
        $context->fromRequest($request);
        $matcher = new UrlMatcher($routes, $context);

        $requestStack = new RequestStack();
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new RouterListener($matcher, $requestStack, $context));

        $kernel = new HttpKernel($dispatcher, new ControllerResolver(), $requestStack, new ArgumentResolver());

        return $kernel->handle($request);
    }

    public function testRootRoute(): void
    {
        $response = $this->handle(Request::create('/'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['route' => 'index'], \json_decode($response->getContent(), true));
    }

    public function testStaticRoute(): void
    {
        $response = $this->handle(Request::create('/about'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['route' => 'about'], \json_decode($response->getContent(), true));
    }

    public function testDynamicParamRoute(): void
    {
        $response = $this->handle(Request::create('/users/42'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['id' => '42', 'method' => 'GET'],
            \json_decode($response->getContent(), true)
        );
    }

    public function testSecondaryMethodOnSameFile(): void
    {
        $response = $this->handle(Request::create('/users/42', 'PUT'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('PUT', \json_decode($response->getContent(), true)['method']);
    }

    public function testCatchAllRoute(): void
    {
        $response = $this->handle(Request::create('/files/2024/reports/q1.pdf'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['path' => '2024/reports/q1.pdf'],
            \json_decode($response->getContent(), true)
        );
    }
}
