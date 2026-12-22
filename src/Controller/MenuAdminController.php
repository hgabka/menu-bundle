<?php

namespace Hgabka\MenuBundle\Controller;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\MenuBundle\Admin\MenuItemAdmin;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Menu\MenuLinks;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use InvalidArgumentException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @extends CRUDController<Menu>
 */
class MenuAdminController extends CRUDController
{
    public function __construct(
        private readonly MenuSynchronizer $synchronizer,
        private readonly MenuLinks $links,
        #[Autowire(service: 'hg_menu.admin.menu_item')]
        private readonly MenuItemAdmin $itemAdmin,
    ) {
    }

    /**
     * There is no list of the menus: the way leads to the editor of the first one.
     *
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function listAction(Request $request): Response
    {
        $this->admin->checkAccess('list');
        $this->synchronizer->sync();

        foreach ($this->links->all($this->itemAdmin->getIdParameter()) as $link) {
            if (null !== $link['rootId']) {
                return $this->redirect($this->itemAdmin->generateUrl('list', $link['parameters']));
            }
        }

        // no menu is configured
        return $this->redirectToRoute('sonata_admin_dashboard');
    }
}
