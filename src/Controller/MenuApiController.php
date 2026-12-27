<?php

namespace Hgabka\MenuBundle\Controller;

use Hgabka\MenuBundle\Menu\MenuNode;
use Hgabka\MenuBundle\Menu\MenuProvider;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Read-only JSON API of the edited menus (for headless frontends).
 *
 * Opt-in: import "@HgabkaMenuBundle/config/routing_api.yaml" with the prefix you want (e.g. /api/v1). The items are those
 * of the site: without the offline ones and the ones pointing to an offline or deleted page.
 */
#[AsController]
readonly class MenuApiController
{
    private const int CACHE_MAX_AGE = 300;

    public function __construct(
        private MenuProvider $provider,
        private MenuSynchronizer $menus,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Route('/menus', name: 'hgabka_menu_api_menus', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function menus(Request $request): JsonResponse
    {
        return $this->respond($request, [
            'menus' => array_map(strval(...), array_keys($this->menus->getMenus())),
            'locales' => $this->menus->getLocales(),
        ]);
    }

    /**
     * The tree of a menu: {name, locale, items: [{id, title, url, newWindow, children}]}. The url is the one of the
     * link on the Symfony site.
     *
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     */
    #[Route('/menus/{name}/{locale}', name: 'hgabka_menu_api_menu', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function menu(Request $request, string $name, string $locale): JsonResponse
    {
        if (!array_key_exists($name, $this->menus->getMenus()) || !in_array($locale, $this->menus->getLocales(), true)) {
            throw new NotFoundHttpException('No menu ' . $name . ' in ' . $locale);
        }
        $request->setLocale($locale);

        return $this->respond($request, [
            'name' => $name,
            'locale' => $locale,
            'items' => array_map($this->normalize(...), $this->provider->getItems($name, $locale)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(MenuNode $node): array
    {
        return [
            'id' => $node->id,
            'title' => $node->title,
            'url' => $node->url,
            'newWindow' => $node->newWindow,
            'children' => array_map($this->normalize(...), $node->children),
        ];
    }

    /**
     * Same for everybody and never part of a session: cacheable, validated by the ETag.
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException
     */
    private function respond(Request $request, array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(self::CACHE_MAX_AGE);
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
