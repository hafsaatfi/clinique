<?php

namespace App\Form;

use App\Entity\RendezVous;
use App\Entity\Specialite;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RendezVousType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('specialite', EntityType::class, [
                'class' => Specialite::class,
                'choice_label' => function (Specialite $specialite) {
                    $hasMedecins = $specialite->getMedecins()->count() > 0;
                    $indicator = $hasMedecins ? '✓ ' : '✗ ';
                    return $indicator . $specialite->getNom();
                },
                'label' => 'Spécialité médicale',
                'placeholder' => 'Choisissez une spécialité',
                'required' => true,
                'mapped' => false, // Ne pas mapper vers l'entité RendezVous
                'attr' => ['class' => 'form-select'],
            ])
            ->add('dateHeure', null, [
                'widget' => 'single_text',
                'label' => 'Date et Heure Souhaitées',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('commentaire', null, [
                'label' => 'Motif ou message (optionnel)',
                'attr' => ['class' => 'form-control'],
            ]);

        // Ajouter un écouteur d'événement pour filtrer les médecins par spécialité
        $builder->get('specialite')->addEventListener(
            FormEvents::POST_SUBMIT,
            function (FormEvent $event) {
                $form = $event->getForm()->getParent();
                $specialite = $event->getForm()->getData();

                $this->addMedecinField($form, $specialite);
            }
        );

        // Si on édite un rendez-vous existant, pré-remplir le champ médecin et spécialité
        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            function (FormEvent $event) {
                $rendezVous = $event->getData();
                $form = $event->getForm();

                if ($rendezVous && $rendezVous->getMedecin()) {
                    $specialite = $rendezVous->getMedecin()->getSpecialite();
                    // Pré-remplir le champ spécialité
                    $form->get('specialite')->setData($specialite);
                    $this->addMedecinField($form, $specialite);
                } else {
                    $this->addMedecinField($form, null);
                }
            }
        );
    }

    private function addMedecinField(FormInterface $form, ?Specialite $specialite = null): void
    {
        $medecins = null === $specialite ? [] : $specialite->getMedecins();

        $form->add('medecin', EntityType::class, [
            'class' => User::class,
            'choices' => $medecins,
            'choice_label' => function (User $user) {
                $nomComplet = $user->getNom() . ' ' . $user->getPrenom();
                return $nomComplet;
            },
            'label' => 'Médecin',
            'placeholder' => $specialite ? 'Choisissez un médecin' : 'Sélectionnez d\'abord une spécialité',
            'required' => true,
            'attr' => ['class' => 'form-select'],
            'disabled' => null === $specialite,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RendezVous::class,
        ]);
    }
}
