<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use DiamondsNetwork\MenuCardBundle\Dca\CardCacheTags;
use DiamondsNetwork\MenuCardBundle\Renderer\DisplayWindow;
use DiamondsNetwork\MenuCardBundle\Renderer\MenuCardListBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsFrontendModule('menu_card_list', category: 'menu_card', template: 'frontend_module/menu_card_list')]
class MenuCardListModuleController extends AbstractFrontendModuleController
{
    public function __construct(private readonly MenuCardListBuilder $builder)
    {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $result = $this->builder->build(
            (int) $model->menuCardType,
            $request->getLocale(),
            $model->imgSize,
        );

        $template->set('cards', $result['cards']);

        $this->tagResponse([CardCacheTags::TABLE_TAG, ...array_map(static fn (array $card): string => 'contao.db.tl_menu_card.'.$card['id'], $result['cards'])]);

        $response = $template->getResponse();

        DisplayWindow::limitSharedMaxAge($response, $result['max_age']);

        return $response;
    }
}
