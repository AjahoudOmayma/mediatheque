<?php

namespace App\Tests;

use App\Entity\Site;

class SmokeTest extends DatabaseTestCase
{
    public function testDatabaseIsWritable(): void
    {
        $site = (new Site())->setName('Site de test');
        $this->em->persist($site);
        $this->em->flush();

        self::assertNotNull($site->getId());
    }

    public function testDatabaseIsEmptyBetweenTests(): void
    {
        $count = $this->em->getRepository(Site::class)->count([]);

        self::assertSame(0, $count);
    }
}