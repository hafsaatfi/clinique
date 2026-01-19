<?php

namespace App\Form;

use App\Entity\Specialite;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserCreationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email'
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom'
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom'
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'Rôle',
                'choices' => [
                    'Patient' => 'ROLE_USER',
                    'Médecin' => 'ROLE_MEDECIN',
                    'Administrateur' => 'ROLE_ADMIN'
                ],
                'multiple' => false,
                'expanded' => false, // Changed from true to false to use select instead of radio buttons
                'mapped' => false,
                'attr' => ['class' => 'form-select']
            ])
            ->add('specialite', EntityType::class, [
                'class' => Specialite::class,
                'choice_label' => 'nom',
                'label' => 'Spécialité médicale',
                'placeholder' => 'Choisissez une spécialité',
                'required' => false, // Sera rendu requis côté client si ROLE_MEDECIN
                'attr' => ['class' => 'form-select'],
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'required' => false, // Le mot de passe n'est pas obligatoire lors de l'édition
            ]);

        // Validation personnalisée pour rendre spécialité obligatoire si ROLE_MEDECIN
        $builder->addEventListener(
            FormEvents::POST_SUBMIT,
            function (FormEvent $event) {
                $form = $event->getForm();
                $user = $event->getData();

                $selectedRole = $form->get('roles')->getData();
                if ($user && $selectedRole === 'ROLE_MEDECIN' && !$user->getSpecialite()) {
                    $form->get('specialite')->addError(new \Symfony\Component\Form\FormError('La spécialité est obligatoire pour les médecins.'));
                }
            }
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}