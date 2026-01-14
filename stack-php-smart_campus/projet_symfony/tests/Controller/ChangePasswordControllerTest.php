<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ChangePasswordControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }

    /**
     * Méthode helper pour nettoyer la base de données
     */
    private function cleanDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        
        // Désactiver les contraintes pour éviter les erreurs de clés étrangères
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement($platform->getTruncateTableSQL('`user`'));
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Méthode helper pour créer un utilisateur
     */
    private function createUser(string $email, array $roles, string $password = 'OldPassword123'): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        
        $user = new User();
        $user->setEmail($email);
        $user->setNom('Test');
        $user->setPrenom('User');
        $user->setRoles($roles);
        $user->setPassword($hasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Méthode helper pour recharger un utilisateur depuis la base de données
     */
    private function refreshUser(User $user): User
    {
        $this->entityManager->clear();
        $refreshedUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
        
        if (!$refreshedUser) {
            throw new \RuntimeException('User not found in database');
        }
        
        return $refreshedUser;
    }

    /**
     * Règle : L'utilisateur doit être authentifié
     * Test que l'accès à la page nécessite une authentification
     */
    public function testAccesPageNecessiteAuthentification(): void
    {
        $this->client->request('GET', '/mon-compte');
        
        // L'utilisateur non authentifié doit être redirigé vers la page de connexion
        $this->assertResponseRedirects('/connexion');
    }

    /**
     * Test que l'utilisateur non authentifié est redirigé quand il n'est pas connecté
     */
    public function testUserNotAuthenticatedRedirect(): void
    {
        $this->client->request('GET', '/mon-compte');
        $this->assertResponseRedirects();
    }

    /**
     * Test de changement de mot de passe avec action=change_password
     */
    public function testChangePasswordAction(): void
    {
        $user = $this->createUser('password@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123'
        ]);

        $this->assertResponseRedirects();
    }

    /**
     * Règle : Ancien mot de passe correct + nouveau conforme → changement effectué
     * Cas valide : Changement de mot de passe réussi
     */
    public function testChangementMotDePasseReussi(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/mon-compte');
        $this->assertResponseIsSuccessful();

        // Soumettre le formulaire de changement de mot de passe
        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le message de succès
        $this->assertSelectorExists('.alert-success');
        $this->assertSelectorTextContains('.alert-success', 'Votre mot de passe a été modifié avec succès');

        // Vérifier que le mot de passe a été changé en base
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'NewPassword123'));
    }

    /**
     * Règle : Ancien mot de passe obligatoire
     * Cas invalide : Ancien mot de passe incorrect
     */
    public function testAncienMotDePasseIncorrect(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_TECHNICIEN'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'WrongPassword',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert-danger, .alert-error');
        $this->assertSelectorTextContains('.alert-danger, .alert-error', 'L\'ancien mot de passe est incorrect');

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OldPassword123'));
        $this->assertFalse($hasher->isPasswordValid($user, 'NewPassword123'));
    }

    /**
     * Règle : Règles de complexité (min. 8 caractères)
     * Cas invalide : Nouveau mot de passe trop faible (moins de 8 caractères)
     */
    public function testNouveauMotDePasseTropCourt(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => 'Short1',  // Moins de 8 caractères
            'confirm_password' => 'Short1',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert-danger, .alert-error');
        $this->assertSelectorTextContains('.alert-danger, .alert-error', 'au moins 8 caractères');

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OldPassword123'));
    }

    /**
     * Règle : Nouveau mot de passe + confirmation requis
     * Cas invalide : Confirmation différente du nouveau mot de passe
     */
    public function testConfirmationMotDePasseDifferente(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_TECHNICIEN'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'DifferentPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert-danger, .alert-error');
        $this->assertSelectorTextContains('.alert-danger, .alert-error', 'ne correspondent pas');

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OldPassword123'));
        $this->assertFalse($hasher->isPasswordValid($user, 'NewPassword123'));
    }

    /**
     * Test que les champs vides sont gérés correctement
     */
    public function testChampsVides(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        // Test avec ancien mot de passe vide
        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => '',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier qu'il y a un message d'erreur
        $this->assertSelectorExists('.alert-danger, .alert-error');

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OldPassword123'));
    }

    /**
     * Test que le CM peut changer son mot de passe
     */
    public function testCMPeutChangerSonMotDePasse(): void
    {
        $user = $this->createUser('cm@test.com', ['ROLE_CM'], 'OldCMPassword');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldCMPassword',
            'new_password' => 'NewCMPassword123',
            'confirm_password' => 'NewCMPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le succès
        $this->assertSelectorExists('.alert-success');

        // Vérifier que le nouveau mot de passe fonctionne
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'NewCMPassword123'));
    }

    /**
     * Test que le Technicien peut changer son mot de passe
     */
    public function testTechnicienPeutChangerSonMotDePasse(): void
    {
        $user = $this->createUser('tech@test.com', ['ROLE_TECHNICIEN'], 'OldTechPassword');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldTechPassword',
            'new_password' => 'NewTechPassword123',
            'confirm_password' => 'NewTechPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le succès
        $this->assertSelectorExists('.alert-success');

        // Vérifier que le nouveau mot de passe fonctionne
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'NewTechPassword123'));
    }

    /**
     * Test qu'une requête GET ne modifie pas le mot de passe
     */
    public function testGetNeffectuePasDeChangement(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OriginalPassword');
        $this->client->loginUser($user);

        // Faire une requête GET avec des paramètres (ne devrait rien faire)
        $this->client->request('GET', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OriginalPassword',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123',
        ]);

        $this->assertResponseIsSuccessful();

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OriginalPassword'));
        $this->assertFalse($hasher->isPasswordValid($user, 'NewPassword123'));
    }

    /**
     * Test de changement avec un mot de passe exactement de 8 caractères
     */
    public function testMotDePasseExactement8Caracteres(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => '12345678',  // Exactement 8 caractères
            'confirm_password' => '12345678',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le succès (8 caractères est valide)
        $this->assertSelectorExists('.alert-success');

        // Vérifier que le mot de passe a été changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, '12345678'));
    }

    /**
     * Test de changements multiples successifs
     */
    public function testChangementsMultiplesSuccessifs(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'Password1');
        $this->client->loginUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        // Premier changement
        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'Password1',
            'new_password' => 'Password2',
            'confirm_password' => 'Password2',
        ]);
        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        // Vérifier le premier changement
        $user = $this->refreshUser($user);
        $this->assertTrue($hasher->isPasswordValid($user, 'Password2'));

        // Deuxième changement
        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'Password2',
            'new_password' => 'Password3',
            'confirm_password' => 'Password3',
        ]);
        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        // Vérifier le deuxième changement
        $user = $this->refreshUser($user);
        $this->assertTrue($hasher->isPasswordValid($user, 'Password3'));
        $this->assertFalse($hasher->isPasswordValid($user, 'Password1'));
        $this->assertFalse($hasher->isPasswordValid($user, 'Password2'));
    }

    /**
     * Test que le mot de passe est bien chiffré en base de données
     */
    public function testMotDePasseChiffreEnBase(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_CM'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => 'NewPassword123',
            'confirm_password' => 'NewPassword123',
        ]);

        $this->assertResponseRedirects('/mon-compte');

        // Vérifier que le mot de passe en base n'est pas en clair
        $user = $this->refreshUser($user);
        $this->assertNotEquals('NewPassword123', $user->getPassword());
        
        // Vérifier que c'est bien un hash (commence généralement par $2y$ pour bcrypt)
        $this->assertStringStartsWith('$2y$', $user->getPassword());
        
        // Vérifier que le hash est valide
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'NewPassword123'));
    }

    /**
     * Test avec mot de passe de 7 caractères (juste en dessous du minimum)
     */
    public function testMotDePasse7Caracteres(): void
    {
        $user = $this->createUser('user@test.com', ['ROLE_TECHNICIEN'], 'OldPassword123');
        $this->client->loginUser($user);

        $this->client->request('POST', '/mon-compte', [
            'action' => 'change_password',
            'old_password' => 'OldPassword123',
            'new_password' => '1234567',  // 7 caractères (invalide)
            'confirm_password' => '1234567',
        ]);

        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();

        // Vérifier le message d'erreur
        $this->assertSelectorExists('.alert-danger, .alert-error');
        $this->assertSelectorTextContains('.alert-danger, .alert-error', 'au moins 8 caractères');

        // Vérifier que le mot de passe n'a pas changé
        $user = $this->refreshUser($user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($user, 'OldPassword123'));
    }
}
