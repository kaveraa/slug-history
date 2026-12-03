<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Symfony;

use Kaveraa\SlugHistory\Doctrine\DbalStore;
use Kaveraa\SlugHistory\Doctrine\SchemaInstaller;
use Kaveraa\SlugHistory\Doctrine\SlugHistoryListener;
use Kaveraa\SlugHistory\Doctrine\SlugSettings;
use Kaveraa\SlugHistory\SlugHistory;
use Kaveraa\SlugHistory\Store;
use Kaveraa\SlugHistory\Symfony\Command\CheckCommand;
use Kaveraa\SlugHistory\Symfony\Command\HistoryCommand;
use Kaveraa\SlugHistory\Symfony\Command\ImportCommand;
use Kaveraa\SlugHistory\Symfony\Command\InstallCommand;
use Kaveraa\SlugHistory\Symfony\Command\PurgeCommand;
use Kaveraa\SlugHistory\SystemClock;
use Psr\Clock\ClockInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\closure;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Symfony bundle: the table of past addresses, the Doctrine rename listener,
 * the automatic redirection and the three console commands.
 *
 * Enable it in config/bundles.php:
 *
 *     Kaveraa\SlugHistory\Symfony\SlugHistoryBundle::class => ['all' => true],
 *
 * Configuration (config/packages/slug_history.yaml):
 *
 *     slug_history:
 *         table: past_slugs
 *         status: 301          # 308 to keep the HTTP method
 *         auto_redirect: true  # adds the redirect listener by itself
 *         keep_for_days: ~     # null = forever
 *         scope: ''
 *         scope_resolver: ~    # id of an invokable service: fn (Request): string
 */
final class SlugHistoryBundle extends AbstractBundle
{
    protected string $extensionAlias = 'slug_history';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new ClockAliasPass());
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('table')
                    ->info('La table qui garde les anciennes adresses.')
                    ->cannotBeEmpty()
                    ->defaultValue('past_slugs')
                ->end()
                ->integerNode('status')
                    ->info('Le code de la redirection. 301 : déménagement définitif. 308 : idem, en gardant la méthode HTTP.')
                    ->defaultValue(301)
                    ->validate()
                        ->ifNotInArray([301, 302, 307, 308])
                        ->thenInvalid('Le code de redirection doit être 301, 302, 307 ou 308, pas %s.')
                    ->end()
                ->end()
                ->booleanNode('auto_redirect')
                    ->info('Rattraper les 404 tout seul. Mettez false pour rediriger vous-même.')
                    ->defaultTrue()
                ->end()
                ->integerNode('keep_for_days')
                    ->info('Durée de conservation en jours, pour slugs:purge. Null : pour toujours.')
                    ->min(1)
                    ->defaultNull()
                ->end()
                ->scalarNode('scope')
                    ->info('La portée par défaut : la langue, la rubrique parente, ce qui rend l\'adresse unique.')
                    ->defaultValue('')
                ->end()
                ->scalarNode('scope_resolver')
                    ->info('Un service invocable qui reçoit la requête et rend la portée, pour un site multilingue. Remplace scope à la redirection.')
                    ->defaultNull()
                ->end()
            ->end();
    }

    /**
     * @param array{
     *     table: string,
     *     status: int,
     *     auto_redirect: bool,
     *     keep_for_days: int|null,
     *     scope: string,
     *     scope_resolver: string|null,
     * } $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('slug_history.table', $config['table'])
            ->set('slug_history.status', $config['status'])
            ->set('slug_history.scope', $config['scope'])
            ->set('slug_history.keep_for_days', $config['keep_for_days']);

        $services = $container->services();

        // The Psr\Clock\ClockInterface alias is set only if the application does
        // not already have one (see ClockAliasPass).
        $services->set('slug_history.clock', SystemClock::class);

        if (!self::hasDoctrine($builder)) {
            // Without DoctrineBundle there is no connection: nothing to wire.
            return;
        }

        $services->set(DbalStore::class)
            ->args([service('doctrine.dbal.default_connection'), $config['table']]);

        $services->alias(Store::class, DbalStore::class);

        $services->set(SchemaInstaller::class)
            ->args([service('doctrine.dbal.default_connection'), $config['table']]);

        $services->set(SlugSettings::class);

        $services->set(SlugHistory::class)
            ->args([service(Store::class), service(ClockInterface::class)]);

        $services->set(SlugHistoryListener::class)
            ->args([service(SlugHistory::class), service(SlugSettings::class)])
            ->tag('doctrine.event_listener', ['event' => 'postPersist'])
            ->tag('doctrine.event_listener', ['event' => 'postUpdate'])
            ->tag('doctrine.event_listener', ['event' => 'preRemove'])
            ->tag('doctrine.event_listener', ['event' => 'postRemove']);

        $services->set(InstallCommand::class)
            ->args([service(SchemaInstaller::class)])
            ->tag('console.command');

        $services->set(PurgeCommand::class)
            ->args([service(SlugHistory::class), $config['keep_for_days']])
            ->tag('console.command');

        $services->set(HistoryCommand::class)
            ->args([service(SlugHistory::class)])
            ->tag('console.command');

        $services->set(ImportCommand::class)
            ->args([service(SlugHistory::class)])
            ->tag('console.command');

        $services->set(CheckCommand::class)
            ->args([service(SlugHistory::class)])
            ->tag('console.command');

        if (!$config['auto_redirect']) {
            return;
        }

        $services->set(RedirectListener::class)
            ->args([
                service(SlugHistory::class),
                $config['status'],
                $config['scope_resolver'] === null ? $config['scope'] : closure(service($config['scope_resolver'])),
                service('event_dispatcher'),
            ])
            ->tag('kernel.event_listener', ['event' => 'kernel.exception']);
    }

    /**
     * Is DoctrineBundle installed? While the extensions are loading, the
     * container we get does not know the other extensions: we look at the list
     * of bundles of the kernel.
     */
    private static function hasDoctrine(ContainerBuilder $builder): bool
    {
        if (!$builder->hasParameter('kernel.bundles')) {
            return false;
        }

        /** @var array<string, string> $bundles */
        $bundles = (array) $builder->getParameter('kernel.bundles');

        return isset($bundles['DoctrineBundle']);
    }
}
