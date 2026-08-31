<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Dto;

use App\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

final class UserProfileData
{
    #[Assert\NotBlank]
    public string $fullName;

    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email;

    public string $username;

    public static function fromUser(User $user): self
    {
        $data = new self();
        $data->fullName = (string) $user->getFullName();
        $data->email = (string) $user->getEmail();
        $data->username = $user->getUsername();

        return $data;
    }
}
