<?php
// mon-projet/src/Controller/PatientController.php
namespace App\Controller;
use App\Entity\User;
use App\Form\UserType;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Form\RendezVousType;
use App\Repository\RendezVousRepository;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
#[Route('/patient')]
class PatientController extends AbstractController
{
    #[Route('/dashboard', name: 'patient_dashboard')]
    public function dashboard(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $user = $this->getUser();

        // Rendez-vous à venir
        $rdvAVenir = $rdvRepo->findRendezVousAVenir($user);

        // Rendez-vous passés
        $rdvPasses = $rdvRepo->findRendezVousPasses($user);

        return $this->render('patient/dashboard.html.twig', [
            'user' => $user,
            'rdvAVenir' => $rdvAVenir,
            'rdvPasses' => $rdvPasses,
            'rdvAujourdhui' => $rdvRepo->count(['patient' => $user, 'dateRdv' => new \DateTime()]),
        ]);
    }

    #[Route('/rendez-vous', name: 'patient_rendez_vous')]
    public function rendezVous(RendezVousRepository $rdvRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $user = $this->getUser();
        $rendezVous = $rdvRepo->findByPatient($user);

        return $this->render('patient/rendez_vous.html.twig', [
            'rendezVous' => $rendezVous,
        ]);
    }

    #[Route('/rendez-vous/nouveau', name: 'patient_nouveau_rdv')]
    public function nouveauRendezVous(
        Request $request,
        EntityManagerInterface $entityManager,
        ServiceRepository $serviceRepo
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $rendezVous = new RendezVous();
        $rendezVous->setPatient($this->getUser());
        $rendezVous->setStatut(RendezVous::STATUT_ATTENTE);

        // Filtrer les services par nom
        $servicesDisponibles = $serviceRepo->findByNoms([
            'Consultation générale',
            'Examen de routine des yeux',
            'Examen de la vue',
            'Suivi post-opératoire',
            'Diagnostic spécialisé',
            'Contrôle annuel'
        ]);

        $form = $this->createForm(RendezVousType::class, $rendezVous, [
            'services' => $servicesDisponibles,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Attribution automatique d'un médecin
            $medecin = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => 'medecin@ophthalmologiste.com']);

            $rendezVous->setMedecin($medecin);

            $entityManager->persist($rendezVous);
            $entityManager->flush();

            // Notification (optionnelle)
            // $this->emailService->sendAppointmentConfirmation($rendezVous);

            $this->addFlash(
                'success',
                'Rendez-vous créé avec succès ! Vous recevrez une confirmation par email.'
            );

            return $this->redirectToRoute('patient_rendez_vous');
        }

        return $this->render('patient/nouveau_rdv.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/rendez-vous/{id}/annuler', name: 'patient_annuler_rdv')]
    public function annulerRendezVous(
        #[MapEntity] RendezVous $rendezVous,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        if ($rendezVous->getPatient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès non autorisé.');
        }

        if ($rendezVous->getStatut() === RendezVous::STATUT_ANNULE) {
            $this->addFlash('warning', 'Ce rendez-vous est déjà annulé.');
            return $this->redirectToRoute('patient_rendez_vous');
        }

        if ($rendezVous->getStatut() === RendezVous::STATUT_TERMINE) {
            $this->addFlash('warning', 'Ce rendez-vous est déjà terminé.');
            return $this->redirectToRoute('patient_rendez_vous');
        }

        $rendezVous->setStatut(RendezVous::STATUT_ANNULE);
        $entityManager->flush();

        $this->addFlash('success', 'Rendez-vous annulé avec succès.');

        return $this->redirectToRoute('patient_rendez_vous');
    }

    #[Route('/profil', name: 'patient_profil')]
    public function profil(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $user = $this->getUser();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Profil mis à jour avec succès !');
            return $this->redirectToRoute('patient_profil');
        }

        return $this->render('patient/profil.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/upload-photo', name: 'patient_upload_photo', methods: ['POST'])]
    public function uploadPhoto(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $file = $request->files->get('photo');
        if (!$file) {
            $this->addFlash('error', 'Aucun fichier sélectionné');
            return $this->redirectToRoute('patient_profil');
        }

        // Validation du fichier
        $maxSize = 2 * 1024 * 1024; // 2MB
        if ($file->getSize() > $maxSize) {
            $this->addFlash('error', 'La taille du fichier dépasse 2MB');
            return $this->redirectToRoute('patient_profil');
        }

        $mimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file->getMimeType(), $mimeTypes)) {
            $this->addFlash('error', 'Format de fichier non autorisé');
            return $this->redirectToRoute('patient_profil');
        }

        try {
            // Générer un nom unique
            $filename = uniqid() . '.' . $file->guessExtension();
            
            // Créer le répertoire s'il n'existe pas
            $uploadDir = 'uploads/profils';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Déplacer le fichier
            $file->move($uploadDir, $filename);

            // Supprimer l'ancienne photo si elle existe
            $user = $this->getUser();
            if ($user->getPhoto() && file_exists($uploadDir . '/' . $user->getPhoto())) {
                unlink($uploadDir . '/' . $user->getPhoto());
            }

            // Mettre à jour l'utilisateur
            $user->setPhoto($filename);
            $entityManager->flush();

            $this->addFlash('success', 'Photo de profil téléchargée avec succès !');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors du téléchargement : ' . $e->getMessage());
        }

        return $this->redirectToRoute('patient_profil');
    }

    #[Route('/delete-photo', name: 'patient_delete_photo', methods: ['POST'])]
    public function deletePhoto(
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PATIENT');

        $user = $this->getUser();
        $uploadDir = 'uploads/profils';

        if ($user->getPhoto() && file_exists($uploadDir . '/' . $user->getPhoto())) {
            unlink($uploadDir . '/' . $user->getPhoto());
        }

        $user->setPhoto(null);
        $entityManager->flush();

        $this->addFlash('success', 'Photo de profil supprimée avec succès !');
        return $this->redirectToRoute('patient_profil');
    }
}