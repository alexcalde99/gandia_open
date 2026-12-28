<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PaymentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pago de la inscripción (contabilidad detallada por jugador).
 */
#[ORM\Entity(repositoryClass: PaymentRepository::class)]
class Payment
{
    public const METHOD_BIZUM = 'bizum';
    public const METHOD_CASH = 'cash';
    public const METHOD_TRANSFER = 'transfer';

    public const METHODS = [self::METHOD_BIZUM, self::METHOD_CASH, self::METHOD_TRANSFER];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Registration::class, inversedBy: 'payments')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Registration $registration = null;

    /**
     * Importe en céntimos de euro (1000 = 10,00 €).
     */
    #[ORM\Column]
    private int $amount = 0;

    #[ORM\Column(length: 20)]
    private string $method = self::METHOD_CASH;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $paidAt;

    public function __construct()
    {
        $this->paidAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRegistration(): ?Registration
    {
        return $this->registration;
    }

    public function setRegistration(?Registration $registration): static
    {
        $this->registration = $registration;

        return $this;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): static
    {
        if ($amount <= 0) {
            throw new \DomainException('El importe del pago debe ser mayor que cero.');
        }

        $this->amount = $amount;

        return $this;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $normalized = strtolower(trim($method));

        if (!in_array($normalized, self::METHODS, true)) {
            throw new \DomainException(sprintf('Método de pago no soportado: "%s".', $method));
        }

        $this->method = $normalized;

        return $this;
    }

    public function getPaidAt(): \DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function setPaidAt(\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;

        return $this;
    }
}
