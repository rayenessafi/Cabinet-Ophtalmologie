<?php
// src/Controller/SuperAdminController.php
namespace App\Controller;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use App\Entity\Disponibilite as DisponibiliteEntity;
use App\Entity\Message;
use App\Entity\Service;
use App\Form\DisponibiliteType;
use App\Form\ServiceType;
use App\Repository\RendezVousRepository;
use App\Repository\UserRepository;
use App\Repository\DisponibiliteRepository;
use App\Repository\MessageRepository;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/super-admin')]
class SuperAdminController extends AbstractController
{
    #[Route('/dashboard', name: 'super_admin_dashboard')]
    public function dashboard(RendezVousRepository $rdvRepo, UserRepository $userRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $user = $this->getUser();
        $today = new \DateTime('today');
        
        // Statistiques réelles
        $stats = [
            'total' => $rdvRepo->count([]),
            'aujourdhui' => $rdvRepo->count(['dateRdv' => $today]),
            'attente' => $rdvRepo->count(['statut' => 'en_attente']),
            'confirmes' => $rdvRepo->count(['statut' => 'confirmé']),
            'totalPatients' => $userRepo->count(['roles' => ['ROLE_PATIENT']]),
            'annules' => $rdvRepo->count(['statut' => 'annulé']),
        ];
        
        // RDV d'aujourd'hui
        $rdvAujourdhui = $rdvRepo->findBy(
            ['dateRdv' => $today],
            ['heureRdv' => 'ASC']
        );
        
        // Prochains RDV
        $prochainsRdv = $rdvRepo->findRendezVousAVenir(null, $user);
        
        return $this->render('super_admin/dashboard.html.twig', [
            'stats' => $stats,
            'rdvAujourdhui' => $rdvAujourdhui,
            'prochainsRdv' => $prochainsRdv,
        ]);
    }

    #[Route('/rendez-vous', name: 'super_admin_rendez_vous')]
    public function rendezVous(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $rendezVous = $rdvRepo->findBy([], ['dateRdv' => 'DESC', 'heureRdv' => 'DESC']);
        
        return $this->render('super_admin/rendez_vous.html.twig', [
            'rendezVous' => $rendezVous,
        ]);
    }

    #[Route('/calendar', name: 'super_admin_calendar')]
    public function calendar(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        // Récupérer tous les RDV pour le calendrier
        $rendezVous = $rdvRepo->findAll();
        
        return $this->render('super_admin/calendar.html.twig', [
            'rendezVous' => $rendezVous,
        ]);
    }

    #[Route('/disponibilites', name: 'super_admin_disponibilites')]
    public function disponibilites(DisponibiliteRepository $dispoRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $disponibilites = $dispoRepo->findAll();
        
        // Organiser les disponibilités par jour
        $dispoParJour = [];
        foreach ($disponibilites as $dispo) {
            $jour = $dispo->getJourSemaine();
            if (!isset($dispoParJour[$jour])) {
                $dispoParJour[$jour] = [];
            }
            $dispoParJour[$jour][] = $dispo;
        }
        
        return $this->render('super_admin/disponibilites.html.twig', [
            'disponibilites' => $disponibilites,
            'dispoParJour' => $dispoParJour,
        ]);
    }

    #[Route('/disponibilite/new', name: 'super_admin_nouvelle_disponibilite')]
    public function nouvelleDisponibilite(Request $request, EntityManagerInterface $em, DisponibiliteRepository $dispoRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $disponibilite = new DisponibiliteEntity();
        $disponibilite->setMedecin($this->getUser());
        $form = $this->createForm(DisponibiliteType::class, $disponibilite);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($disponibilite);
            $em->flush();
            $this->addFlash('success', 'Disponibilité ajoutée avec succès');
            return $this->redirectToRoute('super_admin_disponibilites');
        }
        
        // Récupérer les disponibilités par jour
        $allDispos = $dispoRepo->findAll();
        $dispoParJour = [];
        foreach ($allDispos as $dispo) {
            $jour = $dispo->getJourSemaine();
            if (!isset($dispoParJour[$jour])) {
                $dispoParJour[$jour] = [];
            }
            $dispoParJour[$jour][] = $dispo;
        }
        
