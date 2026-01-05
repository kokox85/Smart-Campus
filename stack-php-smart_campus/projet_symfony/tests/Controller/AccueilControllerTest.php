<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class AccueilControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        
        // Nettoyer la base de données avant chaque test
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
        // Supprimer les utilisateurs
        $users = $this->entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }
        
        $this->entityManager->flush();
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
     * Test 1 : Vérifier que le header est flottant (position fixed)
     */
    public function testHeaderEstFlottant(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier que le header existe avec la classe site-header
        $this->assertSelectorExists('.site-header');
        
        // Vérifier que le style CSS contient position: fixed dans le HTML
        $html = $crawler->html();
        $this->assertStringContainsString('position: fixed', $html);
    }

    /**
     * Test 2 : Vérifier que tous les boutons du header sont présents et redirigent vers des pages existantes
     */
    public function testBoutonsHeaderPresentsEtFonctionnels(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier la présence des boutons
        $navLinks = $crawler->filter('.nav-list .nav-item a');
        $this->assertGreaterThan(0, $navLinks->count(), 'Les boutons de navigation doivent être présents');
        
        // Extraire les textes et liens
        $expectedButtons = [
            'Tableau de bord',
            'Gestion des SA',
            'Demandes',
            'Documentation',
            'Mon compte'
        ];
        
        $foundButtons = [];
        $navLinks->each(function ($node) use (&$foundButtons) {
            $foundButtons[] = trim($node->text());
        });
        
        // Vérifier que tous les boutons attendus sont présents
        foreach ($expectedButtons as $expectedButton) {
            $this->assertContains(
                $expectedButton, 
                $foundButtons, 
                "Le bouton '$expectedButton' doit être présent dans le header"
            );
        }
        
        // Tester que chaque lien redirige vers une page existante (pas de 404)
        $navLinks->each(function ($node) {
            $href = $node->attr('href');
            if ($href && $href !== '#') {
                $this->client->request('GET', $href);
                $this->assertNotEquals(404, $this->client->getResponse()->getStatusCode(), 
                    "Le lien '$href' ne doit pas renvoyer une erreur 404");
            }
        });
    }

    /**
     * Test 3 : Vérifier la présence du logo et sa redirection vers l'accueil
     */
    public function testLogoPresenceEtRedirection(): void
    {
        $user = $this->createTechnicien();
        $this->client->loginUser($user);
        
        $crawler = $this->client->request('GET', '/accueil-technicien');
        
        // Vérifier la présence du logo
        $this->assertSelectorExists('.logo a', 'Le logo doit être présent dans le header');
        
        // Vérifier que le logo contient une image
        $logoImage = $crawler->filter('.logo img');
        $this->assertGreaterThan(0, $logoImage->count(), 'Le logo doit contenir une image');
        
        // Vérifier que le lien du logo pointe vers la page d'accueil
        $logoLink = $crawler->filter('.logo a')->attr('href');
        $this->assertNotEmpty($logoLink, 'Le logo doit avoir un lien');
        
        // Tester que le lien du logo redirige vers une page existante
        $this->client->request('GET', $logoLink);
        $this->assertResponseIsSuccessful('Le lien du logo doit pointer vers une page existante');
    }
}
