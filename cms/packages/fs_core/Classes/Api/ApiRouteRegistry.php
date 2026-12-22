<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Api;

use Psr\Container\ContainerInterface;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * @phpstan-type RouteDefinition array{service: string, action: string, path: string, methods: list<string>, requirements: array<string, string>, rateLimit: int, rateInterval: string, maxAge: int, set: string}
 */
final class ApiRouteRegistry
{
    private ?RouteCollection $collection = null;

    /**
     * @param list<RouteDefinition> $routes
     */
    public function __construct(
        private readonly array $routes = [],
        private readonly ?ContainerInterface $controllers = null,
    ) {}

    /**
     * @return array{definition: RouteDefinition, attributes: array<string, string>, id: string}
     */
    public function match(string $method, string $path): array
    {
        $context = new RequestContext(method: $method === 'HEAD' ? 'GET' : $method);
        try {
            $match = (new UrlMatcher($this->collection(), $context))->match('/' . ltrim($path, '/'));
        } catch (ResourceNotFoundException) {
            throw ApiProblem::notFound('Unknown API endpoint.');
        } catch (MethodNotAllowedException $exception) {
            throw new ApiProblem(405, 'method-not-allowed', headers: ['Allow' => implode(', ', $exception->getAllowedMethods())]);
        }
        $id = (string)$match['_route'];
        $attributes = array_filter($match, static fn(string $key): bool => !str_starts_with($key, '_'), ARRAY_FILTER_USE_KEY);
        return ['definition' => $this->routes[(int)$id], 'attributes' => array_map(strval(...), $attributes), 'id' => $id];
    }

    /**
     * @param RouteDefinition $definition
     */
    public function call(array $definition, ApiRequest $request): mixed
    {
        if ($this->controllers === null) {
            throw new \LogicException('API route registry has not been compiled.', 1766391001);
        }
        return $this->controllers->get($definition['service'])->{$definition['action']}($request);
    }

    private function collection(): RouteCollection
    {
        if ($this->collection === null) {
            $this->collection = new RouteCollection();
            foreach ($this->routes as $index => $route) {
                $this->collection->add(
                    (string)$index,
                    new Route($route['path'], requirements: $route['requirements'], methods: $route['methods'])
                );
            }
        }
        return $this->collection;
    }
}
