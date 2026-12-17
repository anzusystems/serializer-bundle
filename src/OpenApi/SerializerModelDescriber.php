<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\OpenApi;

use AnzuSystems\SerializerBundle\Exception\SerializerException;
use AnzuSystems\SerializerBundle\Handler\HandlerResolver;
use AnzuSystems\SerializerBundle\Helper\SerializerHelper;
use AnzuSystems\SerializerBundle\Metadata\Metadata;
use AnzuSystems\SerializerBundle\Metadata\MetadataRegistry;
use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\ModelDescriber\Annotations\SymfonyConstraintAnnotationReader;
use Nelmio\ApiDocBundle\ModelDescriber\ModelDescriberInterface;
use OpenApi\Annotations\Items;
use OpenApi\Annotations\Property;
use OpenApi\Annotations\Schema;
use ReflectionException;
use ReflectionMethod;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\ObjectType;
use Symfony\Component\TypeInfo\TypeIdentifier;
use const PHP_EOL;

final class SerializerModelDescriber implements ModelDescriberInterface
{
    public const string NESTED_CLASS = 'nested_object';

    private ?SymfonyConstraintAnnotationReader $symfonyConstraintAnnotationReader = null;

    public function __construct(
        private readonly MetadataRegistry $metadataRegistry,
        private readonly HandlerResolver $handlerResolver,
    ) {
    }

    public function supports(Model $model): bool
    {
        return false === empty($this->getMetadata($model));
    }

    /**
     * @throws SerializerException|ReflectionException
     */
    public function describe(Model $model, Schema $schema): void
    {
        $schema->type = TypeIdentifier::OBJECT->value;
        $schema->properties = [];
        foreach ($this->getMetadata($model) as $propertyName => $metadata) {
            $handler = $this->handlerResolver->getDescriptionHandler($propertyName, $metadata);
            $description = $handler->describe($propertyName, $metadata);

            // Describe nested object.
            if (isset($description[self::NESTED_CLASS])) {
                $nestedSchema = $this->describeNested($propertyName, $description);
                if ($nestedSchema) {
                    $schema->properties[] = $nestedSchema;

                    continue;
                }
            }
            $this->describeNestedItems($description);
            $property = new Property($description);
            $schema->properties[] = $property;
            $typeInfo = $model->getTypeInfo();

            // Describe symfony constraints and property docBlock description.
            if (is_string($metadata->property) && $typeInfo instanceof ObjectType && false === empty($typeInfo->getClassName())) {
                $propertyReflection = new ReflectionProperty($metadata->declaringClass ?? $typeInfo->getClassName(), $metadata->property);
                $this->updatePropertyFromConstraints($propertyReflection, $property, $schema);
                $this->addDocBlockDescription($propertyReflection, $property);
            }

            // Method docBlock description.
            if (is_string($metadata->setter) && $typeInfo instanceof ObjectType && false === empty($typeInfo->getClassName())) {
                $methodReflection = $metadata->getterIsMethod
                    ? new ReflectionMethod($typeInfo->getClassName(), $metadata->getter)
                    : new ReflectionProperty($metadata->declaringClass ?? $typeInfo->getClassName(), $metadata->getter)
                ;
                $this->addDocBlockDescription($methodReflection, $property);
            }
        }
    }

    /**
     * The reader adds a NotBlank or NotNull property to the required list of the schema only when the schema already
     * holds the property. A nested description sets its own schema on the shared reader, so it is set again each time.
     */
    private function updatePropertyFromConstraints(ReflectionProperty $reflection, Property $property, Schema $schema): void
    {
        $reader = $this->getSymfonyConstraintAnnotationReader();
        $reader->setSchema($schema);
        $reader->updateProperty($reflection, $property);
    }

    private function getSymfonyConstraintAnnotationReader(): SymfonyConstraintAnnotationReader
    {
        if (null === $this->symfonyConstraintAnnotationReader) {
            $this->symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        }

        return $this->symfonyConstraintAnnotationReader;
    }

    private function addDocBlockDescription(ReflectionProperty|ReflectionMethod $reflection, Property $property): void
    {
        $docComment = $reflection->getDocComment();
        if (false !== $docComment) {
            $docComment = explode(PHP_EOL, $docComment);

            $firstKey = array_key_first($docComment);
            $lastKey = array_key_last($docComment);
            if ($firstKey && $lastKey) {
                unset($docComment[$firstKey], $docComment[$lastKey]);
            }

            $description = '';
            foreach ($docComment as $line) {
                $line = trim(ltrim($line, '* '));
                if ($line) {
                    if (str_starts_with($line, '@')) {
                        continue;
                    }
                    $description .= $line;

                    continue;
                }

                break;
            }
            if ($description) {
                $property->description = $description;
            }
        }
    }

    /**
     * @throws ReflectionException|SerializerException
     */
    private function describeNested(string $property, array $description): ?Property
    {
        $className = $description[self::NESTED_CLASS];
        $nestedModel = new Model(Type::object($className));
        $nestedSchema = new Property([
            'property' => $property,
            'title' => SerializerHelper::getClassBaseName($className),
            'readOnly' => $description['readOnly'] ?? false,
            'writeOnly' => $description['writeOnly'] ?? false,
            'nullable' => $description['nullable'] ?? false,
        ]);
        if ($this->supports($nestedModel)) {
            $this->describe($nestedModel, $nestedSchema);

            return $nestedSchema;
        }

        return null;
    }

    /**
     * @throws ReflectionException|SerializerException
     */
    private function describeNestedItems(array &$description): void
    {
        if (isset($description['items'][self::NESTED_CLASS])) {
            $nestedItems = new Items(['title' => SerializerHelper::getClassBaseName($description['items'][self::NESTED_CLASS])]);
            $nestedItemsModel = new Model(Type::object($description['items'][self::NESTED_CLASS]));

            if ($this->supports($nestedItemsModel)) {
                $this->describe($nestedItemsModel, $nestedItems);
            }

            $description['items'] = $nestedItems;
        }
    }

    /**
     * @return array<string, Metadata>
     */
    private function getMetadata(Model $model): array
    {
        $typeInfo = $model->getTypeInfo();
        if (false === ($typeInfo instanceof ObjectType)) {
            return [];
        }
        $className = $typeInfo->getClassName();
        if (class_exists($className)) {
            try {
                return $this->metadataRegistry->get($className)
                    ->getAll();
            } catch (SerializerException) {
                return [];
            }
        }

        return [];
    }
}
