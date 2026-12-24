<?php

namespace App\Orders\UI\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Orders\Application\UseCase\RecordOrderByApi;
use Symfony\Component\HttpFoundation\Response;
use App\Orders\Application\DTO\OrderDTO;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Users\Domain\Entity\User;
use App\Orders\Application\UseCase\GetOrder;
use App\Orders\Application\UseCase\GetOrderItem;
use App\Orders\Application\UseCase\DeleteOrder;
use App\Orders\Application\UseCase\GetPaginatedOrder;
use App\Orders\Application\UseCase\RecordDraftHomeAddressShipment;
use App\Orders\Application\UseCase\RecordDraftRelayAddressShipment;
use App\Orders\Application\DTO\OrderHomeAddressDTO;
use App\Orders\Application\DTO\OrderRelayAddressDTO;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use App\Enum\OrderStatus;
use App\Enum\ShippingMethod;


final class OrderController extends AbstractController
{
    public function recordOrder(
        Request $request,
        LoggerInterface $logger,
        ValidatorInterface $validator,
        RecordOrderByApi $recordOrderByApi,
    ): Response
    {
        $user = $this->getUser();

            if (!$user instanceof User) {
                return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
            }  

        $data = json_decode($request->getContent(), true);

            if (!$data) {
                return new Response('Données reçues vides', 400);
            }

            if (empty($data['order_items'])) {
                return new Response("La commande doit contenir au moins un article.", 400);
            }

        // Normalisation des items
        foreach ($data['order_items'] as &$item) {

            if (isset($item['id']) && !isset($item['book_id'])) {
                $item['book_id'] = $item['id'];
            }
            
        }

        $dto = new OrderDTO(                       
            order_items: $data['order_items']
        );

        // Validation du DTO complet
        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            return new Response('Données invalides: ' . (string) $errors, 400);
        }

        try {

            $result = $recordOrderByApi->execute($dto);
            
        } catch (\Exception $e) {
            $logger->error('Erreur lors de l\'enregistrement de la commande', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return new Response('Erreur lors de l\'enregistrement de la commande', 500);
        }

       return new JsonResponse([
            'id' => $result ->getId(),
            'success' => true,
            'message' => 'Commande enregistrée avec succès',
        ], 201);
    }

// BackOffice



    public function indexAlls(
        GetPaginatedOrder $getPaginatedOrder,
        int $page,
        int $nbre
        ): Response
    {
        $result = $getPaginatedOrder->execute($page, $nbre);

        return $this->render('@Orders/index.html.twig', [
            'orders' => $result['orders'],
            'isPaginated' => true,
            'nbrePage' => $result['nbrePage'],
            'page' => $result['currentPage'],
            'nbre' => $nbre
        ]);

    }

    public function deleteOrder(
        DeleteOrder $deleteOrder,
        GetOrder $getOrder,
        int $id
    ): Response {
        $order = $getOrder->execute($id);

        if ($order) {
            $deleteOrder->execute($id);


        $this->addFlash('success', "La commande a été supprimée avec succès");
        } else {
            $this->addFlash('error', "Commande inexistante");
           
        }
        return $this->redirectToRoute('orders.list.alls');
    }

    public function details(GetOrder $getOrder, int $id): Response
    {
        $order = $getOrder->execute($id);

         //si l'id n'existe pas
        if(!$order){ 
            //message flash
            $this->addFlash(type: 'error', message: "Il n'y a pas de message"); 
            return $this->redirectToRoute('orders.list.alls');      
        }
        //si l'id existe       
        
        return $this->render('@Orders/details.html.twig', ['order' => $order]);     
    }

    public function detailsOrderItem(GetOrderItem $getOrderItem, int $id): Response
    {
        $orderItem = $getOrderItem->execute($id);

        //si l'id n'existe pas
        if(!$orderItem){ 
            //message flash
            $this->addFlash(type: 'error', message: "orderItem introuvable"); 
            return $this->redirectToRoute('orders.list.alls');      
        }
        //si l'id existe       

        return $this->render('@Orders/orderItem.details.html.twig', ['orderItem' => $orderItem]);     
    }

