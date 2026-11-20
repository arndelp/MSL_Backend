<?php

namespace App\BackUsers\Domain\Entity;

use App\BackUsers\Infrastructure\Repository\BackUserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use App\SellerPayments\Domain\Entity\ClaimMessage;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;

#[ORM\Entity(repositoryClass: BackUserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class BackUser implements PasswordAuthenticatedUserInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;    

    #[ORM\Column(length: 180)]
    private ?string $lastname = null;
    
    #[ORM\Column(length: 180)]
    private ?string $firstname = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 180)]
    private ?string $pseudo = null;

    /**
     * @var list<string> The backUser roles
     */
     #[ORM\Column]
    private array $roles = [];   

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    /**
     * @var Collection<int, ClaimMessage>
     */
    #[ORM\OneToMany(targetEntity: ClaimMessage::class, mappedBy: 'author')]
    private Collection $claimMessages;

    
      public function __construct()
    {
         $this->claimMessages = new ArrayCollection();
    }

    // GETTERS AND SETTERS //
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): static
    {
        $this->lastname = $lastname;
        
        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): static
    {
        $this->firstname = $firstname;
        
        return $this;
    }

     public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;
        
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }    



    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

     /**
     * @return Collection<int, ClaimMessage>
     */
    public function getClaimMessages(): Collection
    {
        return $this->claimMessages;
    }

    public function addClaimMessage(ClaimMessage $claimMessage): static
    {
        if (!$this->claimMessages->contains($claimMessage)) {
            $this->claimMessages->add($claimMessage);
            $claimMessage->setBackAuthor($this);
        }

        return $this;
    }

    public function removeClaimMessage(ClaimMessage $claimMessage): static
    {
        if ($this->claimMessages->removeElement($claimMessage)) {
            // set the owning side to null (unless already changed)
            if ($claimMessage->getBackAuthor() === $this) {
                $claimMessage->setBackAuthor(null);
            }
        }

        return $this;
    }


}
