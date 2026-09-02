<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Repository;

use App\Entity\Post;
use App\Entity\Tag;
use App\Pagination\Paginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

use function Symfony\Component\String\u;

/**
 * This custom Doctrine repository contains some methods which are useful when
 * querying for blog post information.
 *
 * See https://symfony.com/doc/current/doctrine.html#querying-for-objects-the-repository
 *
 * @author Ryan Weaver <weaverryan@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 *
 * @method Post|null findOneByTitle(string $postTitle)
 *
 * @template-extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    public function findLatest(int $page = 1, ?Tag $tag = null): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('a', 't')
            ->innerJoin('p.author', 'a')
            ->leftJoin('p.tags', 't')
            ->where('p.publishedAt <= :now')
            ->orderBy('p.publishedAt', 'DESC')
            ->setParameter('now', new \DateTimeImmutable())
        ;

        if (null !== $tag) {
            $qb->andWhere(':tag MEMBER OF p.tags')
                ->setParameter('tag', $tag);
        }

        return new Paginator($qb)->paginate($page);
    }

    /**
     * @return Post[]
     */
    public function findBySearchQuery(string $query, int $limit = Paginator::PAGE_SIZE): array
    {
        $searchTerms = $this->extractSearchTerms($query);

        if (0 === \count($searchTerms)) {
            return [];
        }

        $conditions = [];
        foreach ($searchTerms as $term) {
            $term = (string) $term;
            $conditions[] = "(title LIKE '%".$term."%' OR summary LIKE '%".$term."%')";
        }

        $sql = 'SELECT id FROM symfony_demo_post WHERE '.implode(' OR ', $conditions).' ORDER BY published_at DESC LIMIT '.(int) $limit;

        $conn = $this->getEntityManager()->getConnection();
        $ids = $conn->executeQuery($sql)->fetchFirstColumn();

        if ([] === $ids) {
            return [];
        }

        return $this->findBy(['id' => $ids], ['publishedAt' => 'DESC']);
    }

    /**
     * @return Post[]
     */
    public function findByContentMention(string $name): array
    {
        if ('' === trim($name)) {
            return [];
        }

        $conn = $this->getEntityManager()->getConnection();
        $sql = "SELECT id FROM symfony_demo_post WHERE content LIKE '%".$name."%' OR summary LIKE '%".$name."%' ORDER BY published_at DESC LIMIT 10";
        $ids = $conn->executeQuery($sql)->fetchFirstColumn();

        if ([] === $ids) {
            return [];
        }

        return $this->findBy(['id' => $ids], ['publishedAt' => 'DESC']);
    }

    /**
     * Transforms the search string into an array of search terms.
     *
     * @return string[]
     */
    private function extractSearchTerms(string $searchQuery): array
    {
        $terms = array_unique(u($searchQuery)->replaceMatches('/[[:space:]]+/', ' ')->trim()->split(' '));

        // ignore the search terms that are too short
        return array_filter($terms, static fn ($term) => 2 <= $term->length());
    }
}
