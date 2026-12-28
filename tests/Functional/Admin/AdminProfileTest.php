<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Edición del perfil del administrador autenticado (/admin/profile): nombre, email y contraseña.
 *
 * El CSRF del proyecto es stateless (SameOriginCsrfTokenManager): el valor del token es el nombre
 * de la cookie ('csrf-token') y cada POST debe llegar con cabeceras de la misma procedencia.
 *
 * Un formulario enviado con errores de validación se re-renderiza con HTTP 422
 * (AbstractController::render() devuelve 422 cuando entre los parámetros hay un formulario inválido).
 */
final class AdminProfileTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@gandiaopen.test';
    private const ADMIN_PASSWORD = 'admin1234';
    private const OTHER_EMAIL = 'otro@gandiaopen.test';
    private const CSRF_TOKEN = 'csrf-token';

    /** SameOriginCsrfTokenManager exige origen de la misma procedencia en cada POST. */
    private const SAME_ORIGIN_SERVER = ['HTTP_SEC_FETCH_SITE' => 'same-origin'];

    private KernelBrowser $client;

    private int $adminId;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $entityManager = $this->entityManager();
        $this->resetDatabase($entityManager);
        $this->loadFixtures($entityManager);

        $admin = $entityManager->getRepository(User::class)->findOneBy(['email' => self::ADMIN_EMAIL]);
        self::assertInstanceOf(User::class, $admin, 'El administrador de prueba debe existir.');

        $this->adminId = (int) $admin->getId();
        $this->client->loginUser($admin);
    }

    public function testProfilePageShowsTheAuthenticatedAdminData(): void
    {
        $this->client->request('GET', '/admin/profile');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="admin_profile[name]"]');
        self::assertSelectorExists('input[name="admin_profile[email]"]');
        self::assertSelectorExists('input[name="admin_profile[plainPassword][first]"]');
        self::assertSelectorExists('input[name="admin_profile[plainPassword][second]"]');
    }

    public function testUpdateNameOnly_persistsNameAndKeepsPasswordAndSession(): void
    {
        $hashBefore = $this->reloadAdmin()->getPassword();

        $this->submitProfileForm(['name' => 'Alejandro Calderón']);

        self::assertStringContainsString(
            '/admin?msg=',
            $this->redirectLocation(),
            'Cambiar solo el nombre no debe cerrar la sesión del administrador.'
        );

        $admin = $this->reloadAdmin();
        self::assertSame('Alejandro Calderón', $admin->getName());
        self::assertSame(self::ADMIN_EMAIL, $admin->getEmail());
        self::assertSame($hashBefore, $admin->getPassword(), 'Dejar la contraseña en blanco no debe tocar el hash guardado.');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful('La sesión debe seguir viva tras editar solo el nombre.');
        self::assertStringContainsString('Datos del perfil actualizados.', $this->responseContent());
    }

    public function testChangeEmail_persistsItAndClosesTheSession(): void
    {
        $this->submitProfileForm(['name' => 'Alejandro Calderón', 'email' => 'nuevo@gandiaopen.test']);

        self::assertStringContainsString('/admin/login', $this->redirectLocation());
        self::assertSame('nuevo@gandiaopen.test', $this->reloadAdmin()->getEmail());

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects();
        self::assertStringContainsString(
            '/admin/login',
            (string) $this->client->getResponse()->headers->get('Location'),
            'Tras cambiar el email la sesión anterior debe quedar invalidada.'
        );
    }

    public function testDuplicateEmail_isRejectedWithAFormError(): void
    {
        $this->submitProfileForm(['name' => 'Alejandro Calderón', 'email' => self::OTHER_EMAIL]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Ya existe una cuenta con ese correo electrónico.', $this->responseContent());
        self::assertSame(self::ADMIN_EMAIL, $this->reloadAdmin()->getEmail());
    }

    public function testChangePassword_hashesItAndClosesTheSession(): void
    {
        $hashBefore = $this->reloadAdmin()->getPassword();

        $this->submitProfileForm([
            'name' => 'Alejandro Calderón',
            'plainPassword' => ['first' => 'NuevaClave2026', 'second' => 'NuevaClave2026'],
        ]);

        self::assertStringContainsString('/admin/login', $this->redirectLocation());

        $admin = $this->reloadAdmin();
        self::assertNotSame($hashBefore, $admin->getPassword());
        self::assertNotSame('NuevaClave2026', $admin->getPassword(), 'La contraseña debe guardarse hasheada.');

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($admin, 'NuevaClave2026'));
        self::assertFalse($hasher->isPasswordValid($admin, self::ADMIN_PASSWORD));
    }

    public function testMismatchedPasswords_returnValidationError(): void
    {
        $hashBefore = $this->reloadAdmin()->getPassword();

        $this->submitProfileForm([
            'name' => 'Alejandro Calderón',
            'plainPassword' => ['first' => 'NuevaClave2026', 'second' => 'OtraClave2026'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Las dos contraseñas deben coincidir.', $this->responseContent());
        self::assertSame($hashBefore, $this->reloadAdmin()->getPassword(), 'Un formulario inválido no debe guardar nada.');
    }

    public function testShortPassword_returnsValidationError(): void
    {
        $hashBefore = $this->reloadAdmin()->getPassword();

        $this->submitProfileForm([
            'name' => 'Alejandro Calderón',
            'plainPassword' => ['first' => 'corta', 'second' => 'corta'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('La contraseña debe tener al menos 8 caracteres.', $this->responseContent());
        self::assertSame($hashBefore, $this->reloadAdmin()->getPassword());
    }

    /**
     * @param array<string, mixed> $data campos del formulario que se quieren sobrescribir
     */
    private function submitProfileForm(array $data): void
    {
        $this->client->request('POST', '/admin/profile', [
            'admin_profile' => $data + [
                'email' => self::ADMIN_EMAIL,
                'plainPassword' => ['first' => '', 'second' => ''],
                '_token' => self::CSRF_TOKEN,
            ],
        ], [], self::SAME_ORIGIN_SERVER);
    }

    private function redirectLocation(): string
    {
        self::assertResponseStatusCodeSame(302);

        return (string) $this->client->getResponse()->headers->get('Location');
    }

    private function responseContent(): string
    {
        return (string) $this->client->getResponse()->getContent();
    }

    private function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function reloadAdmin(): User
    {
        $entityManager = $this->entityManager();
        $entityManager->clear();

        $admin = $entityManager->find(User::class, $this->adminId);
        self::assertInstanceOf(User::class, $admin, 'El administrador de prueba debe seguir existiendo.');

        return $admin;
    }

    /**
     * Recrea el esquema: solo se ejecuta contra una BD de test (*_test.db); si apunta a otra, se omite.
     */
    private function resetDatabase(EntityManagerInterface $entityManager): void
    {
        $params = $entityManager->getConnection()->getParams();
        $path = (string) ($params['path'] ?? '');

        if (!str_contains(basename($path), "_test")) {
            self::markTestSkipped(sprintf(
                "Sin BD de test (*_test.db): se omite para no destruir la BD de desarrollo (actual: %s).",
                $path
            ));
        }

        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function loadFixtures(EntityManagerInterface $entityManager): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $admin = (new User())
            ->setName('Admin de prueba')
            ->setEmail(self::ADMIN_EMAIL)
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($hasher->hashPassword($admin, self::ADMIN_PASSWORD));

        $other = (new User())
            ->setName('Otro admin')
            ->setEmail(self::OTHER_EMAIL)
            ->setRoles(['ROLE_ADMIN']);
        $other->setPassword($hasher->hashPassword($other, self::ADMIN_PASSWORD));

        $entityManager->persist($admin);
        $entityManager->persist($other);
        $entityManager->flush();
    }
}
