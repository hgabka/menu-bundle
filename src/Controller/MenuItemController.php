<?php

namespace Hgabka\MenuBundle\Controller;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Hgabka\UtilsBundle\Controller\NestedTreeCRUDController;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use InvalidArgumentException;
use Sonata\AdminBundle\Exception\ModelManagerThrowable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class MenuItemController extends NestedTreeCRUDController
{
    public function __construct(
        ManagerRegistry $doctrine,
        #[Autowire(service: 'hg_menu.admin.menu')]
        private readonly MenuAdmin $menuAdmin,
        private readonly MenuRepository $menuRepository,
        private readonly MenuSynchronizer $synchronizer,
    ) {
        parent::__construct($doctrine);
    }

    /**
     * @throws InvalidArgumentException
     * @throws AccessDeniedException
     * @throws BadRequestException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     * @throws Exception
     * @throws ModelManagerThrowable
     */
    public function listAction(Request $request): Response
    {
        // the editor opens the tree of a menu
        if (empty(RequestHelper::get($request, $this->admin->getIdParameter()))) {
            $this->admin->checkAccess('list');

            return new RedirectResponse($this->getMenuUrl($request));
        }

        return parent::listAction($request);
    }

    /**
     * The sidebar and the dashboard ask for a menu which is not created yet by its name and locale; without them
     * the menu admin leads to the first menu.
     *
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    private function getMenuUrl(Request $request): string
    {
        $name = $request->query->getString('menu');
        $locale = $request->query->getString('locale');

        if ('' !== $name && '' !== $locale) {
            $this->synchronizer->sync();
            $rootId = $this->menuRepository->findOneByNameAndLocale($name, $locale)?->getRoot()?->getId();

            if (null !== $rootId) {
                return $this->admin->generateUrl('list', [$this->admin->getIdParameter() => $rootId]);
            }
        }

        return $this->menuAdmin->generateUrl('list');
    }
}
