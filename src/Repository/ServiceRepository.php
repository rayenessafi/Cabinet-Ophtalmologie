<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Service>
 */
class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

    /**
     * Retourne tous les services actifs
     * 
     * @return Service[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.isActive = :isActive')  // Changé de 'actif' à 'isActive'
            ->setParameter('isActive', true)
            ->orderBy('s.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne un service actif par son ID
     */
    public function findOneActive(int $id): ?Service
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.id = :id')
            ->andWhere('s.isActive = :isActive')  // Changé de 'actif' à 'isActive'
            ->setParameter('id', $id)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getOneOrNullResult();
    }
    public function findByNoms(array $noms): array
{
    return $this->createQueryBuilder('s')
        ->andWhere('s.nom IN (:noms)')
        ->andWhere('s.isActive = :active')
        ->setParameter('noms', $noms)
        ->setParameter('active', true)
        ->orderBy('s.nom', 'ASC')
        ->getQuery()
        ->getResult();
}
}