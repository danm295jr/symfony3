<?php

namespace App\Repository;

use App\Entity\Movie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Movie>
 */
class MovieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Movie::class);
    }

    /**
     * Список фильмов с необязательным поиском по названию.
     * Жанр и режиссёр подгружаются одним запросом (без N+1).
     *
     * @return Movie[]
     */
    public function search(string $query = ''): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.genre', 'g')->addSelect('g')
            ->leftJoin('m.director', 'd')->addSelect('d')
            ->orderBy('m.createdAt', 'DESC')
            ->addOrderBy('m.id', 'DESC');

        if ($query !== '') {
            $qb->andWhere('m.title LIKE :q')
                ->setParameter('q', '%' . addcslashes($query, '%_\\') . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
