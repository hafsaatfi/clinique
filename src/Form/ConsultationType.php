<?php

namespace App\Form;

use App\Entity\Consultation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConsultationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('notes', null, [
                'label' => 'Observations cliniques',
                'attr' => ['rows' => 5, 'placeholder' => 'Ex: Symptômes, diagnostic...']
            ])
            ->add('prescription', null, [
                'label' => 'Prescription (Ordonnance)',
                'attr' => ['rows' => 3, 'placeholder' => 'Ex: Paracétamol 1g, 3x/jour...']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Consultation::class,
        ]);
    }
}
