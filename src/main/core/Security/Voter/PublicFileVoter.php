<?php

/*
 * This file is part of the Claroline Connect package.
 *
 * (c) Claroline Consortium <consortium@claroline.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Claroline\CoreBundle\Security\Voter;

use Claroline\CoreBundle\Entity\File\PublicFile;
use Claroline\CoreBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class PublicFileVoter extends AbstractVoter
{
    public function checkPermission(TokenInterface $token, $object, array $attributes, array $options)
    {
        switch ($attributes[0]) {
            case self::CREATE: return $this->checkCreate($token);
            case self::EDIT:   return $this->checkManage($token, $object);
            case self::DELETE: return $this->checkManage($token, $object);
            case self::PATCH:  return $this->checkManage($token, $object);
        }

        return VoterInterface::ACCESS_ABSTAIN;
    }

    /**
     * CEP : déposer un fichier public exige d'être connecté.
     * Le socle accordait tout, y compris aux anonymes. Claroline 15 exige aussi une authentification.
     */
    private function checkCreate(TokenInterface $token): int
    {
        return $token->getUser() instanceof User ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED;
    }

    /**
     * CEP : modifier ou supprimer un fichier public est réservé à son auteur et aux administrateurs.
     * Les fichiers déposés avant ce contrôle n'ont pas d'auteur : seuls les administrateurs y touchent.
     */
    private function checkManage(TokenInterface $token, PublicFile $file): int
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return VoterInterface::ACCESS_DENIED;
        }

        $creator = $file->getCreator();
        if ($creator && $creator->getUuid() === $user->getUuid()) {
            return VoterInterface::ACCESS_GRANTED;
        }

        return $this->isAdmin($token) ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED;
    }

    public function getClass()
    {
        return 'Claroline\CoreBundle\Entity\File\PublicFile';
    }

    public function getSupportedActions()
    {
        return [self::CREATE, self::EDIT, self::DELETE, self::PATCH];
    }
}
