<?php

namespace App\SellerPayments\Domain\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Users\Domain\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\SellerPayments\Infrastructure\Repository\RefundRepository;
use App\Enum\RefundReason;
use App\Enum\RefundStatus;
use App\Enum\RefundType;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\SellerPayments\Domain\Entity\Claim;

#[ApiResource(
    operations: [
        new Get(
            security: "is_granted('ROLE_ADMIN') or object.getCreatedBy() == user"
        ),
        new GetCollection(
            security: "is_granted('ROLE_ADMIN')"
        ),       
    ],
    normalizationContext: [
        'groups' => ['refund:read']
    ]
)]
#[ORM\Entity(repositoryClass: RefundRepository::class)]
class Refund
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length:40)]
    private ?string $paymentNumber = null;

    #[ORM\Column(type: Types::BIGINT)]
    private ?string $amount= null;

    #[ORM\Column(enumType: RefundReason::class)]
    private ?RefundReason $reason = null;

    #[ORM\Column(enumType: RefundType::class)]
    private ?RefundType $type = null;

    #[ORM\Column(length:255, nullable:true)]
    private ?string $stripeRefundId = null;

    #[ORM\Column(length:255, nullable:true)]
    private ?string $stripeTransferReversalId = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'refunds')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\ManyToOne(inversedBy: 'refunds')]
    #[ORM\JoinColumn(nullable: false)]                     
    private ?SellerPayment $sellerPayment = null;  

    #[ORM\Column(enumType: RefundStatus::class)]
    private ?RefundStatus $status = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adminComment = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?string $totalRefundAmount = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?string $sellerRefundAmount = null;   

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?string $shippingRefundAmount = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?string $platformContribution = null;

    #[ORM\ManyToOne(inversedBy: 'refunds')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Claim $claim = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $processingStartedAt = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $processingToken = null;

   
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('Europe/Paris')
        );

        $this->status = RefundStatus::CREATED;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }   

    public function getPaymentNumber(): ?string
    {
        return $this->paymentNumber;
    }

    public function setPaymentNumber(string $paymentNumber): static
    {
        $this->paymentNumber = $paymentNumber;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getReason(): ?RefundReason
    {
        return $this->reason;
    }

    public function setReason(RefundReason $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

     public function getType(): ?RefundType
    {
        return $this->type;
    }

    public function setType(RefundType $type) : static
    {
        $this->type = $type;

        return $this;
    }

    public function getStripeRefundId(): ?string
    {
        return $this->stripeRefundId;
    }

    public function setStripeRefundId(?string $stripeRefundId): static
    {
        $this->stripeRefundId = $stripeRefundId;

        return $this;
    }

    public function getStripeTransferReversalId(): ?string
    {
        return $this->stripeTransferReversalId;
    }

    public function setStripeTransferReversalId(?string $stripeTransferReversalId): static
    {
        $this->stripeTransferReversalId = $stripeTransferReversalId;

        return $this;
    }

   

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }       

    public function getSellerPayment(): ?SellerPayment
    {
        return $this->sellerPayment;
    }

    public function setSellerPayment(?SellerPayment $sellerPayment): static
    {
        $this->sellerPayment = $sellerPayment;

        return $this;
    }

    public function getClaim(): ?Claim
    {
        return $this->claim;
    }

    public function setClaim(?Claim $claim): static
    {
        $this->claim = $claim;

        return $this;
    }

    public function getStatus(): ?RefundStatus
    {
        return $this->status;
    }

    public function setStatus(RefundStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }

    public function setProcessedAt(?\DateTimeImmutable $processedAt): static
    {
        $this->processedAt = $processedAt;

        return $this;
    }

    public function getAdminComment(): ?string
    {
        return $this->adminComment;
    }    

    public function setAdminComment(?string $adminComment): static
    {
        $this->adminComment = $adminComment;

        return $this;
    }

    public function getTotalRefundAmount(): ?string
    {
        return $this->totalRefundAmount;
    }

    
    public function setTotalRefundAmount(?string $totalRefundAmount): static
    {
        $this->totalRefundAmount = $totalRefundAmount;

        return $this;
    }

   
    public function getSellerRefundAmount(): ?string
    {
        return $this->sellerRefundAmount;
    }

    
    public function setSellerRefundAmount(?string $sellerRefundAmount): static
    {
        $this->sellerRefundAmount = $sellerRefundAmount;

        return $this;
    }  
  

    public function getShippingRefundAmount(): ?string
    {
        return $this->shippingRefundAmount;
    }

   
    public function setShippingRefundAmount(?string $shippingRefundAmount): static
    {
        $this->shippingRefundAmount = $shippingRefundAmount;

        return $this;
    }

    
    public function getPlatformContribution(): ?string
    {
        return $this->platformContribution;
    }

   
    public function setPlatformContribution(?string $platformContribution): static
    {
        $this->platformContribution = $platformContribution;

        return $this;
    }
   
    public function getProcessingStartedAt(): ?\DateTimeImmutable
    {
        return $this->processingStartedAt;
    }

    public function setProcessingStartedAt(
        ?\DateTimeImmutable $processingStartedAt
    ): static {
        $this->processingStartedAt = $processingStartedAt;

        return $this;
    }

    public function getProcessingToken(): ?string
    {
        return $this->processingToken;
    }

    public function setProcessingToken(?string $processingToken): static
    {
        $this->processingToken = $processingToken;

        return $this;
    }
   
}