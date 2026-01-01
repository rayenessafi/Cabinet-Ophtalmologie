<?php
// mon-projet/src/Controller/AdminController.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Service;
use App\Entity\RendezVous;
use App\Form\AdminUserType;
use App\Form\ServiceType;
use App\Form\RendezVousType;
use App\Repository\UserRepository;
use App\Repository\ServiceRepository;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Statistiques
        $userRepo = $this->getDoctrine()->getRepository(User::class);
        $allUsers = $userRepo->findAll();
        $patients = array_filter($allUsers, function ($user) {
            return in_array('ROLE_PATIENT', $user->getRoles());
        });

        $stats = [
            'patients' => count($patients),
            'rdv_aujourdhui' => $rdvRepo->countRendezVousAujourdhui(),
            'rdv_attente' => $rdvRepo->count(['statut' => 'en_attente']),
            'rdv_confirme' => $rdvRepo->count(['statut' => 'confirmé']),
        ];

        // Rendez-vous du jour
        $rdvAujourdhui = $rdvRepo->findByDate(new \DateTime());

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'rdvAujourdhui' => $rdvAujourdhui,
        ]);
    }

    #[Route('/utilisateurs', name: 'admin_users')]
    public function utilisateurs(UserRepository $userRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $users = $userRepo->findAllOrdered();

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/utilisateur/nouveau', name: 'admin_nouvel_utilisateur')]
    public function nouvelUtilisateur(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $user = new User();
        $form = $this->createForm(AdminUserType::class, $user, ['is_new' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Encoder le mot de passe
            if ($form->has('plainPassword')) {
                $user->setPassword(
                    $passwordHasher->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );
            }

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur créé avec succès !');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/nouvel_utilisateur.html.twig', [
            'form' => $form->createView(),
        ]);
    }


    #[Route('/utilisateur/{id}/editer', name: 'admin_editer_utilisateur')]
    public function editerUtilisateur(
        int $id,
        UserRepository $userRepository,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $user = $userRepository->find($id);
        if (!$user) {
            throw $this->createNotFoundException('Utilisateur non trouvé');
        }

        $form = $this->createForm(AdminUserType::class, $user, ['is_new' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->has('plainPassword') && $form->get('plainPassword')->getData()) {
                $user->setPassword(
                    $passwordHasher->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );
            }

            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur mis à jour avec succès !');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/nouvel_utilisateur.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/utilisateur/{id}/supprimer', name: 'admin_supprimer_utilisateur')]
    public function supprimerUtilisateur(
        User $user,
        RendezVousRepository $rendezVousRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN'); // Seul le médecin peut supprimer

        // ❌ Empêcher la suppression de soi-même
        if ($user->getId() === $this->getUser()->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
            if ($this->isGranted('ROLE_SUPER_ADMIN')) {
                return $this->redirectToRoute('super_admin_gestion_admin');
            }
            return $this->redirectToRoute('admin_users');
        }

        // 🔒 BLOQUER LA SUPPRESSION SI DES RDV EXISTENT
        $rendezVousCount = $rendezVousRepository->count(['patient' => $user]);

        if ($rendezVousCount > 0) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer ce patient : des rendez-vous existent.'
            );

            if ($this->isGranted('ROLE_SUPER_ADMIN')) {
                return $this->redirectToRoute('super_admin_gestion_admin');
            }
            return $this->redirectToRoute('admin_users');
        }

        // ✅ SUPPRESSION AUTORISÉE
        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('warning', 'Utilisateur supprimé avec succès.');

        if ($this->isGranted('ROLE_SUPER_ADMIN')) {
            return $this->redirectToRoute('super_admin_gestion_admin');
        }
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/services', name: 'admin_services')]
    public function services(ServiceRepository $serviceRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $services = $serviceRepo->findAllActive();

        return $this->render('admin/services.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/service/nouveau', name: 'admin_nouveau_service')]
    #[Route('/service/{id}/editer', name: 'admin_editer_service')]
    public function nouveauService(
        Request $request,
        EntityManagerInterface $entityManager,
        ?Service $service = null
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $isNew = $service === null;
        if ($isNew) {
            $service = new Service();
        }

        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // IMPORTANT : Si c'est un nouveau service, il faut faire persist()
            if ($isNew) {
                $entityManager->persist($service);
            }
            
            // flush() enregistre physiquement les données dans la base de données
            $entityManager->flush();

            $this->addFlash('success', $isNew ? 'Service créé avec succès !' : 'Service modifié avec succès !');
            return $this->redirectToRoute('admin_services');
        }

        return $this->render('admin/nouveau_service.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }

    #[Route('/service/{id}/supprimer', name: 'admin_supprimer_service')]
    public function supprimerService(
        int $id,
        ServiceRepository $serviceRepo,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $service = $serviceRepo->find($id);

        if (!$service) {
            $this->addFlash('danger', 'Service introuvable.');
            return $this->redirectToRoute('admin_services');
        }
        

        

        // Maintenant que la base de données est à jour (CASCADE), 
        // cette ligne ne provoquera plus d'erreur.
        $entityManager->remove($service);
        $entityManager->flush();

        $this->addFlash('warning', 'Service et rendez-vous associés supprimés.');
        return $this->redirectToRoute('admin_services');
    }

    #[Route('/prestations', name: 'admin_prestations')]
    public function prestations(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Dans un cas réel, vous auriez une entité Prestation
        $prestations = [
            ['id' => 1, 'nom' => 'Consultation générale', 'prix' => '80€'],
            ['id' => 2, 'nom' => 'Examen de la vue', 'prix' => '120€'],
            ['id' => 3, 'nom' => 'Suivi post-opératoire', 'prix' => '60€'],
        ];

        return $this->render('admin/prestations.html.twig', [
            'prestations' => $prestations,
        ]);
    }

    #[Route('/admin/rendez-vous', name: 'admin_rdv')]
    public function rendezVous(RendezVousRepository $repository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/rendez_vous.html.twig', [
            'rendezVous' => $repository->findAll(),
        ]);
    }

    #[Route('/rendez-vous/{id}', name: 'admin_rdv_consulter', methods: ['GET'])]
    public function consulterRdv(
        int $id,
        RendezVousRepository $repository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $rendezVous = $repository->find($id);

        if (!$rendezVous) {
            throw $this->createNotFoundException('Rendez-vous introuvable');
        }

        return $this->render('admin/rendez-vous/consulter_rdv.html.twig', [
            'rdv' => $rendezVous,
        ]);
    }


    #[Route('/rendez-vous/{id}/edit', name: 'admin_rdv_edit', methods: ['GET', 'POST'])]
    public function editerRdv(
    Request $request,
    int $id,
    RendezVousRepository $repository,
    ServiceRepository $serviceRepo, // 1. Injectez le repository des services
    EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $rendezVous = $repository->find($id);
        if (!$rendezVous) {
            throw $this->createNotFoundException('Rendez-vous introuvable');
        }

        // 2. Récupérez les services (Consultation générale, Examen de la vue, etc.)
        $services = $serviceRepo->findAll(); 

        // 3. Passez la liste au formulaire via l'option 'services'
        $form = $this->createForm(RendezVousType::class, $rendezVous, [
            'services' => $services
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Rendez-vous modifié avec succès');
            return $this->redirectToRoute('admin_rdv');
        }

        return $this->render('admin/rendez-vous/edit_rdv.html.twig', [
            'form' => $form->createView(),
            'rdv' => $rendezVous,
        ]);
    }

    #[Route('/rendez-vous/{id}/delete', name: 'admin_rdv_supprimer', methods: ['POST'])]
    public function supprimerRdv(
        Request $request,
        int $id,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $rendezVous = $entityManager->getRepository(RendezVous::class)->find($id);

        if (!$rendezVous) {
            throw $this->createNotFoundException('Rendez-vous introuvable');
        }

        if ($this->isCsrfTokenValid('delete_rdv_' . $rendezVous->getId(), $request->request->get('_token'))) {
            $entityManager->remove($rendezVous);
            $entityManager->flush();

            $this->addFlash('warning', 'Rendez-vous supprimé avec succès');
        }

        return $this->redirectToRoute('admin_rdv');
    }

}