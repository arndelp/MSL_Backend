<?php

namespace App\SellerPayments\UI\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\SellerPayments\Application\DTO\ShippingRateDTO;
use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;
use App\SellerPayments\Application\Mapper\ShippingRateMapper;
use App\SellerPayments\Domain\Entity\ShippingRate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\SellerPayments\UI\Form\ShippingRateFormType;
use App\SellerPayments\Application\UseCase\SaveShippingRate;
use App\SellerPayments\Application\UseCase\DeleteShippingRate;


class ShippingRateController extends AbstractController
{
    private ShippingRateRepositoryInterface $shippingRateRepository;

    public function __construct(ShippingRateRepositoryInterface $shippingRateRepository)
    {
        $this->shippingRateRepository = $shippingRateRepository;
    }

    // Liste de tous les frais de livraison
    public function listAlls()
    {
        $shippingRates = $this->shippingRateRepository->findAll();

        return $this->render('@SellerPayments\allShippingRates.html.twig', [
            'shippingRates' => $shippingRates,
        ]);
       
    }

    //Création / Mise à jour d'un frais de livraison
    public function edit(?ShippingRate $shippingRate,Request $request,ShippingRateDTO $dto, ShippingRateMapper $shippingRateMapper, SaveShippingRate $saveShippingRate ): Response
    {
        // Si l'ID est présent, on récupère le frais de livraison existant
        $new = false;

        if (!$shippingRate) {
            $new = true;
            $dto = new ShippingRateDTO();
        } else {
            $dto = $shippingRateMapper->toDTO($shippingRate);
        }

         //Création du formulaire avec les données de $dto (contenant le shippingRate ou rien)
        $form = $this->createForm(ShippingRateFormType::class, $dto);

        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {

        $dto = $form->getData();

        $saveShippingRate->execute($dto, $new);

         if($new) {
                $message = " a été ajouté avec succès";
            } else {
                $message = " a été mis à jour avec succès";
            }
            $this->addFlash(type: 'success', message: "Le frais de livraison". $message);
            // Redirection vers la liste des sponsors
            return $this->redirectToRoute('shipping_rates.list');
        } else {
            //Sinon on affiche le formulaire à corriger  (alias pour twig et l'architecture en couche)
            return $this->render('@SellerPayments/editShippingRate.html.twig', [
                'form' => $form->createView()
            ]);
        } 
    }

    public function delete(int $id, DeleteShippingRate $deleteShippingRate): Response
    {
        if ($id) {
            $deleteShippingRate->execute($id);

            $this->addFlash(type: 'success', message: "Le frais de livraison a été supprimé avec succès");
        } else {
            $this->addFlash(type: 'error', message: "Le frais de livraison n'a pas pu être supprimé");          
        }

        return $this->redirectToRoute('shipping_rates.list');
    }
}
