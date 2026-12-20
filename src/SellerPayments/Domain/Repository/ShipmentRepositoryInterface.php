<?php

namespace App\SellerPayments\Domain\Repository;

use App\SellerPayments\Domain\Entity\Shipment;


interface ShipmentRepositoryInterface 
{
    public function save(Shipment $shipment): void;

    


}