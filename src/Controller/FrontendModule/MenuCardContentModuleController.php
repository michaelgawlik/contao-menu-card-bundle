<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use DiamondsNetwork\MenuCardBundle\Renderer\DisplayWindow;
use DiamondsNetwork\MenuCardBundle\Renderer\MenuCardContentBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsFrontendModule('menu_card_content', category: 'menu_card', template: 'frontend_module/menu_card_content')]
class MenuCardContentModuleController extends AbstractFrontendModuleController
{
    public function __construct(private readonly MenuCardContentBuilder $builder)
    {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $source = MenuCardContentBuilder::SOURCE_CARD === $model->menuCardSource ? MenuCardContentBuilder::SOURCE_CARD : MenuCardContentBuilder::SOURCE_TYPE;

        $result = $this->builder->build(
            $source,
            (int) (MenuCardContentBuilder::SOURCE_CARD === $source ? $model->menuCard : $model->menuCardType),
            $request->getLocale(),
            $model->imgSize,
        );

        $template->set('cards', $result['cards']);

        $this->tagResponse($result['tags']);

        $response = $template->getResponse();

        DisplayWindow::limitSharedMaxAge($response, $result['max_age']);

        return $response;
    }
}
