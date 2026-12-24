<?php

namespace App\SellerPayments\UI\Controller;

use App\SellerPayments\Application\UseCase\FindSPBySellerAndStatusShipped;
use App\SellerPayments\Application\UseCase\FindSPBySellerAndStatusDelivered;
use App\SellerPayments\Application\UseCase\FindSPBySellerAndStatusConfirmed;
use App\SellerPayments\Application\UseCase\FindSPBySellerAndStatusWaitingConfirmation;
use App\SellerPayments\Application\UseCase\FindSPByBuyerAndStatusDelivered;
use App\Users\Domain\Entity\User;
use App\BackUsers\Domain\Entity\BackUser;
use App\SellerPayments\Domain\Repository\SellerPaymentRepositoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\SellerPayments\Application\UseCase\GetSellerPayment;
use App\SellerPayments\Application\UseCase\FindSPById;
use App\SellerPayments\Application\UseCase\ToBeShipped;
use App\SellerPayments\Application\UseCase\NewSendConfirmationMail;
use App\SellerPayments\Application\DTO\ShipmentAddressDTO;
use App\SellerPayments\Application\UseCase\FindSPByOrderAndSeller;
use App\SellerPayments\Application\UseCase\RecordShipmentAddress;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\SellerPayments\Application\UseCase\RecordShipmentRelayAddress;
use App\SellerPayments\Application\DTO\ShipmentRelayAddressDTO;
use Psr\Log\LoggerInterface;
use App\Enum\ShippingMethod;
use App\SellerPayments\Application\UseCase\RecordShipmentShippingMethod;
use App\Orders\Application\UseCase\GetShippingOptions;



final class SellerPaymentController extends AbstractController
{
    public function __construct(
        private Security $security,
        private FindSPBySellerAndStatusDelivered $findSPByStatusandSellerDelivered,
        private FindSPBySellerAndStatusShipped $findSPByStatusandSellerShipped,
        private FindSPBySellerAndStatusConfirmed $findSPByStatusandSellerConfirmed,
        private FindSPBySellerAndStatusWaitingConfirmation $findSPByStatusandSellerWaitingConfirmation,
        private GetSellerPayment $getSellerPayment,
        private FindSPByBuyerAndStatusDelivered $findSPByBuyerAndStatusDelivered,
        private FindSPById $findSPById,
        private ToBeShipped $toBeShipped,
        private NewSendConfirmationMail $newSendConfirmationMail,

    ) {}

