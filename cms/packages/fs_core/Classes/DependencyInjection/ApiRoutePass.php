<?php

declare(strict_types=1);

namespace Falkensund\FsCore\DependencyInjection;

use Falkensund\FsCore\Api\ApiRouteRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects all #[ApiRoute] methods at container build time, so no reflection happens at runtime.
 */
final class ApiRoutePass implements CompilerPassInterface
{
    public const TAG = 'fs_core.api_route';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ApiRouteRegistry::class)) {
            return;
        }
        $routes = [];
        $references = [];
        foreach ($container->findTaggedServiceIds(self::TAG) as $serviceId => $tags) {
            $references[$serviceId] = new Reference($serviceId);
            foreach ($tags as $tag) {
                $routes[] = [
                    'service' => $serviceId,
                    'action' => $tag['action'],
                    'path' => $tag['path'],
                    'methods' => explode(',', $tag['methods']),
                    'requirements' => json_decode($tag['requirements'], true, 8, JSON_THROW_ON_ERROR),
                    'rateLimit' => (int)$tag['rateLimit'],
                    'rateInterval' => $tag['rateInterval'],
                    'maxAge' => (int)$tag['maxAge'],
                    'set' => $tag['set'],
                ];
            }
        }
        $container->getDefinition(ApiRouteRegistry::class)
            ->setArgument('$routes', $routes)
            ->setArgument('$controllers', ServiceLocatorTagPass::register($container, $references));
    }
}
