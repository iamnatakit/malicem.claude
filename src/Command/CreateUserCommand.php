<?php

namespace App\Command;

use App\Entity\Tenant;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('app:user:create', 'Creates a user who can sign in to the CRM')]
final class CreateUserCommand extends Command
{
    private const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'The email address used to sign in');
        $this->addArgument('tenant', InputArgument::REQUIRED, 'The ID of the tenant the user belongs to');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $tenants = $this->em->getRepository(Tenant::class);
        $tenant = $tenants->findOneBy(['id' => (int) $input->getArgument('tenant')]);
        if (null === $tenant) {
            $io->error('Unknown tenant ID. Create a tenant with app:tenant:create, or use one of these:');
            $io->listing(array_map(static fn (Tenant $t) => $t->getId().': '.$t->getName(), $tenants->findBy([], ['id' => 'ASC'])));

            return Command::FAILURE;
        }

        $user = new User($input->getArgument('email'), $tenant);

        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error((string) $violation->getMessage());
            }

            return Command::FAILURE;
        }

        // Prompted for, never an argument, so it stays out of the shell history.
        $password = (string) $io->askHidden(sprintf('Password (at least %d characters)', self::MIN_PASSWORD_LENGTH), static fn (?string $value) => $value);
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('The password must have at least %d characters.', self::MIN_PASSWORD_LENGTH));

            return Command::FAILURE;
        }

        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Created user %s in %s.', $user->getEmail(), $tenant->getName()));

        return Command::SUCCESS;
    }
}
