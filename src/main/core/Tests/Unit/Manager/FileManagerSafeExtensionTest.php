<?php

namespace Claroline\CoreBundle\Tests\Unit\Manager;

use Claroline\CoreBundle\Library\Testing\MockeryTestCase;
use Claroline\CoreBundle\Manager\FileManager;
use Claroline\CoreBundle\Validator\Exception\InvalidDataException;

/**
 * CEP : les fichiers publics sont servis tels quels sous `/data`. Aucune extension que le serveur
 * web pourrait exécuter ou interpréter ne doit y être stockée.
 */
class FileManagerSafeExtensionTest extends MockeryTestCase
{
    /**
     * @dataProvider allowedExtensions
     */
    public function testUsualDocumentsAreAccepted(?string $extension, string $expected)
    {
        $this->assertSame($expected, $this->manager()->getSafeExtension($extension));
    }

    public function allowedExtensions(): array
    {
        return [
            ['pdf', 'pdf'],
            ['PNG', 'png'],
            ['docx', 'docx'],
            ['svg', 'svg'],
            ['mp4', 'mp4'],
            ['', ''],
            [null, ''],
        ];
    }

    /**
     * @dataProvider forbiddenExtensions
     */
    public function testExecutableExtensionsAreRefused(string $extension)
    {
        $this->expectException(InvalidDataException::class);

        $this->manager()->getSafeExtension($extension);
    }

    public function forbiddenExtensions(): array
    {
        return [
            ['php'], ['PHP'], ['php5'], ['phtml'], ['phar'], ['pht'], ['phps'],
            ['cgi'], ['pl'], ['py'], ['sh'], ['htaccess'], ['html'], ['shtml'],
            ['php '], ['ph p'], ['php.'], [str_repeat('a', 17)],
        ];
    }

    private function manager(): FileManager
    {
        // getSafeExtension() n'utilise aucune dépendance du service
        return (new \ReflectionClass(FileManager::class))->newInstanceWithoutConstructor();
    }
}
