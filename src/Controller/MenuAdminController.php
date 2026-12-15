<?php

namespace Hgabka\MenuBundle\Controller;

use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @extends CRUDController<Menu>
 */
class MenuAdminController extends CRUDController
{
    public function __construct(private readonly MenuSynchronizer $synchronizer)
    {
    }

    public function listAction(Request $request): Response
    {
        // the menus the configuration (or a new locale) added are created when the editors open the list
        $this->synchronizer->sync();

        return parent::listAction($request);
    }
}
