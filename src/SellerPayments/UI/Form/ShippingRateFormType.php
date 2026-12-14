<?php

namespace App\SellerPayments\UI\Form;


use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\SellerPayments\Application\DTO\ShippingRateDTO;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class ShippingRateFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('shippingMethod', ChoiceType::class, [
                'label' => 'Méthode d\'expédition',
                'choices' => [
                    'Colissimo à domicile' => 'colissimo_home',
                    'Mondial Relay' => 'mondial_relay',
                ],
            ])
            ->add('minWeight', IntegerType::class, [
                'label' => 'Poids minimum (en grammes)',
            ])
            ->add('maxWeight', IntegerType::class, [
                'label' => 'Poids maximum (en grammes)',
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix (en euros)',
                'currency' => 'EUR',
                'divisor' => 100,
            ])
            ->add('Envoyer', SubmitType::class)   
            
            ;
    }
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ShippingRateDTO::class,
        ]);
    }
}

