<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use DiamondsNetwork\MenuCardBundle\Renderer\DisplayWindow;
use DiamondsNetwork\MenuCardBundle\Renderer\MenuCardContentBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('menu_card_content', category: 'menu_card', template: 'content_element/menu_card_content')]
class MenuCardContentElementController extends AbstractContentElementController
{
    public function __construct(private readonly MenuCardContentBuilder $builder)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $result = $this->builder->build(
            (int) $model->menuCardType,
            $request->getLocale(),
            $model->size,
        );

        $template->set('cards', $result['cards']);

        $this->tagResponse($result['tags']);

        $response = $template->getResponse();

        $this->addSharedMaxAgeToResponse($response, $model);
        DisplayWindow::limitSharedMaxAge($response, $result['max_age']);

        return $response;
    }
}
