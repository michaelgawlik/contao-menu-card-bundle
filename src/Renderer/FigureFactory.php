<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Contao\CoreBundle\Image\Studio\Figure;
use Contao\CoreBundle\Image\Studio\Studio;

/**
 * Builds a Contao figure from a file UUID (binary) and an image size setting.
 */
class FigureFactory
{
    public function __construct(private readonly Studio $studio)
    {
    }

    public function create(mixed $uuid, mixed $imageSize): Figure|null
    {
        if (!$uuid) {
            return null;
        }

        return $this->studio
            ->createFigureBuilder()
            ->fromUuid($uuid)
            ->setSize($imageSize)
            ->buildIfResourceExists()
        ;
    }
}
