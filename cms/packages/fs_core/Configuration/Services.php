<?php

declare(strict_types=1);

use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsCore\DependencyInjection\ApiRoutePass;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    $builder->registerAttributeForAutoconfiguration(
        ApiRoute::class,
        static function (ChildDefinition $definition, ApiRoute $route, \ReflectionMethod $method): void {
            $definition->addTag(ApiRoutePass::TAG, [
                'action' => $method->getName(),
                'path' => $route->path,
                'methods' => implode(',', $route->methods),
                'requirements' => json_encode($route->requirements, JSON_THROW_ON_ERROR),
                'rateLimit' => $route->rateLimit,
                'rateInterval' => $route->rateInterval,
                'maxAge' => $route->maxAge,
                'set' => $route->set,
            ]);
        }
    );
    $builder->addCompilerPass(new ApiRoutePass());
};
