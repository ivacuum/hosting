<?php

namespace Tests\Feature;

use App\Action\GetNumberLocalesAction;
use App\Domain\Breadcrumb;
use App\Services\Breadcrumbs;
use Tests\TestCase;

class BreadcrumbsTest extends TestCase
{
    public function testEmpty(): void
    {
        $this->get('en/about')
            ->assertOk()
            ->assertBreadcrumbs([]);
    }

    public function testNestedStaticRouteMetadataEn(): void
    {
        $this->mock(GetNumberLocalesAction::class)
            ->expects('execute')
            ->andReturn(['en']);

        $this->get('en/trainers/numbers/synopsis')
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('Trainers', '/en/trainers'),
                new Breadcrumb('Numbers', '/en/trainers/numbers'),
                new Breadcrumb('Synopsis'),
            ]);
    }

    public function testPushRejectsRelativeHref(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Breadcrumbs()->push('Docs', 'docs');
    }

    public function testStaticMetadataWithControllerPushEn(): void
    {
        $this->get('en/korean/psy/champion')
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('Korean language', '/en/korean'),
                new Breadcrumb('Кириллизация песен PSY', '/en/korean/psy'),
                new Breadcrumb('Champion'),
            ]);
    }
}
