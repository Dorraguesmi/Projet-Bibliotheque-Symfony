<?php

namespace App\Controller\Etudiant;

use App\Entity\User;
use App\Form\InscriptionType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        UserRepository $userRepository
    ): Response {
        // Déjà connecté : pas besoin de s'inscrire
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(InscriptionType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $email = mb_strtolower(trim($data['email']));

            if ($userRepository->findOneBy(['email' => $email])) {
                $form->get('email')->addError(new FormError('Un compte existe déjà avec cet e-mail.'));
            } else {
                $user = new User();
                $user->setEmail($email)
                    ->setNom($data['nom'])
                    ->setRoles(['ROLE_ETUDIANT']);
                $user->setPassword($hasher->hashPassword($user, $data['plainPassword']));

                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Compte créé avec succès. Vous pouvez vous connecter.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('etudiant/registration/register.html.twig', [
            'form' => $form,
        ]);
    }
}
