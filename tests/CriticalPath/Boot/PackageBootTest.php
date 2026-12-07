<?php

namespace Tests\CriticalPath\Boot;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\CriticalPath\TestCase;

/**
 * Critical path test: Package Boot Integrity
 *
 * Audit H-19: these five tests used to assert true. Each now proves that the
 * package's service provider was registered and booted by the application,
 * that its named routes are in the route table, and that its main service
 * resolves from the container.
 */
#[Group('critical')]
#[Group('boot')]
class PackageBootTest extends TestCase
{
    private function assertPackageBoots(string $provider, array $routes, array $services): void
    {
        $this->assertNotNull($this->app->getProvider($provider), "$provider is not registered");
        $this->assertTrue($this->app->isBooted(), 'the application did not boot');

        foreach ($routes as $name) {
            $this->assertTrue(Route::has($name), "route $name is not registered");
        }

        foreach ($services as $class) {
            $this->assertInstanceOf($class, $this->app->make($class), "$class does not resolve");
        }
    }

    #[Test]
    public function core_package_can_be_bootstrapped(): void
    {
        $this->assertPackageBoots(
            \AhgCore\Providers\AhgCoreServiceProvider::class,
            ['stories.index', 'fixity.index'],
            [\AhgCore\Services\AclService::class, \AhgCore\Services\SsrfGuard::class],
        );
        // Registered as a singleton by the core provider.
        $this->assertSame(app(\AhgCore\Services\SsrfGuard::class), app(\AhgCore\Services\SsrfGuard::class));
    }

    #[Test]
    public function actor_manage_package_can_be_bootstrapped(): void
    {
        $this->assertPackageBoots(
            \AhgActorManage\Providers\AhgActorManageServiceProvider::class,
            ['actor.browse', 'actor.show'],
            [\AhgActorManage\Services\ActorService::class],
        );
    }

    #[Test]
    public function information_object_manage_package_can_be_bootstrapped(): void
    {
        $this->assertPackageBoots(
            \AhgInformationObjectManage\Providers\AhgInformationObjectManageServiceProvider::class,
            ['informationobject.browse'],
            [\AhgInformationObjectManage\Services\InformationObjectService::class],
        );
    }

    #[Test]
    public function term_taxonomy_package_can_be_bootstrapped(): void
    {
        $this->assertPackageBoots(
            \AhgTermTaxonomy\Providers\AhgTermTaxonomyServiceProvider::class,
            ['taxonomy.index', 'taxonomy.browse'],
            [\AhgTermTaxonomy\Services\TermService::class],
        );
    }

    #[Test]
    public function user_manage_package_can_be_bootstrapped(): void
    {
        $this->assertPackageBoots(
            \AhgUserManage\Providers\AhgUserManageServiceProvider::class,
            ['user.browse', 'user.show'],
            [\AhgUserManage\Services\UserService::class],
        );
    }
}
