<?php

namespace Claroline\CursusBundle\Tests\Unit\Controller;

use Claroline\AppBundle\API\Crud;
use Claroline\AppBundle\API\SerializerProvider;
use Claroline\AppBundle\Manager\PdfManager;
use Claroline\CoreBundle\Library\RoutingHelper;
use Claroline\CoreBundle\Library\Testing\MockeryTestCase;
use Claroline\CoreBundle\Manager\Tool\ToolManager;
use Claroline\CursusBundle\Controller\SessionController;
use Claroline\CursusBundle\Entity\Session;
use Claroline\CursusBundle\Manager\SessionManager;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * CEP : depuis le 05.11.2026 (fb38c0690c), la lecture générique `GET /cursus_session/{id}` exige
 * une connexion ; la fiche d'une session du catalogue restait blanche pour un visiteur
 * (signalé en PROD le 09.12.2026). `GET /cursus_session/{id}/open` ne dépend que du droit
 * d'ouvrir la formation.
 */
class SessionControllerTest extends MockeryTestCase
{
    private $authorization;
    private $serializer;

    public function testOpenReturnsTheSessionWhenTheCourseCanBeOpened()
    {
        $session = new Session();
        $this->authorization->shouldReceive('isGranted')->with('OPEN', \Mockery::any())->once()->andReturn(true);
        $this->serializer->shouldReceive('serialize')->with($session, \Mockery::any())->once()->andReturn(['id' => 'session-uuid']);

        $response = $this->controller()->openAction($session);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['id' => 'session-uuid'], json_decode($response->getContent(), true));
    }

    public function testOpenRefusesWhenTheCourseCannotBeOpened()
    {
        $this->authorization->shouldReceive('isGranted')->with('OPEN', \Mockery::any())->once()->andReturn(false);
        $this->serializer->shouldNotReceive('serialize');

        $this->expectException(AccessDeniedException::class);

        $this->controller()->openAction(new Session());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorization = $this->mock(AuthorizationCheckerInterface::class);
        $this->serializer = $this->mock(SerializerProvider::class);
    }

    private function controller(): SessionController
    {
        $controller = new SessionController(
            $this->authorization,
            $this->mock(TokenStorageInterface::class),
            $this->mock(TranslatorInterface::class),
            $this->mock(RoutingHelper::class),
            $this->mock(ToolManager::class),
            $this->mock(SessionManager::class),
            $this->mock(PdfManager::class)
        );
        $controller->setSerializer($this->serializer);
        $controller->setCrud($this->mock(Crud::class));

        return $controller;
    }
}
