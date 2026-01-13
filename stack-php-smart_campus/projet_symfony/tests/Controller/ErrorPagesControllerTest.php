<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Tests pour les pages d'erreur
 * Note: En mode test, on teste les codes de statut et les redirections
 * Les templates d'erreur personnalisés sont testés en vérifiant leur existence et structure
 */
class ErrorPagesControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Nettoyer la base de données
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
        $users = $this->entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * Méthode helper pour créer un utilisateur technicien
     */
    private function createTechnicien(): User
    {
        $user = new User();
        $user->setEmail('technicien@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_TECHNICIEN']);
        $user->setNom('Test');
        $user->setPrenom('Technicien');
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        return $user;
    }

    /**
     * Méthode helper pour créer un utilisateur CM
     */
    private function createCM(): User
    {
        $user = new User();
        $user->setEmail('cm@test.com');
        $user->setPassword('password');
        $user->setRoles(['ROLE_CM']);
        $user->setNom('Test');
        $user->setPrenom('CM');
        
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        return $user;
    }

    /**
     * TEST 1 : Vérifier que l'accès à une page inexistante génère une erreur 404
     * Règle : Une page inexistante doit retourner un code de statut 404
     */
    public function testPage404RetourneCodeStatut404(): void
    {
        // Accéder à une route qui n'existe pas
        $this->client->request('GET', '/page-qui-nexiste-pas-test-error');
        
        // Vérifier le code de statut 404
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * TEST 2 : Vérifier que le template error404 existe
     * Règle : Le fichier template pour les erreurs 404 doit exister
     */
    public function testTemplateError404Existe(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error404.html.twig';
        
        $this->assertFileExists($templatePath, 'Le template error404.html.twig doit exister');
    }

    /**
     * TEST 3 : Vérifier que le template error403 existe
     * Règle : Le fichier template pour les erreurs 403 doit exister
     */
    public function testTemplateError403Existe(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error403.html.twig';
        
        $this->assertFileExists($templatePath, 'Le template error403.html.twig doit exister');
    }

    /**
     * TEST 4 : Vérifier que le template error500 existe
     * Règle : Le fichier template pour les erreurs 500 doit exister
     */
    public function testTemplateError500Existe(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error500.html.twig';
        
        $this->assertFileExists($templatePath, 'Le template error500.html.twig doit exister');
    }

    /**
     * TEST 5 : Vérifier que le template error générique existe
     * Règle : Un template d'erreur générique doit exister comme fallback
     */
    public function testTemplateErrorGeneriqueExiste(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error.html.twig';
        
        $this->assertFileExists($templatePath, 'Le template error.html.twig doit exister');
    }

    /**
     * TEST 6 : Vérifier qu'un technicien ne peut pas accéder à une page CM (403)
     * Règle : Un utilisateur sans les droits appropriés doit recevoir une erreur 403
     */
    public function testTechnicienNePeutPasAccederPageCM(): void
    {
        // Créer et connecter un technicien
        $user = $this->createTechnicien();
        $this->client->loginUser($user);
        
        // Essayer d'accéder à une page réservée aux CM
        $this->client->request('GET', '/accueil-cm');
        
        // Vérifier le code de statut 403
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * TEST 7 : Vérifier que le template 404 contient les éléments nécessaires
     * Règle : Le template doit avoir une structure HTML valide avec titre et message
     */
    public function testTemplate404ContientElementsNecessaires(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error404.html.twig';
        
        $content = file_get_contents($templatePath);
        
        // Vérifier la structure HTML
        $this->assertStringContainsString('<!DOCTYPE html>', $content);
        $this->assertStringContainsString('<html', $content);
        $this->assertStringContainsString('<title>', $content);
        $this->assertStringContainsString('404', $content);
    }

    /**
     * TEST 8 : Vérifier que le template 403 contient les éléments nécessaires
     * Règle : Le template doit gérer l'affichage du rôle utilisateur
     */
    public function testTemplate403ContientGestionRoles(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error403.html.twig';
        
        $content = file_get_contents($templatePath);
        
        // Vérifier la gestion des rôles dans le template
        $this->assertStringContainsString('403', $content);
        $this->assertStringContainsString('ROLE_', $content);
        $this->assertStringContainsString('droits', $content);
    }

    /**
     * TEST 9 : Vérifier que le template 500 contient les éléments nécessaires
     * Règle : Le template doit afficher un message d'erreur générique
     */
    public function testTemplate500ContientMessageGenerique(): void
    {
        $templatePath = $this->client->getContainer()->getParameter('kernel.project_dir') 
            . '/templates/bundles/TwigBundle/Exception/error500.html.twig';
        
        $content = file_get_contents($templatePath);
        
        // Vérifier le message d'erreur
        $this->assertStringContainsString('Oups', $content);
        $this->assertStringContainsString('erreur', $content);
    }

    /**
     * TEST 10 : Vérifier qu'un CM peut accéder à sa page (pas de 403)
     * Règle : Un utilisateur avec les bons droits ne doit pas voir d'erreur 403
     */
    public function testCMPeutAccederSaPageSans403(): void
    {
        $user = $this->createCM();
        $this->client->loginUser($user);
        
        $this->client->request('GET', '/accueil-cm');
        
        // Ne doit PAS être une erreur 403
        $this->assertResponseIsSuccessful();
    }

    /**
     * TEST 11 : Vérifier qu'un technicien peut accéder à sa page (pas de 403)
     * Règle : Un utilisateur avec les bons droits ne doit pas voir d'erreur 403
     */
    public function testTechnicienPeutAccederSaPageSans403(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);
        
        $this->client->request('GET', '/accueil-technicien');
        
        // Ne doit PAS être une erreur 403
        $this->assertResponseIsSuccessful();
    }

    /**
     * TEST 12 : Vérifier que tous les templates d'erreur ont une structure HTML valide
     * Règle : Tous les templates doivent avoir DOCTYPE, html, head et body
     */
    public function testTousTemplatesOntStructureHTMLValide(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        $templates = ['error404.html.twig', 'error403.html.twig', 'error500.html.twig', 'error.html.twig'];
        
        foreach ($templates as $template) {
            $templatePath = $projectDir . '/templates/bundles/TwigBundle/Exception/' . $template;
            $content = file_get_contents($templatePath);
            
            $this->assertStringContainsString('<!DOCTYPE html>', $content, "$template doit avoir DOCTYPE");
            $this->assertStringContainsString('<html', $content, "$template doit avoir balise html");
            $this->assertStringContainsString('<head>', $content, "$template doit avoir balise head");
            $this->assertStringContainsString('<body>', $content, "$template doit avoir balise body");
        }
    }

    /**
     * TEST 13 : Vérifier que les templates contiennent la meta charset UTF-8
     * Règle : Les pages doivent déclarer l'encodage UTF-8
     */
    public function testTemplatesContiennentCharsetUTF8(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        $templates = ['error404.html.twig', 'error403.html.twig', 'error500.html.twig'];
        
        foreach ($templates as $template) {
            $templatePath = $projectDir . '/templates/bundles/TwigBundle/Exception/' . $template;
            $content = file_get_contents($templatePath);
            
            $this->assertStringContainsString('charset="UTF-8"', $content, "$template doit déclarer UTF-8");
        }
    }

    /**
     * TEST 14 : Vérifier que les templates sont en français
     * Règle : L'attribut lang doit être "fr"
     */
    public function testTemplatesSontEnFrancais(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        $templates = ['error404.html.twig', 'error403.html.twig', 'error500.html.twig'];
        
        foreach ($templates as $template) {
            $templatePath = $projectDir . '/templates/bundles/TwigBundle/Exception/' . $template;
            $content = file_get_contents($templatePath);
            
            $this->assertStringContainsString('lang="fr"', $content, "$template doit être en français");
        }
    }

    /**
     * TEST 15 : Vérifier que les templates contiennent une meta viewport
     * Règle : Les pages doivent être responsive avec la meta viewport
     */
    public function testTemplatesContiennentMetaViewport(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        $templates = ['error404.html.twig', 'error403.html.twig', 'error500.html.twig'];
        
        foreach ($templates as $template) {
            $templatePath = $projectDir . '/templates/bundles/TwigBundle/Exception/' . $template;
            $content = file_get_contents($templatePath);
            
            $this->assertStringContainsString('viewport', $content, "$template doit avoir meta viewport");
        }
    }

    /**
     * TEST 16 : Vérifier que les templates contiennent des liens de retour
     * Règle : Chaque page d'erreur doit permettre de retourner à l'accueil
     */
    public function testTemplatesContiennentLiensRetour(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        $templates = ['error404.html.twig', 'error403.html.twig', 'error500.html.twig'];
        
        foreach ($templates as $template) {
            $templatePath = $projectDir . '/templates/bundles/TwigBundle/Exception/' . $template;
            $content = file_get_contents($templatePath);
            
            $this->assertStringContainsString('accueil', $content, "$template doit contenir un lien vers l'accueil");
        }
    }

    /**
     * TEST 17 : Vérifier qu'un utilisateur non authentifié est redirigé
     * Règle : Les pages protégées doivent rediriger les non-authentifiés
     */
    public function testUtilisateurNonAuthentifieEstRedirige(): void
    {
        // Tenter d'accéder sans authentification
        $this->client->request('GET', '/accueil-technicien');
        
        $response = $this->client->getResponse();
        
        // Doit être une redirection ou un 403
        $this->assertTrue(
            $response->isRedirection() || $response->getStatusCode() === 403,
            'Un utilisateur non authentifié doit être redirigé ou voir une erreur 403'
        );
    }

    /**
     * TEST 18 : Vérifier que plusieurs requêtes 404 successives fonctionnent
     * Règle : Le système doit gérer correctement plusieurs erreurs consécutives
     */
    public function testPlusieursRequetes404Successives(): void
    {
        // Première requête
        $this->client->request('GET', '/page1-inexistante-test');
        $this->assertResponseStatusCodeSame(404);
        
        // Deuxième requête
        $this->client->request('GET', '/page2-inexistante-test');
        $this->assertResponseStatusCodeSame(404);
        
        // Troisième requête
        $this->client->request('GET', '/page3-inexistante-test');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * TEST 19 : Vérifier le comportement avec différents types de requêtes (GET, POST)
     * Règle : Les erreurs doivent être gérées quel que soit le type de requête
     */
    public function testErreurs404AvecDifferentsTypesRequetes(): void
    {
        // Test avec GET
        $this->client->request('GET', '/api-inexistante-get-test');
        $this->assertResponseStatusCodeSame(404);
        
        // Test avec POST
        $this->client->request('POST', '/api-inexistante-post-test');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * TEST 20 : Vérifier que les templates ont des titres appropriés
     * Règle : Chaque page d'erreur doit avoir un titre descriptif
     */
    public function testTemplatesOntTitresAppropries(): void
    {
        $projectDir = $this->client->getContainer()->getParameter('kernel.project_dir');
        
        // Test template 404
        $content404 = file_get_contents($projectDir . '/templates/bundles/TwigBundle/Exception/error404.html.twig');
        $this->assertStringContainsString('<title>Page non trouvée', $content404, 'Le template 404 doit avoir un titre approprié');
        $this->assertStringContainsString('Smart Campus</title>', $content404, 'Le titre doit contenir Smart Campus');
        
        // Test template 403
        $content403 = file_get_contents($projectDir . '/templates/bundles/TwigBundle/Exception/error403.html.twig');
        $this->assertStringContainsString('<title>Accès interdit', $content403, 'Le template 403 doit avoir un titre approprié');
        $this->assertStringContainsString('Smart Campus</title>', $content403, 'Le titre doit contenir Smart Campus');
        
        // Test template 500
        $content500 = file_get_contents($projectDir . '/templates/bundles/TwigBundle/Exception/error500.html.twig');
        $this->assertStringContainsString('<title>', $content500, 'Le template 500 doit avoir un titre');
        $this->assertStringContainsString('Smart Campus</title>', $content500, 'Le titre doit contenir Smart Campus');
    }
}
