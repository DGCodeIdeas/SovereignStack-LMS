<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Shared\ValueObject;

interface OrganisationIdInterface
{
    public function __toString(): string;

    public function value(): string;
}
