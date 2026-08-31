<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Service;

use App\Dto\UserProfileData;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class UserProfileUpdater
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function update(User $user, UserProfileData $data): void
    {
        $user->setFullName($data->fullName);
        $user->setEmail($data->email);
        $this->entityManager->flush();
    }
}
