<?php

namespace Hgabka\MenuBundle\Tests\Controller;

use Hgabka\MenuBundle\Controller\MenuApiController;
use Hgabka\MenuBundle\Menu\MenuNode;
use Hgabka\MenuBundle\Menu\MenuProvider;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @coversNothing
 */
class MenuApiControllerTest extends TestCase
{
    public function testTheTreeOfAMenu(): void
    {
        $data = json_decode((string) $this->controller()->menu(Request::create('/'), 'main', 'hu')->getContent(), true);

        $this->assertSame('About', $data['items'][0]['title']);
        $this->assertSame('/team', $data['items'][0]['children'][0]['url']);
        $this->assertArrayNotHasKey('active', $data['items'][0], 'the request of the API is not a page of the site');
    }

    public function testAnUnknownMenuIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller()->menu(Request::create('/'), 'nope', 'hu');
    }

    private function controller(): MenuApiController
    {
        $provider = $this->createStub(MenuProvider::class);
        $provider->method('getItems')->willReturn([new MenuNode(1, 'About', '/about', false, false, false, [new MenuNode(2, 'Team', '/team', true, false, false, [], 2)], 1)]);
        $synchronizer = $this->createStub(MenuSynchronizer::class);
        $synchronizer->method('getMenus')->willReturn(['main' => 'Main']);
        $synchronizer->method('getLocales')->willReturn(['hu']);

        return new MenuApiController($provider, $synchronizer);
    }
}
