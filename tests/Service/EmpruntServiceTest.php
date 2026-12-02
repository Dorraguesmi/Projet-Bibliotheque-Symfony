<?php

namespace App\Tests\Service;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class EmpruntServiceTest extends TestCase
{
    private EntityManagerInterface&MockObject $entityManager;
    private EmpruntRepository&MockObject $empruntRepository;
    private EmpruntService $service;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->empruntRepository = $this->createMock(EmpruntRepository::class);

        $this->entityManager
            ->method('getRepository')
            ->with(Emprunt::class)
            ->willReturn($this->empruntRepository);

        // Exécute réellement le callback transactionnel.
        $this->entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback) => $callback());

        $this->service = new EmpruntService($this->entityManager);
    }

    public function testEnregistreEmpruntDepuisReservationEnAttente(): void
    {
        $livre = $this->createMock(Livre::class);
        $user = $this->createMock(User::class);

        $reservation = $this->createMock(Reservation::class);
        $reservation->method('getId')->willReturn(10);
        $reservation->method('getStatut')->willReturn(Reservation::EN_ATTENTE);
        $reservation->method('getLivre')->willReturn($livre);
        $reservation->method('getUser')->willReturn($user);
        $reservation->expects($this->once())
            ->method('setStatut')
            ->with(Reservation::CONVERTIE);

        $this->empruntRepository->method('findOneBy')->willReturn(null);
        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Emprunt::class));

        $emprunt = $this->service->enregistrerEmprunt($reservation);

        $this->assertSame($livre, $emprunt->getLivre());
        $this->assertSame($user, $emprunt->getUser());
        $this->assertSame($reservation, $emprunt->getReservation());
        $this->assertInstanceOf(\DateTimeImmutable::class, $emprunt->getDateEmprunt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $emprunt->getDateRetourPrevue());
        $this->assertSame(
            EmpruntService::DUREE_EMPRUNT_JOURS * 86400,
            $emprunt->getDateRetourPrevue()->getTimestamp() - $emprunt->getDateEmprunt()->getTimestamp()
        );
    }

    public function testRefuseEmpruntSansIdentifiant(): void
    {
        $reservation = $this->createMock(Reservation::class);
        $reservation->method('getId')->willReturn(null);

        $this->entityManager->expects($this->never())->method('persist');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('invalide');

        $this->service->enregistrerEmprunt($reservation);
    }

    public function testRefuseReservationNonEnAttente(): void
    {
        $reservation = $this->createMock(Reservation::class);
        $reservation->method('getId')->willReturn(10);
        $reservation->method('getStatut')->willReturn(Reservation::CONVERTIE);

        $this->entityManager->expects($this->never())->method('persist');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('pas en attente');

        $this->service->enregistrerEmprunt($reservation);
    }

    public function testRefuseDoubleEmpruntPourMemeReservation(): void
    {
        $reservation = $this->createMock(Reservation::class);
        $reservation->method('getId')->willReturn(10);
        $reservation->method('getStatut')->willReturn(Reservation::EN_ATTENTE);
        $reservation->method('getLivre')->willReturn($this->createMock(Livre::class));
        $reservation->method('getUser')->willReturn($this->createMock(User::class));

        $this->empruntRepository
            ->method('findOneBy')
            ->willReturn($this->createMock(Emprunt::class));

        $this->entityManager->expects($this->never())->method('persist');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('existe déjà');

        $this->service->enregistrerEmprunt($reservation);
    }

    public function testEnregistreRetour(): void
    {
        $emprunt = $this->createMock(Emprunt::class);
        $emprunt->method('getId')->willReturn(5);
        $emprunt->method('getDateRetour')->willReturn(null);
        $emprunt->expects($this->once())
            ->method('setDateRetour')
            ->with($this->isInstanceOf(\DateTimeImmutable::class));

        $this->entityManager->expects($this->once())->method('flush');

        $this->service->enregistrerRetour($emprunt);
    }

    public function testRefuseDoubleRetour(): void
    {
        $emprunt = $this->createMock(Emprunt::class);
        $emprunt->method('getId')->willReturn(5);
        $emprunt->method('getDateRetour')->willReturn(new \DateTimeImmutable('-1 day'));
        $emprunt->expects($this->never())->method('setDateRetour');

        $this->entityManager->expects($this->never())->method('flush');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('déjà été retourné');

        $this->service->enregistrerRetour($emprunt);
    }
}