        return $this->render('super_admin/nouvelle_disponibilite.html.twig', [
            'form' => $form->createView(),
            'dispoParJour' => $dispoParJour,
        ]);
    }

    #[Route('/rdv/{id}/confirmer', name: 'super_admin_confirmer_rdv')]
    public function confirmerRdv(int $id, RendezVousRepository $rdvRepo, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $rdv = $rdvRepo->find($id);
        if ($rdv) {
            $rdv->setStatut('confirmé');
            $em->flush();
            $this->addFlash('success', 'Rendez-vous confirmé avec succès');
        }
        
        return $this->redirectToRoute('super_admin_dashboard');
    }

    #[Route('/rdv/{id}/terminer', name: 'super_admin_terminer_rdv')]
    public function terminerRdv(int $id, RendezVousRepository $rdvRepo, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $rdv = $rdvRepo->find($id);
        if ($rdv) {
            $rdv->setStatut('terminé');
            $em->flush();
            $this->addFlash('success', 'Rendez-vous terminé avec succès');
        }
        
        return $this->redirectToRoute('super_admin_dashboard');
    }

    #[Route('/rdv/{id}/annuler', name: 'super_admin_annuler_rdv')]
    public function annulerRdv(int $id, RendezVousRepository $rdvRepo, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $rdv = $rdvRepo->find($id);
        if ($rdv) {
            $rdv->setStatut('annulé');
            $em->flush();
            $this->addFlash('warning', 'Rendez-vous annulé');
        }
        
        return $this->redirectToRoute('super_admin_dashboard');
    }

    #[Route('/gestion-admin', name: 'super_admin_gestion_admin')]
    public function gestionAdmin(UserRepository $userRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        // Récupérer tous les admins (secrétaires)
        $allUsers = $userRepo->findAll();
        $admins = array_filter($allUsers, function($user) {
            return in_array('ROLE_ADMIN', $user->getRoles());
        });
        
        return $this->render('super_admin/gestion_admin.html.twig', [
            'admins' => $admins,
        ]);
    }

    #[Route('/disponibilite/{id}/editer', name: 'super_admin_editer_disponibilite')]
    public function editerDisponibilite(int $id, Request $request, EntityManagerInterface $em, DisponibiliteRepository $dispoRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $disponibilite = $dispoRepo->find($id);
        if (!$disponibilite) {
            throw $this->createNotFoundException('Disponibilité non trouvée');
        }
        
        $form = $this->createForm(DisponibiliteType::class, $disponibilite);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Disponibilité mise à jour avec succès');
            return $this->redirectToRoute('super_admin_disponibilites');
        }
        
        // Récupérer les disponibilités par jour
        $allDispos = $dispoRepo->findAll();
        $dispoParJour = [];
        foreach ($allDispos as $dispo) {
            $jour = $dispo->getJourSemaine();
            if (!isset($dispoParJour[$jour])) {
                $dispoParJour[$jour] = [];
            }
            $dispoParJour[$jour][] = $dispo;
        }
        
        return $this->render('super_admin/nouvelle_disponibilite.html.twig', [
            'form' => $form->createView(),
            'disponibilite' => $disponibilite,
            'dispoParJour' => $dispoParJour,
        ]);
    }

    #[Route('/disponibilite/{id}/supprimer', name: 'super_admin_supprimer_disponibilite')]
    public function supprimerDisponibilite(int $id, EntityManagerInterface $em, DisponibiliteRepository $dispoRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $disponibilite = $dispoRepo->find($id);
        if ($disponibilite) {
            $em->remove($disponibilite);
            $em->flush();
            $this->addFlash('warning', 'Disponibilité supprimée avec succès');
        }
        
        return $this->redirectToRoute('super_admin_disponibilites');
    }

    #[Route('/statistiques', name: 'super_admin_statistiques')]
    public function statistiques(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        return $this->render('super_admin/statistiques.html.twig', [
            'rendezVous' => $rdvRepo->findAll(),
        ]);
    }

    #[Route('/services', name: 'super_admin_services')]
    public function services(ServiceRepository $serviceRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        // Récupérer tous les services (actifs et inactifs)
        $services = $serviceRepo->findBy([], ['nom' => 'ASC']);
        
        return $this->render('super_admin/services.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/service/nouveau', name: 'super_admin_nouveau_service')]
    #[Route('/service/{id}/editer', name: 'super_admin_editer_service')]
    public function nouveauService(
        Request $request,
        EntityManagerInterface $entityManager,
        ?Service $service = null
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');

        $isNew = $service === null;
        if ($isNew) {
            $service = new Service();
        }

        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Pour un nouveau service, on doit le persister avant flush
                if ($isNew) {
                    $entityManager->persist($service);
                }
                
                // flush() enregistre physiquement les modifications dans la base de données
                $entityManager->flush();

                $this->addFlash('success', $isNew ? 'Service créé avec succès et enregistré dans la base de données !' : 'Service modifié avec succès et mis à jour dans la base de données !');
                return $this->redirectToRoute('super_admin_services');
            } catch (\Exception $e) {
                $this->addFlash('danger', 'Une erreur est survenue lors de l\'enregistrement : ' . $e->getMessage());
            }
        }

        return $this->render('super_admin/nouveau_service.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }

    #[Route('/service/{id}/supprimer', name: 'super_admin_supprimer_service')]
    public function supprimerService(
        int $id,
        ServiceRepository $serviceRepo,
        EntityManagerInterface $entityManager,
        RendezVousRepository $rdvRepo
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');

        $service = $serviceRepo->find($id);

        if (!$service) {
            $this->addFlash('danger', 'Service introuvable.');
            return $this->redirectToRoute('super_admin_services');
        }

        try {
            // Vérifier si le service a des rendez-vous associés
            $rendezVous = $rdvRepo->findBy(['service' => $service]);
            $nbRdv = count($rendezVous);
            
            // Marquer le service pour suppression (CASCADE supprimera automatiquement les rendez-vous associés)
            $entityManager->remove($service);
            
            // flush() supprime physiquement le service de la base de données
            $entityManager->flush();

            if ($nbRdv > 0) {
                $this->addFlash('warning', 'Service supprimé avec succès. ' . $nbRdv . ' rendez-vous associé(s) ont également été supprimé(s) de la base de données.');
            } else {
                $this->addFlash('warning', 'Service supprimé avec succès de la base de données.');
            }
        } catch (\Exception $e) {
            $this->addFlash('danger', 'Une erreur est survenue lors de la suppression : ' . $e->getMessage());
        }

        return $this->redirectToRoute('super_admin_services');
    }

    #[Route('/rapports', name: 'super_admin_rapports')]
    public function rapports(\App\Repository\MessageRepository $messageRepo, RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        $messages = $messageRepo->findAllMessages();
        $unreadCount = count($messageRepo->findUnreadMessages());
        
        // Statistiques mensuelles (mois actuel)
        $today = new \DateTime();
        $startOfMonth = new \DateTime($today->format('Y-m-01'));
        $endOfMonth = new \DateTime($today->format('Y-m-t 23:59:59'));
        
        // Récupérer tous les RDV du mois
        $rdvMois = $rdvRepo->createQueryBuilder('r')
            ->where('r.dateRdv BETWEEN :start AND :end')
            ->setParameter('start', $startOfMonth)
            ->setParameter('end', $endOfMonth)
            ->getQuery()
            ->getResult();
        
        $stats = [
            'total' => count($rdvMois),
            'confirmes' => count(array_filter($rdvMois, function($r) { return $r->getStatut() === 'confirmé'; })),
            'termines' => count(array_filter($rdvMois, function($r) { return $r->getStatut() === 'terminé'; })),
            'annules' => count(array_filter($rdvMois, function($r) { return $r->getStatut() === 'annulé'; })),
            'en_attente' => count(array_filter($rdvMois, function($r) { return $r->getStatut() === 'en_attente'; })),
        ];
        
        // Services les plus demandés
        $servicesCount = [];
        foreach ($rdvMois as $rdv) {
            $service = $rdv->getService();
            if ($service) {
                $nom = $service->getNom();
                $servicesCount[$nom] = ($servicesCount[$nom] ?? 0) + 1;
            }
        }
        arsort($servicesCount);
        $servicesPopulaires = array_slice($servicesCount, 0, 5);
        
        return $this->render('super_admin/rapports.html.twig', [
            'message' => 'Rapports et analyses',
            'messages' => $messages,
            'unreadCount' => $unreadCount,
            'stats' => $stats,
            'servicesPopulaires' => $servicesPopulaires,
        ]);
    }

    #[Route('/parametres', name: 'super_admin_parametres')]
    public function parametres(Request $request): Response
    {
            $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
            
            // 1. Création manuelle du formulaire
            $form = $this->createFormBuilder()
                ->add('nomCabinet', TextType::class, [
                    'label' => 'Nom du cabinet',
                    'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Cabinet Ophtalmo Vision']
                ])
                ->add('adresse', TextType::class, [
                    'label' => 'Adresse',
                    'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: 123 Rue de la Vue, Manouba']
                ])
                ->add('telephone', TelType::class, [
                    'label' => 'Téléphone',
                    'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: +216 71 000 000']
                ])
                ->add('emailContact', EmailType::class, [
                    'label' => 'Email de contact',
                    'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: contact@cabinet.tn']
                ])
                ->add('horaires', TextareaType::class, [
                    'label' => 'Horaires d\'ouverture',
                    'attr' => ['class' => 'form-control', 'rows' => 4, 'placeholder' => "Lun-Ven: 08:00 - 17:00\nSam: 08:00 - 12:00"]
                ])
                ->add('priseRdvEnLigne', CheckboxType::class, [
                    'label' => 'Activer la prise de rendez-vous en ligne',
                    'required' => false,
                    'attr' => ['class' => 'form-check-input']
                ])
                ->getForm();

            // 2. Traitement de la soumission
            $form->handleRequest($request);
            if ($form->isSubmitted() && $form->isValid()) {
                // Ici vous pouvez sauvegarder les données (ex: dans une table Configuration)
                $this->addFlash('success', 'Paramètres mis à jour avec succès !');
                return $this->redirectToRoute('super_admin_parametres');
            }

            // 3. Passage de la variable 'form' à Twig
            return $this->render('super_admin/parametres.html.twig', [
                'message' => 'Paramètres du cabinet',
                'form' => $form->createView(), // C'est cette ligne qui corrige votre erreur
            ]);
    }
}