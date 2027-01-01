<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Prototypes\Boundary;
use BlueFission\Prototypes\Signal;
use BlueFission\Prototypes\Statement;
use BlueFission\Semantics\Attributes\Predicate as PredicateTag;
use BlueFission\Semantics\Attributes\Prototype as PrototypeTag;
use BlueFission\Semantics\Classification;
use BlueFission\Semantics\Predicate;
use InvalidArgumentException;
use ReflectionClass;
use PHPUnit\Framework\TestCase;

final class SemanticAttributesTest extends TestCase
{
    public function testPrototypeClassificationsCanBeReadFromTraits(): void
    {
        $boundary = (new ReflectionClass(Boundary::class))
            ->getAttributes(PrototypeTag::class)[0]
            ->newInstance();
        $signal = (new ReflectionClass(Signal::class))
            ->getAttributes(PrototypeTag::class)[0]
            ->newInstance();

        $this->assertSame(Classification::BOUNDARY, $boundary->classification);
        $this->assertTrue($boundary->isCanonical());
        $this->assertSame(Classification::SIGNAL, $signal->classification);
        $this->assertTrue($signal->isCanonical());
    }

    public function testPrototypeClassificationsCanBeAppliedToMembers(): void
    {
        $reflection = new ReflectionClass(SemanticAttributeFixture::class);
        $classTags = $reflection->getAttributes(PrototypeTag::class);
        $this->assertCount(1, $classTags);
        $this->assertSame(Classification::NODE, $classTags[0]->newInstance()->classification);

        $property = $reflection->getProperty('boundary');
        $propertyTags = $property->getAttributes(PrototypeTag::class);
        $this->assertCount(2, $propertyTags);
        $this->assertSame(
            [Classification::BOUNDARY, Classification::SIGNAL],
            array_map(static fn ($tag) => $tag->newInstance()->classification, $propertyTags)
        );

        $methodTags = $reflection->getMethod('signal')->getAttributes(PrototypeTag::class);
        $this->assertCount(1, $methodTags);
        $this->assertSame(Classification::SIGNAL, $methodTags[0]->newInstance()->classification);
    }

    public function testPrototypeAttributeAllowsConsumerDefinedTaxonomyTerms(): void
    {
        $attribute = new PrototypeTag('custom.sensor');
        $this->assertSame('custom.sensor', $attribute->classification);
        $this->assertFalse($attribute->isCanonical());
    }

    public function testPredicateAttributeIdentifiesMethodAndPreservesSignatureForResolution(): void
    {
        $method = (new ReflectionClass(Statement::class))->getMethod('isComplete');
        $attributes = $method->getAttributes(PredicateTag::class);

        $this->assertCount(1, $attributes);
        $this->assertSame(Predicate::IS, $attributes[0]->newInstance()->predicate);
        $this->assertSame('bool', (string) $method->getReturnType());
        $this->assertSame([], $method->getParameters());
    }

    public function testPredicateAttributeRejectsUnknownVocabulary(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PredicateTag('observed');
    }

    public function testPredicateVocabularyUsesPresentTenseForms(): void
    {
        $this->assertContains(Predicate::OBSERVES, Predicate::all());
        $this->assertContains(Predicate::CAPTURES, Predicate::all());
        $this->assertNotContains('observed', Predicate::all());
        $this->assertNotContains('captured', Predicate::all());
    }
}

#[PrototypeTag(Classification::NODE)]
final class SemanticAttributeFixture
{
    #[PrototypeTag(Classification::BOUNDARY)]
    #[PrototypeTag(Classification::SIGNAL)]
    public mixed $boundary = null;

    #[PrototypeTag(Classification::SIGNAL)]
    public function signal(): mixed
    {
        return null;
    }
}
