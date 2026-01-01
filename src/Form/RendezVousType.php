<?php
// mon-projet/src/Form/RendezVousType.php
namespace App\Form;

use App\Entity\RendezVous;
use App\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;

class RendezVousType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $services = $options['services'] ?? [];
        
        $builder
            ->add('service', EntityType::class, [
                'label' => 'Service',
                'class' => Service::class,
                'choices' => $services,  // Utiliser la variable vérifiée
                'choice_label' => 'nom',
                'placeholder' => '-- Choisir un service --',
                'attr' => ['class' => 'form-select'],
                'required' => true,
            ])
            ->add('dateRdv', DateType::class, [
                'label' => 'Date',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control datepicker'],
                'required' => true,
                'constraints' => [
                    new GreaterThanOrEqual([
                        'value' => 'today',
                        'message' => 'La date doit être aujourd\'hui ou dans le futur',
                    ]),
                ],
            ])
            ->add('heureRdv', TimeType::class, [
                'label' => 'Heure',
                'widget' => 'choice',
                'hours' => range(8, 18),
                'minutes' => [0, 15, 30, 45],
                'attr' => ['class' => 'form-control'],
                'required' => true,
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes (optionnel)',
                'attr' => ['class' => 'form-control', 'rows' => 3],
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RendezVous::class,
            'services' => [],
        ]);
        
        $resolver->setAllowedTypes('services', 'array');
    }
}