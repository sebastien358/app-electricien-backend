<?php

namespace App\Repository;

use App\Entity\Testimonial;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Testimonial>
 */
class TestimonialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Testimonial::class);
    }

    public function findAllTestimonialsHero()
    {
        return $this->createQueryBuilder('t')
            ->where('t.isPublished = :isPublished')
            ->setParameter('isPublished', true)
            ->orderBy('t.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }

    public function findAllTestimonials(int $current, int $limit)
    {
        return $this->createQueryBuilder('t')
            ->where('t.isPublished = :isPublished')
            ->setParameter('isPublished', true)
            ->orderBy('t.createdAt', 'DESC')
            ->setFirstResult(($current - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countTestimonials()
    {
        return $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.isPublished = :isPublished')
            ->setParameter('isPublished', true)
            ->getQuery()
            ->getSingleScalarResult();
    }


    public function averageRating()
    {
        return $this->createQueryBuilder('t')
            ->select('AVG(t.rating)')
            ->where('t.isPublished = :isPublished')
            ->setParameter('isPublished', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Admin

    public function findAllTestimonialsAdmin($current, $limit)
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'DESC')
            ->setFirstResult(($current - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAdminTestimonials()
    {
        return $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countTestimonialNotSeen()
    {
        return $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.isRead = :isRead')
            ->setParameter('isRead', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

//    /**
//     * @return Testimonial[] Returns an array of Testimonial objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('t.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Testimonial
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
