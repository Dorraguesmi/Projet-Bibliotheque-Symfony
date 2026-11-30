<?php

namespace App\Command;

use App\Service\ReservationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:reservations:expire',
    description: 'Annule les réservations en attente depuis plus de 24 h'
)]
class ExpireReservationsCommand extends Command
{
    public function __construct(private ReservationService $reservationService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $nb = $this->reservationService->expirerReservations();

        $io->success(sprintf('%d réservation(s) annulée(s).', $nb));

        return Command::SUCCESS;
    }
}
