<?php

namespace App\SellerPayments\UI\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class RefundFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('totalRefundAmount', MoneyType::class, [
                'label' => 'Montant total à rembourser',
                'currency' => 'EUR',
                'divisor' => 100,
            ])
            
            ->add('sellerRefundAmount', MoneyType::class, [
                'label' => 'Part du vendeur',
                'currency' => 'EUR',
                'divisor' => 100,
            ])

            ->add('commissionRefundAmount', MoneyType::class, [
                'label' => 'Part de la commission MSL',
                'currency' => 'EUR',
                'divisor' => 100,
            ])

            ->add('platformContribution', MoneyType::class, [
                'label' => 'Contribution de MSL',
                'currency' => 'EUR',
                'divisor' => 100,
            ])     
            
            ->add('Envoyer', SubmitType::class) 
            ;
    }
}