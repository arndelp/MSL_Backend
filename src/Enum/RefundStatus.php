<?php

namespace App\Enum;

enum RefundStatus: string
{
    case CREATED = 'CREATED'; //Demande enregistrée
    case CONFIRMED = 'CONFIRMED'; //Acceptée par MSL
    case REJECTED = 'REJECTED'; //Refusée par MSL
    case PROCESSING = 'PROCESSING'; //En cours de traitement stripe
    case SUCCEEDED = 'SUCCEEDED'; // 	Remboursement effectué
    case FAILED = 'FAILED'; //Echec stripe
    case CANCELLED = 'CANCELLED'; //Annulée avant traitement
       
}

