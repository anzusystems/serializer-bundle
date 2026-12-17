<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\Tests\Dto;

use AnzuSystems\SerializerBundle\Attributes\Serialize;
use AnzuSystems\SerializerBundle\Tests\TestApp\Model\ExampleBackedEnum;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

final class QueryParamsDto
{
    #[Serialize]
    #[Assert\NotBlank]
    public string $search = '';

    #[Serialize]
    public int $limit = 10;

    #[Serialize]
    public ExampleBackedEnum $status = ExampleBackedEnum::First;

    #[Serialize]
    public ?DateTimeImmutable $from = null;
}
