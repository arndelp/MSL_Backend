<?php

namespace App\Orders\Application\UseCase;

use App\Books\Domain\Repository\BookRepositoryInterface;
use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;
use App\Enum\ShippingMethod;
use InvalidArgumentException;
use DomainException;

class GetShippingOptions
{
    // Poids forfaitaire de l'emballage ajouté à chaque colis.
    // Ce poids est exprimé en grammes et ajouté une seule fois par vendeur.
    private function calculatePackagingWeight(int $itemsWeight): int
    {
        if ($itemsWeight <= 500) {
            return 300;
        } elseif ($itemsWeight <= 1000) {
            return 400;
        } elseif ($itemsWeight <= 2000) {
            return 500;
        }

        return 500;
    }

    public function __construct(
        // Permet de récupérer les livres en base de données.
        private BookRepositoryInterface $bookRepository,

        // Permet de récupérer les tarifs de livraison selon
        // le transporteur et le poids du colis.
        private ShippingRateRepositoryInterface $shippingRateRepository
    ) {
    }

    /**
     * Calcule les options de livraison disponibles
     * pour chaque vendeur présent dans le panier.
     *
     * Les données reçues depuis React sont :
     *
     * [
     *     ['bookId' => 12, 'quantity' => 2],
     *     ['bookId' => 15, 'quantity' => 1]
     * ]
     *
     * @param array $items Articles du panier avec leurs quantités.
     *
     * @return array Options de livraison regroupées par vendeur.
     */
    public function execute(array $items): array
    {
        // ÉTAPE 1 : Vérification du panier.
        // On ne peut pas calculer de livraison si aucun article
        // n'est présent dans le panier.
        if (empty($items)) {
            throw new InvalidArgumentException(
                'Le panier est vide.'
            );
        }

        // ÉTAPE 2 : Récupération des identifiants des livres.
        // On vérifie également que chaque identifiant et quantité
        // sont des valeurs strictement positives.
        $bookIds = [];

        foreach ($items as $item) {
            $bookId = (int) ($item['bookId'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($bookId <= 0 || $quantity <= 0) {
                throw new InvalidArgumentException(
                    'Un livre ou une quantité est invalide.'
                );
            }

            // On conserve les identifiants pour effectuer
            // une seule récupération des livres en base.
            $bookIds[] = $bookId;
        }

        // ÉTAPE 3 : Récupération des livres.
        // Le repository retourne les entités Book correspondant
        // aux identifiants transmis.
        $books = $this->bookRepository->findByIds($bookIds);

        // ÉTAPE 4 : Association des quantités aux identifiants.
        // On crée un tableau associatif pour retrouver facilement
        // la quantité commandée à partir de l'identifiant du livre.
        //
        // Exemple :
        // $quantities = [
        //     12 => 2,
        //     15 => 1
        // ];
        $quantities = [];

        foreach ($items as $item) {
            $bookId = (int) $item['bookId'];

            // Si un même livre apparaît plusieurs fois dans le panier,
            // on additionne ses quantités.
            $quantities[$bookId] =
                ($quantities[$bookId] ?? 0)
                + (int) $item['quantity'];
        }

        // ÉTAPE 5 : Regroupement des livres par vendeur.
        // Chaque livre appartient à un vendeur (User).
        // On utilise son identifiant comme clé du tableau $sellers.
        $sellers = [];

        foreach ($books as $book) {

            // Identifiant du livre.
            $bookId = $book->getId();

            // Récupération du vendeur associé au livre.
            $seller = $book->getUser();

            // Un livre doit obligatoirement avoir un vendeur.
            if (!$seller) {
                throw new DomainException(
                    "Le livre {$bookId} n'a pas de vendeur."
                );
            }

            // Récupération du poids unitaire du livre en grammes.
            $weight = $book->getWeight();

            // Le poids doit être renseigné et strictement positif.
            if ($weight === null || $weight <= 0) {
                throw new DomainException(
                    "Le poids du livre {$bookId} est invalide."
                );
            }

            // Identifiant du vendeur.
            $sellerId = $seller->getId();

            // Quantité commandée pour ce livre.
            $quantity = $quantities[$bookId] ?? 0;

            // Si le vendeur n'existe pas encore dans notre tableau,
            // on initialise ses informations.
            if (!isset($sellers[$sellerId])) {
                $sellers[$sellerId] = [
                    'sellerId' => $sellerId,

                    // On conserve temporairement l'entité User
                    // pour consulter ses transporteurs autorisés.
                    'seller' => $seller,

                    // Accumulateur du poids total des livres.
                    'booksWeight' => 0,

                    // Liste des livres appartenant à ce vendeur.
                    'items' => [],
                ];
            }

            // Calcul du poids total des livres de ce vendeur.
            // Poids unitaire multiplié par la quantité commandée.
            $sellers[$sellerId]['booksWeight'] +=
                $weight * $quantity;

            // Conservation de l'identifiant et de la quantité
            // pour pouvoir afficher les articles du colis dans React.
            $sellers[$sellerId]['items'][] = [
                'bookId' => $bookId,
                'quantity' => $quantity,
            ];
        }

        // ÉTAPE 6 : Vérification de l'existence de tous les livres.
        // Si le nombre de livres récupérés ne correspond pas au nombre
        // d'identifiants uniques demandés, certains livres sont absents.
        if (count($books) !== count(array_unique($bookIds))) {
            throw new DomainException(
                'Un ou plusieurs livres sont introuvables.'
            );
        }

        // ÉTAPE 7 : Calcul des options de livraison par vendeur.
        $result = [];

        foreach ($sellers as $sellerData) {

            // Récupération de l'entité User du vendeur.
            $seller = $sellerData['seller'];

            // Calcul du poids du colis :
            // poids de tous les livres + poids de l'emballage.
            // L'emballage est ajouté une seule fois par vendeur.
            $booksWeight = $sellerData['booksWeight'];

            $packagingWeight = $this->calculatePackagingWeight($booksWeight);

            $totalWeight = $booksWeight + $packagingWeight;

            // Tableau qui contiendra les transporteurs disponibles
            // et leurs tarifs pour ce vendeur.
            $options = [];

            // RECHERCHE DU TARIF COLISSIMO.
            // On vérifie d'abord si le vendeur propose ce transporteur.
            if ($seller->getColissimoEnabled()) {

                // Recherche du tarif correspondant au poids total
                // du colis dans la grille tarifaire.
                $rate = $this->shippingRateRepository
                    ->findRateForWeight(
                        ShippingMethod::COLISSIMO_HOME,
                        $totalWeight
                    );

                // Si une tranche tarifaire existe, on ajoute
                // cette option au tableau des livraisons disponibles.
                if ($rate !== null) {
                    $options[] = [
                        'method' => ShippingMethod::COLISSIMO_HOME->value,
                        'price' => $rate->getPrice(),
                        'weight' => $totalWeight,
                    ];
                }
            }

            // RECHERCHE DU TARIF MONDIAL RELAY.
            // Même principe que Colissimo.
            if ($seller->getMondialRelayEnabled()) {

                // Recherche du tarif correspondant au poids du colis.
                $rate = $this->shippingRateRepository
                    ->findRateForWeight(
                        ShippingMethod::MONDIAL_RELAY,
                        $totalWeight
                    );

                // Si un tarif existe, on ajoute cette option.
                if ($rate !== null) {
                    $options[] = [
                        'method' => ShippingMethod::MONDIAL_RELAY->value,
                        'price' => $rate->getPrice(),
                        'weight' => $totalWeight,
                    ];
                }
            }

            // ÉTAPE 8 : Construction du résultat pour React.
            // Chaque vendeur reçoit :
            // - Son identifiant.
            // - Le poids total de son colis.
            // - La liste des livres et leurs quantités.
            // - Les options de livraison disponibles et leurs tarifs.
            $result[] = [
                'sellerId' => $sellerData['sellerId'],
                'itemsWeight' => $sellerData['booksWeight'],
                'totalWeight' => $totalWeight,
                'items' => $sellerData['items'],
                'options' => $options,
            ];
        }

        // Retourne toutes les options de livraison regroupées par vendeur.
        return $result;
    }
}
