<?php

namespace Hgabka\MenuBundle\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\UtilsBundle\Controller\NestedTreeCRUDController;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MenuItemController extends NestedTreeCRUDController
{
    public function __construct(
        ManagerRegistry $doctrine,
        #[Autowire(service: 'hg_menu.admin.menu')]
        private readonly MenuAdmin $menuAdmin,
    ) {
        parent::__construct($doctrine);
    }

    public function listAction(Request $request): Response
    {
        // the editor opens the tree of a menu: without one the way leads through the menu list
        if (empty(RequestHelper::get($request, $this->admin->getIdParameter()))) {
            return new RedirectResponse($this->menuAdmin->generateUrl('list'));
        }

        return parent::listAction($request);
    }
}
