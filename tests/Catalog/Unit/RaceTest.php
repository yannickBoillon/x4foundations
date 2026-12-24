<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Unit;

use App\Catalog\Entity\Race;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RaceTest extends TestCase
{
    public function testCreateNormalizesCodeAndName(): void
    {
        $race = Race::create('  Argon_Federation ', '  Fédération d\'Argon ');

        self::assertSame('argon_federation', $race->getCode());
        self::assertSame('Fédération d\'Argon', $race->getName());
    }

    public function testRenameKeepsCode(): void
    {
        $race = Race::create('argon', 'Argon');

        $race->rename(' Argoniens ');

        self::assertSame('Argoniens', $race->getName());
        self::assertSame('argon', $race->getCode());
    }

    #[DataProvider('invalidCodes')]
    public function testCreateRejectsInvalidCode(string $code): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Race::create($code, 'Argon');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'vide' => [''];
        yield 'espace interne' => ['argon fed'];
        yield 'tiret' => ['argon-fed'];
        yield '"_" en tête' => ['_argon'];
        yield '65 caractères' => [str_repeat('a', 65)];
    }

    public function testRenameRejectsBlankName(): void
    {
        $race = Race::create('argon', 'Argon');

        $this->expectException(\InvalidArgumentException::class);

        $race->rename('   ');
    }
}
