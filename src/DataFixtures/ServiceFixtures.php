<?php

namespace App\DataFixtures;

use App\Entity\Service;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ServiceFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $services = [
            [
                'nom' => 'Consultation générale',
                'description' => 'Examen de routine des yeux',
                'duree' => 30,
                'prix' => 80.00
            ],
            [
                'nom' => 'Examen de la vue',
                'description' => 'Test d\'acuité visuelle complet',
                'duree' => 45,
                'prix' => 120.00
            ],
            [
                'nom' => 'Suivi post-opératoire',
                'description' => 'Contrôle après intervention chirurgicale',
                'duree' => 30,
                'prix' => 60.00
            ],
            [
                'nom' => 'Diagnostic spécialisé',
                'description' => 'Examen approfondi pour pathologies',
                'duree' => 60,
                'prix' => 180.00
            ],
            [
                'nom' => 'Contrôle annuel',
                'description' => 'Bilan de santé oculaire annuel',
                'duree' => 40,
                'prix' => 100.00
            ],
        ];

        foreach ($services as $data) {
            $service = new Service();
            $service->setNom($data['nom']);
            $service->setDescription($data['description']);
            $service->setDureeMinutes($data['duree']);
            $service->setPrix($data['prix']);

            $manager->persist($service);
        }

        $manager->flush();
    }
}
