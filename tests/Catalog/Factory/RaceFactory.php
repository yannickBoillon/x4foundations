<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Factory;

use App\Catalog\Entity\Race;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Races de test, créées par le constructeur nommé Race::create().
 *
 *     RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
 *
 * @extends PersistentObjectFactory<Race>
 */
final class RaceFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Race::class;
    }

    /**
     * @return array{code: string, name: string}
     */
    protected function defaults(): array
    {
        $word = self::faker()->unique()->lexify('race_??????');

        return [
            'code' => $word,
            'name' => ucfirst(str_replace('_', ' ', $word)),
        ];
    }

    protected function initialize(): static
    {
        return $this->instantiateWith(static function (array $attributes): Race {
            \assert(\is_string($attributes['code']) && \is_string($attributes['name']));

            return Race::create($attributes['code'], $attributes['name']);
        });
    }
}
