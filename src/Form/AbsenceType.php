<?php

namespace App\Form;

use App\Entity\Absence;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AbsenceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['is_admin']) {
            $builder->add('medecin', EntityType::class, [
                'class' => User::class,
                'choice_label' => function(User $user) {
                    return $user->getNom() . ' ' . $user->getPrenom();
                },
                'label' => 'Médecin',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Sélectionnez un médecin',
                'query_builder' => function($er) {
                    return $er->createQueryBuilder('u')
                        ->where('u.specialite IS NOT NULL')
                        ->orderBy('u.nom', 'ASC');
                },
            ]);
        }

        $builder
            ->add('dateDebut', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de début',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dateFin', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de fin',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type d\'absence',
                'choices' => [
                    'Congé annuel' => 'congé_annuel',
                    'Congé maladie' => 'congé_maladie',
                    'Formation' => 'formation',
                    'Congé parental' => 'congé_parental',
                    'Congé sans solde' => 'congé_sans_solde',
                    'Récupération' => 'récupération',
                    'Congé exceptionnel' => 'congé_exceptionnel',
                    'Congé maternité' => 'congé_maternité',
                    'Congé paternité' => 'congé_paternité',
                    'Arrêt maladie' => 'arrêt_maladie',
                    'Consultation médicale' => 'consultation_médicale',
                    'Congé sabbatique' => 'congé_sabbatique',
                    'Congé d\'adoption' => 'congé_adoption',
                    'Congé de deuil' => 'congé_deuil',
                    'Congé pour mariage' => 'congé_mariage',
                    'Congé pour naissance' => 'congé_naissance',
                    'Congé pour déménagement' => 'congé_déménagement',
                    'Congé pour événement familial' => 'congé_événement_familial',
                    'Grève' => 'grève',
                    'Mise à pied' => 'mise_à_pied',
                    'Licenciement' => 'licenciement',
                    'Démission' => 'démission',
                    'Retraite' => 'retraite',
                    'Invalidité' => 'invalidité',
                    'Accident du travail' => 'accident_travail',
                    'Maladie professionnelle' => 'maladie_professionnelle',
                    'Non justifié' => 'non_justifié',
                    'Autre' => 'autre',
                ],
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Sélectionnez le type d\'absence',
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire (optionnel)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Ajoutez un commentaire si nécessaire...'
                ],
            ]);

        // Le champ statut n'est visible que pour les admins
        if ($options['is_admin']) {
            $builder->add('statut', ChoiceType::class, [
                'label' => 'Statut de la demande',
                'choices' => [
                    'En attente' => Absence::STATUT_EN_ATTENTE,
                    'Approuvée' => Absence::STATUT_APPROUVEE,
                    'Rejetée' => Absence::STATUT_REJETEE,
                ],
                'attr' => ['class' => 'form-control'],
                'required' => true,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Absence::class,
            'is_admin' => false,
        ]);
    }
}
