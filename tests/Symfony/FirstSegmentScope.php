<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Tests\Symfony;

use Symfony\Component\HttpFoundation\Request;

final class FirstSegmentScope
{
    public function __invoke(Request $request): string
    {
        return explode('/', trim($request->getPathInfo(), '/'))[0];
    }
}