    public function recordDraftHomeAddressShipment(
        GetOrder $getOrder, 
        RecordDraftHomeAddressShipment $recordDraftHomeAddressShipment, 
        ValidatorInterface $validator,
        string $id, 
        Request $request
    ): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        
        
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return new Response('Données reçues invalides', 400);
        }

        $orderHomeAddressDTO = new OrderHomeAddressDTO(               
            shipping_lastname: $user->getLastName() ?? null,
            shipping_firstname: $user->getFirstName() ?? null,
            shipping_phone_number: $user->getPhone()  ?? null,
            shipping_address_line_1: $data['shipping_address_line_1'] ?? null,
            shipping_address_line_2: $data['shipping_address_line_2'] ?? null,
            shipping_postal_code: $data['shipping_postal_code'] ?? null,
            shipping_city: $data['shipping_city'] ?? null,
            shipping_country: $data['shipping_country'] ?? "FR",
        );
            
            // Validation du DTO complet
        $errors = $validator->validate($orderHomeAddressDTO);
        if (count($errors) > 0) {
            return new Response('Données invalides: ' . (string) $errors, 400);
        }

        $id = (int) $id;

        // Récupération de la commande
        $order = $getOrder->execute($id);

        if (!$order) {
            return new Response('Commande non trouvée', 500);
        }
        // Vérifiaction que le User est bien le titulaire de la commande
        if ($order->getUserId()->getId() !== $user->getId()) {
             throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette  commande.'
            );
        }

        if ($order->getStatus() !== OrderStatus::PENDING_PAYMENT) {
            throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette commande.'
            );
        }

        try {
            $recordDraftHomeAddressShipment->execute($order, $orderHomeAddressDTO);

        } catch (\Exception $e) {
            return new Response("Erreur lors de l'enregistrement de l'adresse de livraison",500); 
        }

        return new JsonResponse([
            'success' => true,
        ], 200);
            
    }

    public function getOrderAddress(int $orderId, GetOrder $getOrder): JsonResponse 
    {

        $user = $this->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        $order = $getOrder->execute($orderId);

        if (!$order) {
            return new JsonResponse([
                'error' => 'Commande non trouvée',
            ], 404);
        }

        // Vérifiaction que le User est bien le titulaire de la commande
        if ($order->getUserId()->getId() !== $user->getId()) {
             throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette  commande.'
            );
        }

        $addresses = [];

        foreach ($order->getSellerPayments() as $sellerPayment) {

            $shipment = $sellerPayment->getShipment();

            // Par défaut, on utilise l'adresse de Order
            $address = [
                'shipping_firstname' => $order->getShippingFirstname(),
                'shipping_lastname' => $order->getShippingLastname(),
                'shipping_address_line_1' => $order->getShippingAddressLine1(),
                'shipping_address_line_2' => $order->getShippingAddressLine2(),
                'shipping_postal_code' => $order->getShippingPostalCode(),
                'shipping_city' => $order->getShippingCity(),
                'shipping_country' => $order->getShippingCountry(),
                'shipping_phone_number' => $order->getShippingPhoneNumber(),
            ];

            // Si Shipment possède une adresse, elle remplace celle de Order
            if ($shipment && $shipment->hasShippingAddress()) {
                $address = [
                    'shipping_firstname' => $shipment->getShippingFirstname(),
                    'shipping_lastname' => $shipment->getShippingLastname(),
                    'shipping_address_line_1' => $shipment->getShippingAddressLine1(),
                    'shipping_address_line_2' => $shipment->getShippingAddressLine2(),
                    'shipping_postal_code' => $shipment->getShippingPostalCode(),
                    'shipping_city' => $shipment->getShippingCity(),
                    'shipping_country' => $shipment->getShippingCountry(),
                    'shipping_phone_number' => $shipment->getShippingPhoneNumber(),
                ];
            }

            $addresses[$sellerPayment->getSeller()->getId()] = $address;
        }

        return $this->json([
            'id' => $order->getId(),
            'addresses' => $addresses,
        ]);
    }

    public function recordDraftRelayAddressShipment(
        GetOrder $getOrder, 
        RecordDraftRelayAddressShipment $recordDraftRelayAddressShipment, 
        ValidatorInterface $validator,
        string $id, 
        LoggerInterface $logger,
        Request $request
    ): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        
        
        $data = json_decode($request->getContent(), true);

      

        if (!is_array($data)) {
            return new Response('Données reçues invalides', 400);
        }

        $orderRelayAddressDTO = new OrderRelayAddressDTO(               
            shipping_lastname: $user->getLastName() ?? null,
            shipping_firstname: $user->getFirstName() ?? null,
            shipping_phone_number: $user->getPhone()  ?? null,
            relay_point_code: $data['relay_point_code'] ?? null,
            relay_point_name: $data['relay_point_name'] ?? null,
            relay_point_address: $data['relay_point_address'] ?? null,
            relay_point_postal_code: $data['relay_point_postal_code'] ?? null,
            relay_point_city: $data['relay_point_city'] ?? null,
            relay_point_country: $data['relay_point_country'] ?? 'FR',
        );
            
            // Validation du DTO complet
        $errors = $validator->validate($orderRelayAddressDTO);
        if (count($errors) > 0) {
            return new Response('Données invalides: ' . (string) $errors, 400);
        }

        $id = (int) $id;

        // Récupération de la commande
        $order = $getOrder->execute($id);

        if (!$order) {
            return new Response('Commande non trouvée', 500);
        }
        // Vérifiaction que le User est bien le titulaire de la commande
        if ($order->getUserId()->getId() !== $user->getId()) {
             throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette  commande.'
            );
        }

        if ($order->getStatus() !== OrderStatus::PENDING_PAYMENT) {
            throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette commande.'
            );
        }

        try {
            $recordDraftRelayAddressShipment->execute($order, $orderRelayAddressDTO);

        } catch (\Throwable $e) {
            $logger->error('Erreur enregistrement point relais', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return new JsonResponse([
                'error' => "Erreur lors de l'enregistrement du point relais."
            ], 500);
        }

        return new JsonResponse([
            'success' => true,
        ], 200);
            
    }

    public function getOrderRelayAddress(int $orderId, GetOrder $getOrder): JsonResponse 
    {

        $user = $this->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        $order = $getOrder->execute($orderId);

        if (!$order) {
            return new JsonResponse([
                'error' => 'Commande non trouvée',
            ], 404);
        }

        // Vérifiaction que le User est bien le titulaire de la commande
        if ($order->getUserId()->getId() !== $user->getId()) {
             throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette  commande.'
            );
        }

        $relayAddresses = []; 

        foreach ($order->getSellerPayments() as $sellerPayment) {

            $shipment = $sellerPayment->getShipment();

            // Par défaut, on utilise l'adresse de Order
            $relayAddress = [
                'shipping_firstname' => $order->getShippingFirstname(),
                'shipping_lastname' => $order->getShippingLastname(),
                'relay_point_name' => $order->getRelayPointName(),
                'relay_point_address' => $order->getRelayPointAddress(),
                'relay_point_postal_code' => $order->getRelayPointPostalCode(),
                'relay_point_city' => $order->getRelayPointCity(),
                'relay_point_country' => $order->getRelayPointCountry(),
                
            ];

            // Si Shipment possède une adresse, elle remplace celle de Order
            if ($shipment && $shipment->hasRelayShippingAddress()) {
                $relayAddress = [
                    'shipping_firstname' => $shipment->getShippingFirstname(),
                    'shipping_lastname' => $shipment->getShippingLastname(),
                    'relay_point_name' => $shipment->getRelayPointName(),
                    'relay_point_address' => $shipment->getRelayPointAddress(),
                    'relay_point_postal_code' => $shipment->getRelayPointPostalCode(),
                    'relay_point_city' => $shipment->getRelayPointCity(),
                    'relay_point_country' => $shipment->getRelayPointCountry(),
                    
                ];
            }

            $relayAddresses[$sellerPayment->getSeller()->getId()] = $relayAddress;
        }

        return $this->json([
            'id' => $order->getId(),
            'relayAddresses' => $relayAddresses,
        ]);
    }

    public function getOrderSummary(int $orderId, GetOrder $getOrder): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        // Récupération de la commande
        $order = $getOrder->execute($orderId);

        if (!$order) {
            return new Response('Commande non trouvée', 404);
        }
        // Vérifiaction que le User est bien le titulaire de la commande
        if ($order->getUserId()->getId() !== $user->getId()) {
             throw new AccessDeniedException(
                'Vous ne pouvez pas modifier cette  commande.'
            );
        }

        $sellerPayments = [];

        foreach ($order->getSellerPayments() as $sellerPayment) {            

            $shipment = $sellerPayment->getShipment();

            if (!$shipment) {
                continue;
            }

            $shippingMethod= $shipment->getShippingMethodSelected();

            $shippingAddress = [];

            if ($shippingMethod === ShippingMethod::COLISSIMO_HOME){
                $shippingAddress = [
                    'shipping_firstname' => $order->getShippingFirstname(),
                    'shipping_lastname' => $order->getShippingLastname(),
                    'shipping_address_line_1' => $order->getShippingAddressLine1(),
                    'shipping_address_line_2' => $order->getShippingAddressLine2(),
                    'shipping_postal_code' => $order->getShippingPostalCode(),
                    'shipping_city' => $order->getShippingCity(),
                    'shipping_country' => $order->getShippingCountry(),
                    'shipping_phone_number' => $order->getShippingPhoneNumber(), 
                                  
                ];

                if ($shipment && $shipment->hasShippingAddress()) {
                    $shippingAddress = [
                        'shipping_firstname' => $shipment->getShippingFirstname(),
                        'shipping_lastname' => $shipment->getShippingLastname(),
                        'shipping_address_line_1' => $shipment->getShippingAddressLine1(),
                        'shipping_address_line_2' => $shipment->getShippingAddressLine2(),
                        'shipping_postal_code' => $shipment->getShippingPostalCode(),
                        'shipping_city' => $shipment->getShippingCity(),
                        'shipping_country' => $shipment->getShippingCountry(),
                        'shipping_phone_number' => $shipment->getShippingPhoneNumber(),
                    ];
                }
            }

            if ($shippingMethod === ShippingMethod::MONDIAL_RELAY) {
                $shippingAddress = [
                    'shipping_firstname' => $order->getShippingFirstname(),
                    'shipping_lastname' => $order->getShippingLastname(),     
                    'shipping_phone_number' => $order->getShippingPhoneNumber(),                    
                    'relay_point_name' => $order->getRelayPointName(),
                    'relay_point_address' => $order->getRelayPointAddress(),
                    'relay_point_postal_code' => $order->getRelayPointPostalCode(),
                    'relay_point_city' => $order->getRelayPointCity(),
                    'relay_point_country' => $order->getRelayPointCountry(),
                ];

                if ($shipment && $shipment->hasRelayShippingAddress()) {
                    $shippingAddress = [
                    'shipping_firstname' => $shipment->getShippingFirstname(),
                    'shipping_lastname' => $shipment->getShippingLastname(),
                    'shipping_phone_number' => $shipment->getShippingPhoneNumber(),
                    'relay_point_name' => $shipment->getRelayPointName(),
                    'relay_point_address' => $shipment->getRelayPointAddress(),
                    'relay_point_postal_code' => $shipment->getRelayPointPostalCode(),
                    'relay_point_city' => $shipment->getRelayPointCity(),
                    'relay_point_country' => $shipment->getRelayPointCountry(),
                    ];
                }
            }

            // Récupération des articles du vendeur
            $items = [];

            foreach ($sellerPayment->getOrderItems() as $orderItem) {

                $book = $orderItem->getBook();

                $items[] = [
                    'bookId' => $book->getId(),
                    'title' => $book->getTitle(),
                    'authorName' => $book->getAuthorName(),
                    'coverUrl' => $book->getCoverUrl(),
                    'quantity' => $orderItem->getQuantity(),
                    'price' => $orderItem->getUnitPrice(),
                    'format' => $book->getFormat()->value,
                    
                ];
            }

            $sellerPayments[] = [
                'id' => $sellerPayment -> getId(),
                'sellerId' => $sellerPayment->getSeller()->getId(),
                'items' => $items,
                'shippingMethod' => $sellerPayment->getShipment()->getShippingMethodSelected(),
                'shippingAddress' => $shippingAddress,
                'totalAmount' => $sellerPayment->getTotalAmount(),
                'shippingCost' => $sellerPayment->getShipment()->getShippingCost(),
            ];
            
       

        }
        return
            $this->json([
                'id' => $order->getId(),
                'totalAmount' => $order->getTotalAmount(),
                'sellerPayments' => $sellerPayments,
            ]);
        
    }

}      
    

