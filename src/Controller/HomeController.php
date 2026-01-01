<?php
// src/Controller/HomeController.php
namespace App\Controller;

use App\Entity\Message;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ServiceRepository $serviceRepository): Response
    {
        // Récupérer tous les services actifs depuis la base de données
        $services = $serviceRepository->findAllActive();

        return $this->render('home/index.html.twig', [
            'cabinet' => [
                'nom' => 'Cabinet d\'Ophtalmologie',
                'description' => 'Spécialisé dans la prise en charge des troubles visuels et pathologies oculaires.',
                'adresse' => 'Tunis, Tunisie',
                'telephone' => '+216 72 584 362'
            ],
            'services' => $services, // Services depuis la base de données
        ]);
    }

    #[Route('/a-propos', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('home/about.html.twig');
    }
    
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function contact(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $message = new Message();
            $message->setNom($request->request->get('nom'));
            $message->setEmail($request->request->get('email'));
            $message->setSujet($request->request->get('sujet'));
            $message->setMessage($request->request->get('message'));
            
            $em->persist($message);
            $em->flush();
            
            $this->addFlash('success', 'Votre message a été envoyé avec succès!');
            return $this->redirectToRoute('app_contact');
        }

        return $this->render('home/contact.html.twig');
    }
    
    #[Route('/services', name: 'app_services')]
    public function services(ServiceRepository $serviceRepository): Response
    {
        // Utiliser les services de la base de données au lieu du tableau en dur
        $services = $serviceRepository->findAllActive();
        
        return $this->render('home/services.html.twig', [
            'services' => $services,
        ]);
    }
}