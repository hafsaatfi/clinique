<?php

namespace App\Form;

use App\Entity\Disponibilite;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DisponibiliteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('jourSemaine', null, ['attr' => ['readonly' => true]]) // On ne change pas le nom du jour
            ->add('heureDebut', null, ['widget' => 'single_text'])
            ->add('heureFin', null, ['widget' => 'single_text'])
            ->add('quotaMax', null, [
                'label' => 'Nombre max de patients',
                'attr' => ['min' => 1, 'max' => 50]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Disponibilite::class,
        ]);
    }
}