    public function findSellerPaymentBySellerWaitingConfirmation(): JsonResponse
    {
        $seller = $this->security->getUser();

        if (!$seller instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $data = $this->findSPByStatusandSellerWaitingConfirmation->execute($seller);

        return $this->json($data);
    }

    public function findSellerPaymentBySellerConfirmed(): JsonResponse
    {
        $seller = $this->security->getUser();

        if (!$seller instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $data = $this->findSPByStatusandSellerConfirmed->execute($seller);

        return $this->json($data);
    }

    public function findSellerPaymentBySellerShipped(): JsonResponse
    {
        $seller = $this->security->getUser();

        if (!$seller instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $data = $this->findSPByStatusandSellerShipped->execute($seller);

        return $this->json($data);
    }

    public function findSellerPaymentBySellerDelivered(): JsonResponse
    {
        $seller = $this->security->getUser();

        if (!$seller instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $data = $this->findSPByStatusandSellerDelivered->execute($seller);

        return $this->json($data);
    }

    public function checkConfirmationToken(
        int $id,
        Request $request,
        SellerPaymentRepositoryInterface $orderItemRepository
    ): JsonResponse {
        $confirmationToken = $request->query->get('confirmationToken');

        if (!$confirmationToken) {
            return new JsonResponse([
                'valid' => false,
                'error' => 'Token manquant'
            ], 400);
        }

        $orderItem = $orderItemRepository->findConfirmationTokenById($id, $confirmationToken);

        if (!$orderItem) {
            return new JsonResponse([
                'valid' => false,
                'error' => 'Token invalide ou expiré'
            ], 400);
        }

        return new JsonResponse([
            'valid' => true
        ]);
    }    

    public function findSellerPaymentDetails( int $id, SellerPaymentRepositoryInterface $sellerPayment): JsonResponse
    {
        $buyer = $this->security->getUser();

        if (!$buyer instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authertifié'], 401);
        }

        $data = $this->findSPById->execute($id);

        return $this->json($data);
    }

    public function findSellerPaymentByBuyerDelivered(): JsonResponse
    {
        $buyer = $this->security->getUser();

       

        if (!$buyer instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $data = $this->findSPByBuyerAndStatusDelivered->execute($buyer);

       

        return $this->json($data);
    }


    public function details(GetSellerPayment $getSellerPayment, int $id): Response
    {
        $user = $this->security->getUser();

        if (!$user instanceof BackUser) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $sellerPayment = $getSellerPayment->execute($id);

        if(!$sellerPayment) {
            $this->addFlash(type: 'error', message: 'Aucun paiement vendeur trouvé');
            return $this->redirectToRoute('orders.list.alls');
        }

        return $this->render('@SellerPayments/details.html.twig', ['sellerPayment' => $sellerPayment]);
    }

    public function findSellerPaymentByIdForRefund(string $sellerPaymentId): JsonResponse
    {
        
        $seller = $this->security->getUser();

        if (!$seller instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $sellerPaymentId= (int) $sellerPaymentId;

        $data = $this->findSPById->execute($sellerPaymentId);

        return $this->json($data);
    }   

    public function sendNewConfirmationMail(GetSellerPayment $getSellerPayment, string $id): Response
    {
        $user = $this->security->getUser();

        if (!$user instanceof BackUser) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }

        $sellerPayment = $getSellerPayment->execute($id);

        if(!$sellerPayment) {
            $this->addFlash(type: 'error', message: 'Aucun paiement vendeur trouvé');
            return $this->redirectToRoute('orders.list.alls');
        }

        $newMail = $this->newSendConfirmationMail->execute($sellerPayment);

        $this->addFlash(type: 'success', message: 'email(s) envoyé(s) avec succès');

        return $this->redirectToRoute('orders.list.alls');

    }

    public function recordShipmentAddress(
        FindSPByOrderAndSeller $getSellerPaymentByOrderAndSeller, 
        string $orderId, 
        string $sellerId,         
        Request $request,        
        RecordShipmentAddress $recordShipmentAddress, 
        ValidatorInterface $validator, 
        ): Response
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }
        $sellerPayment = $getSellerPaymentByOrderAndSeller->execute($orderId, $sellerId);

        if(!$sellerPayment) {
            $this->addFlash(type: 'error', message: 'Aucun paiement vendeur trouvé');
            return $this->redirectToRoute('orders.list.alls');
        }

        if ($user->getId() !== $sellerPayment->getOrder()->getUserId()->getId()) {
            return new JsonResponse(['error' => 'Vous ne pouvez pas modifier cette commande'], 403);
        }

        $shipment = $sellerPayment->getShipment();

        if(!$shipment) {
            $shipment = new Shipment();
            $shipment->setSellerPayment($sellerPayment);
                   
            $sellerPayment->setShipment($shipment);

            $shipment->setCreatedAt(
                new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
            );
            $shipment->setUpdatedAt(
                new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
            );
            $shipment->setShippingStatus(ShippingStatus::CREATED);
        }

        $data = $request->toArray(); //Récupération des données envoyé par réact

        $dto = new ShipmentAddressDTO(
            shipping_lastname: $data['shipping_lastname'] ?? $user->getLastName() ?? null,
            shipping_firstname: $data['shipping_firstname'] ?? $user->getFirstName() ?? null,            
            shipping_phone_number: $data['shipping_phone_number'] ?? $user->getPhone() ?? null,
            shipping_address_line_1: $data['shipping_address_line_1'] ?? null,
            shipping_address_line_2: $data['shipping_address_line_2'] ?? null,
            shipping_postal_code: $data['shipping_postal_code'] ?? null,
            shipping_city: $data['shipping_city'] ?? null,
            shipping_country: $data['shipping_country'] ?? "FR", 
        );

         // Validation du DTO complet
        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            return new Response('Données invalides: ' . (string) $errors, 400);
        }

        try {
            $recordShipmentAddress->execute($shipment, $dto);
        }catch (\Exception $e) {
            $logger->error('Erreur lors de l\'enregistrement de la commande', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return new Response('Erreur lors de l\'enregistrement de la commande', 500);
        }

        $sellerPayment->setUpdatedAt(
            new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
        );

        return new JsonResponse([
            'success' => true,
            'message' => 'Adresse du colis enregistrée avec succès',
        ]);
    }

    public function recordShipmentRelayAddress(
        FindSPByOrderAndSeller $getSellerPaymentByOrderAndSeller, 
        string $orderId, 
        string $sellerId,         
        Request $request,        
        RecordShipmentRelayAddress $recordShipmentRelayAddress, 
        ValidatorInterface $validator, 
        LoggerInterface $logger,

        ): Response
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }
        $sellerPayment = $getSellerPaymentByOrderAndSeller->execute($orderId, $sellerId);

        if(!$sellerPayment) {
            $this->addFlash(type: 'error', message: 'Aucun paiement vendeur trouvé');
            return $this->redirectToRoute('orders.list.alls');
        }

        if ($user->getId() !== $sellerPayment->getOrder()->getUserId()->getId()) {
            return new JsonResponse(['error' => 'Vous ne pouvez pas modifier cette commande'], 403);
        }

        $shipment = $sellerPayment->getShipment();

        if(!$shipment) {
            $shipment = new Shipment();
            $shipment->setSellerPayment($sellerPayment);
                   
            $sellerPayment->setShipment($shipment);

            $shipment->setCreatedAt(
                new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
            );
            $shipment->setUpdatedAt(
                new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
            );
            $shipment->setShippingStatus(ShippingStatus::CREATED);
        }

        $data = $request->toArray(); //Récupération des données envoyé par réact

        $dto = new ShipmentRelayAddressDTO(
            shipping_lastname: $data['shipping_lastname'] ?? $user->getLastName() ?? null,
            shipping_firstname: $data['shipping_firstname'] ?? $user->getFirstName() ?? null,            
            shipping_phone_number: $data['shipping_phone_number'] ?? $user->getPhone() ?? null,
            relay_point_code: $data['relay_point_code'] ?? null,
            relay_point_name: $data['relay_point_name'] ?? null,
            relay_point_address: $data['relay_point_address'] ?? null,
            relay_point_postal_code: $data['relay_point_postal_code'] ?? null,
            relay_point_city: $data['relay_point_city'] ?? null,
            relay_point_country: $data['relay_point_country'] ?? 'FR',
        );

         // Validation du DTO complet
        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            return new Response('Données invalides: ' . (string) $errors, 400);
        }

        try {
            $recordShipmentRelayAddress->execute($shipment, $dto);
        }catch (\Exception $e) {
            $logger->error('Erreur lors de l\'enregistrement de la commande', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return new Response('Erreur lors de l\'enregistrement de la commande', 500);
        }

        $sellerPayment->setUpdatedAt(
            new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
        );

        return new JsonResponse([
            'success' => true,
            'message' => 'Adresse du colis enregistrée avec succès',
        ]);
    }

   public function setShippingMethod(
        FindSPByOrderAndSeller $getSellerPaymentByOrderAndSeller,
        GetShippingOptions $getShippingOptions,
        RecordShipmentShippingMethod $recordShipmentShippingMethod,
        Request $request,
    ) {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return new JsonResponse([
                'error' => 'Utilisateur non authentifié',
            ], 401);
        }

        // Récupération des données envoyées par React.
        $data = json_decode($request->getContent(), true);

        if (
            !is_array($data)
            || empty($data['orderId'])
            || !isset($data['selectedShipping'])
            || !is_array($data['selectedShipping'])
            || empty($data['selectedShipping'])
        ) {
            return new JsonResponse([
                'error' => 'Données de livraison invalides.',
            ], 400);
        }

        $orderId = (int) $data['orderId'];
        $selectedShipping = $data['selectedShipping'];

        foreach ($selectedShipping as $sellerId => $method) {

            $sellerId = (int) $sellerId;

            // Vérification de la méthode de livraison.
            if (!is_string($method)) {
                return new JsonResponse([
                    'error' => 'Méthode de livraison invalide.',
                ], 400);
            }

            try {
                $shippingMethod = ShippingMethod::from($method);
            } catch (\ValueError $e) {
                return new JsonResponse([
                    'error' => 'Méthode de livraison invalide.',
                ], 400);
            }

            // Récupération du paiement vendeur lié à cette commande.
            $sellerPayment = $getSellerPaymentByOrderAndSeller->execute(
                $orderId,
                $sellerId
            );

            if (!$sellerPayment) {
                return new JsonResponse([
                    'error' => 'Aucun paiement vendeur trouvé.',
                ], 404);
            }

            // Vérification que la commande appartient bien à l'utilisateur.
            if (
                $user->getId()
                !== $sellerPayment->getOrder()->getUserId()->getId()
            ) {
                return new JsonResponse([
                    'error' => 'Vous ne pouvez pas modifier cette commande.',
                ], 403);
            }

            // Récupération du Shipment associé au SellerPayment.
            $shipment = $sellerPayment->getShipment();

            if (!$shipment) {
                return new JsonResponse([
                    'error' => 'Aucune expédition associée à ce paiement vendeur.',
                ], 404);
            }

            // Construction de la liste des livres et quantités
            // appartenant à ce vendeur dans cette commande.
            $items = [];

            foreach ($sellerPayment->getOrderItems() as $orderItem) {
                $items[] = [
                    'bookId' => $orderItem->getBook()->getId(),
                    'quantity' => $orderItem->getQuantity(),
                ];
            }

            if (empty($items)) {
                return new JsonResponse([
                    'error' => 'Aucun article trouvé pour ce vendeur.',
                ], 400);
            }

            // Recalcul des options de livraison côté serveur.
            try {
                $shippingOptions = $getShippingOptions->execute($items);
            } catch (\InvalidArgumentException | \DomainException $e) {
                return new JsonResponse([
                    'error' => $e->getMessage(),
                ], 400);
            }

            // GetShippingOptions retourne un tableau regroupé par vendeur.
            // Ici, nous avons transmis uniquement les articles
            // de ce SellerPayment : nous recherchons donc son vendeur.
            $sellerOptions = null;

            foreach ($shippingOptions as $option) {
                if ((int) $option['sellerId'] === $sellerId) {
                    $sellerOptions = $option;
                    break;
                }
            }

            if (!$sellerOptions) {
                return new JsonResponse([
                    'error' => 'Impossible de calculer les options de livraison.',
                ], 400);
            }

            // Recherche du tarif correspondant à la méthode choisie.
            $selectedOption = null;

            foreach ($sellerOptions['options'] as $option) {
                if ($option['method'] === $shippingMethod->value) {
                    $selectedOption = $option;
                    break;
                }
            }

            if (!$selectedOption) {
                return new JsonResponse([
                    'error' => 'Cette méthode de livraison n’est pas disponible pour ce vendeur.',
                ], 400);
            }

            // Enregistrement du choix et des données calculées en BDD.
            $recordShipmentShippingMethod->execute(
                $shipment,
                $shippingMethod,
                $sellerOptions['itemsWeight'],
                $sellerOptions['totalWeight'],
                (int) $selectedOption['price']
            );
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Livraison mise à jour avec succès.',
        ]);
}

        

        
}
