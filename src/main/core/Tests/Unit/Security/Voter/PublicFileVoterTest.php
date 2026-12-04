<?php

namespace Claroline\CoreBundle\Tests\Unit\Security\Voter;

use Claroline\CoreBundle\Entity\File\PublicFile;
use Claroline\CoreBundle\Entity\User;
use Claroline\CoreBundle\Library\Testing\MockeryTestCase;
use Claroline\CoreBundle\Security\Voter\PublicFileVoter;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Security\Core\Authentication\Token\AnonymousToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * CEP : le socle accordait toutes les actions sur un fichier public, y compris à un anonyme.
 * Déposer exige désormais d'être connecté ; modifier ou supprimer est réservé à l'auteur et aux
 * administrateurs.
 */
class PublicFileVoterTest extends MockeryTestCase
{
    public function testAnAnonymousUserCannotUpload()
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(new AnonymousToken('secret', 'anon.'), 'CREATE', new PublicFile()));
    }

    public function testAConnectedUserCanUpload()
    {
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->token(new User()), 'CREATE', new PublicFile()));
    }

    public function testAnAnonymousUserCannotDelete()
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(new AnonymousToken('secret', 'anon.'), 'DELETE', $this->fileOf(new User())));
    }

    public function testTheAuthorCanDeleteHisFile()
    {
        $author = new User();

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->token($author), 'DELETE', $this->fileOf($author)));
    }

    public function testAnotherUserCannotDeleteTheFile()
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->token(new User()), 'DELETE', $this->fileOf(new User())));
    }

    public function testAnotherUserCannotDeleteAFileWithoutAuthor()
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->token(new User()), 'DELETE', new PublicFile()));
    }

    public function testAnAdministratorCanDeleteAnyFile()
    {
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->token(new User()), 'DELETE', new PublicFile(), true));
    }

    private function vote(TokenInterface $token, string $action, PublicFile $file, bool $isAdmin = false): int
    {
        $authorization = $this->mock(AuthorizationCheckerInterface::class);
        $authorization->shouldReceive('isGranted')->with('ROLE_ADMIN', null)->andReturn($isAdmin);

        $container = $this->mock(ContainerInterface::class);
        $container->shouldReceive('get')->with('security.authorization_checker')->andReturn($authorization);

        $voter = new PublicFileVoter();
        $voter->setContainer($container);

        return $voter->checkPermission($token, $file, [$action], []);
    }

    private function token(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, null, 'main', ['ROLE_USER']);
    }

    private function fileOf(User $author): PublicFile
    {
        $file = new PublicFile();
        $file->setCreator($author);

        return $file;
    }
}
