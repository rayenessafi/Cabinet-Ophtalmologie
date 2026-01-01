<?php

namespace App\Repository;

use App\Entity\RendezVous;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RendezVous>
 */
class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    /**
     * Retourne les rendez-vous à venir (date/heure >= maintenant),
     * avec filtres optionnels par patient, médecin et statut.
     *
     * @param User|null $patient  Objet User patient pour filtrer
     * @param User|null $medecin  Objet User médecin pour filtrer
     * @param string[]|null $statuts  Liste de statuts à inclure
     * @return RendezVous[]
     */
    public function findRendezVousAVenir(?User $patient = null, ?User $medecin = null, ?array $statuts = null): array
    {
        $now = new \DateTimeImmutable();
        $today = new \DateTimeImmutable('today');
        $currentTime = \DateTimeImmutable::createFromFormat('H:i:s', $now->format('H:i:s')) ?: $now;

        $qb = $this->createQueryBuilder('r');

        $qb->andWhere('(r.dateRdv > :today) OR (r.dateRdv = :today AND r.heureRdv >= :currentTime)')
           ->setParameter('today', $today)
           ->setParameter('currentTime', $currentTime)
           ->orderBy('r.dateRdv', 'ASC')
           ->addOrderBy('r.heureRdv', 'ASC');

        if ($patient !== null) {
            $qb->andWhere('r.patient = :patient')
               ->setParameter('patient', $patient);
        }

        if ($medecin !== null) {
            $qb->andWhere('r.medecin = :medecin')
               ->setParameter('medecin', $medecin);
        }

        if (!empty($statuts)) {
            $qb->andWhere('r.statut IN (:statuts)')
               ->setParameter('statuts', $statuts);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Retourne les rendez-vous passés pour un patient
     */
    public function findRendezVousPasses(?User $patient = null, ?User $medecin = null): array
    {
        $now = new \DateTimeImmutable();
        $today = new \DateTimeImmutable('today');
        $currentTime = \DateTimeImmutable::createFromFormat('H:i:s', $now->format('H:i:s')) ?: $now;

        $qb = $this->createQueryBuilder('r');

        $qb->andWhere('(r.dateRdv < :today) OR (r.dateRdv = :today AND r.heureRdv < :currentTime)')
           ->setParameter('today', $today)
           ->setParameter('currentTime', $currentTime)
           ->orderBy('r.dateRdv', 'DESC')
           ->addOrderBy('r.heureRdv', 'DESC');

        if ($patient !== null) {
            $qb->andWhere('r.patient = :patient')
               ->setParameter('patient', $patient);
        }

        if ($medecin !== null) {
            $qb->andWhere('r.medecin = :medecin')
               ->setParameter('medecin', $medecin);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouve les rendez-vous par patient
     */
    public function findByPatient(User $patient): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.patient = :patient')
            ->setParameter('patient', $patient)
            ->orderBy('r.dateRdv', 'DESC')
            ->addOrderBy('r.heureRdv', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les rendez-vous d'aujourd'hui
     */
    public function countRendezVousAujourdhui(): int
    {
        $today = new \DateTime('today');
        
        return $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.dateRdv = :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouve les rendez-vous par date
     */
    public function findByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.dateRdv = :date')
            ->setParameter('date', $date)
            ->orderBy('r.heureRdv', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne tous les rendez-vous triés par date
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.dateRdv', 'DESC')
            ->addOrderBy('r.heureRdv', 'DESC')
            ->getQuery()
            ->getResult();
    }
    
}